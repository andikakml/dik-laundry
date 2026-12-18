<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndOperationalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_daily_laundry_operational_lifecycle(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@diklaundry.local')->firstOrFail();
        $staff = User::query()->where('email', 'staff@diklaundry.local')->firstOrFail();
        $service = Service::query()->where('slug', 'cuci-kering-setrika')->with('statusSteps')->firstOrFail();

        // 1. Staff creates order for new customer with 2.5 kg, items, pay later
        // 2.5 kg * Rp7.000 = Rp17.500
        $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'new',
            'new_customer_name' => 'Ibu Kartini',
            'new_customer_phone' => '0812-8888-1111',
            'service_id' => $service->id,
            'weight_kg' => '2.5',
            'items' => [
                ['item_name' => 'Kemeja', 'quantity' => 3],
                ['item_name' => 'Celana', 'quantity' => 2],
            ],
            'notes' => 'Baju putih dipisah',
            'payment_option' => 'later',
        ])->assertRedirect();

        $order = Order::query()->with(['customer', 'items', 'payments'])->firstOrFail();
        $this->assertEquals(17500.00, (float) $order->total_amount);
        $this->assertEquals(0.00, (float) $order->paid_amount);
        $this->assertEquals(17500.00, (float) $order->remaining_amount);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        // 2. Staff advances laundry status through process steps up to ReadyForPickup
        $washingStep = $service->statusSteps->firstWhere('name', 'Sedang Dicuci');
        $readyStep = $service->statusSteps->firstWhere('step_key', StatusStepKey::ReadyForPickup);
        $completedStep = $service->statusSteps->firstWhere('step_key', StatusStepKey::Completed);

        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $washingStep->id,
        ])->assertRedirect();

        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $readyStep->id,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(StatusStepKey::ReadyForPickup, $order->current_status_key);
        $this->assertNotNull($order->ready_for_pickup_at);

        // 3. Public tracking page reflects latest status & hides customer phone
        $this->get('/tracking/'.$order->tracking_token)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Ibu Kartini')
            ->assertSee('Siap Diambil')
            ->assertSee('Belum Lunas')
            ->assertDontSee('6281288881111')
            ->assertDontSee('081288881111');

        // 4. Staff cannot mark Completed before full Rp17.500 is paid
        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $completedStep->id,
        ])->assertSessionHas('error');

        // 5. Customer pays full Rp17.500 via Cash
        $this->actingAs($staff)->post(route('orders.payments.store', $order), [
            'amount' => 17500,
            'payment_method' => PaymentMethod::Cash->value,
            'notes' => 'Pelunasan saat ambil',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertEquals(0.00, (float) $order->remaining_amount);

        // 6. Staff marks order Completed
        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $completedStep->id,
        ])->assertRedirect();

        $this->assertSame(StatusStepKey::Completed, $order->fresh()->current_status_key);

        // 7. Admin views Dashboard & Financial Report
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp17.500')
            ->assertSee('Ibu Kartini');

        $today = now('Asia/Jakarta')->toDateString();
        $this->actingAs($admin)->get("/reports?period=daily&date={$today}")
            ->assertOk()
            ->assertSee('Rp17.500') // Total cashflow & Cash
            ->assertSee('Tidak ada piutang. Seluruh pesanan sudah lunas.');

        // 8. Audit logs captured full lifecycle
        $this->assertGreaterThanOrEqual(5, ActivityLog::query()->count());
    }
}
