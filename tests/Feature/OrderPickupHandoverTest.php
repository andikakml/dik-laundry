<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPickupHandoverTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleOrder(User $actor, string $paymentOption = 'later'): Order
    {
        $this->seed(ServiceSeeder::class);
        $service = Service::query()->where('slug', 'cuci-kering')->with('statusSteps')->firstOrFail();

        $payload = [
            'customer_mode' => 'new',
            'new_customer_name' => 'Pak Hendra',
            'new_customer_phone' => '081299990000',
            'service_id' => $service->id,
            'weight_kg' => 2.5,
            'payment_option' => $paymentOption,
        ];

        if ($paymentOption === 'full') {
            $payload['initial_payment_method'] = PaymentMethod::Cash->value;
        }

        return app(OrderService::class)->createOrder($payload, $actor);
    }

    public function test_staff_can_settle_and_complete_pickup_in_one_step_and_see_thank_you_wa_link(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->createSampleOrder($staff, 'later');

        $this->actingAs($staff)->post(route('orders.pickup', $order), [
            'settle_payment' => 1,
            'payment_method' => PaymentMethod::Qris->value,
            'notes' => 'Diambil langsung oleh pelanggan',
        ])->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success')
            ->assertSessionHas('just_completed', true);

        $order->refresh();

        $this->assertSame(StatusStepKey::Completed, $order->current_status_key);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(0.0, (float) $order->remaining_amount);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(1, $order->payments()->valid()->count());

        $this->actingAs($staff)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Cucian Sudah Diambil (Selesai)')
            ->assertSee('Kirim WA Terima Kasih')
            ->assertSee('https://wa.me/6281299990000?text=');
    }

    public function test_staff_can_complete_pickup_directly_when_order_is_already_paid(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->createSampleOrder($staff, 'full');

        $this->actingAs($staff)->post(route('orders.pickup', $order), [
            'notes' => 'Diambil sesuai jadwal',
        ])->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(StatusStepKey::Completed, $order->current_status_key);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(1, $order->payments()->valid()->count());
    }

    public function test_staff_cannot_complete_unpaid_pickup_without_settling_but_admin_can_with_reason(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $order = $this->createSampleOrder($staff, 'later');

        $this->actingAs($staff)->post(route('orders.pickup', $order), [
            'settle_payment' => 0,
        ])->assertSessionHas('error');

        $this->assertSame(StatusStepKey::Received, $order->fresh()->current_status_key);

        $this->actingAs($admin)->post(route('orders.pickup', $order), [
            'settle_payment' => 0,
            'unpaid_approval_reason' => 'Pelanggan langganan, transfer besok pagi.',
        ])->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(StatusStepKey::Completed, $order->current_status_key);
        $this->assertSame($admin->id, $order->unpaid_completion_approved_by);
    }
}
