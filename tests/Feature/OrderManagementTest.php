<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_order_with_decimal_weight_items_snapshot_and_whatsapp_receipt(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $customer = Customer::query()->create([
            'name' => 'Ibu Rina',
            'phone' => '6281234567890',
            'created_by' => $staff->id,
        ]);
        $service = Service::query()->where('slug', 'cuci-kering-setrika')->firstOrFail();

        $response = $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'weight_kg' => '2,5',
            'items' => [
                ['item_name' => 'Kemeja', 'quantity' => 3],
                ['item_name' => 'Kaos', 'quantity' => 5],
            ],
            'notes' => 'Noda di kerah kemeja putih.',
        ]);

        $order = Order::query()->with(['items', 'statusHistories'])->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        $this->assertMatchesRegularExpression('/^DIK-\d{8}-0001$/', $order->order_number);
        $this->assertNotEmpty($order->tracking_token);
        $this->assertEquals(2.50, (float) $order->weight_kg);
        $this->assertEquals(7000.00, (float) $order->price_per_kg_snapshot);
        $this->assertEquals(17500.00, (float) $order->total_amount);
        $this->assertEquals(17500.00, (float) $order->remaining_amount);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(StatusStepKey::Received, $order->current_status_key);
        $this->assertCount(2, $order->items);
        $this->assertCount(1, $order->statusHistories);
        $this->assertSame($staff->id, $order->statusHistories->first()->changed_by);

        // Changing service price later must not change existing order snapshot
        $service->update([
            'name' => 'Cuci Setrika Baru',
            'price_per_kg' => 12000,
        ]);

        $order->refresh();
        $this->assertSame('Cuci Kering Setrika', $order->service_name_snapshot);
        $this->assertEquals(7000.00, (float) $order->price_per_kg_snapshot);
        $this->assertEquals(17500.00, (float) $order->total_amount);

        // Order show page contains WhatsApp click-to-chat link
        $this->actingAs($staff)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890?text=')
            ->assertSee($order->order_number);

        // Customer detail page lists this order
        $this->actingAs($staff)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_staff_can_register_new_customer_inline_and_reuse_existing_phone(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering')->firstOrFail();

        // First order creates new customer
        $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'new',
            'new_customer_name' => 'Pak Hendra',
            'new_customer_phone' => '0813-9988-7766',
            'service_id' => $service->id,
            'weight_kg' => '4',
        ])->assertRedirect();

        $this->assertSame(1, Customer::query()->count());
        $customer = Customer::query()->firstOrFail();
        $this->assertSame('6281399887766', $customer->phone);

        // Second order using same phone in different format reuses existing customer
        $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'new',
            'new_customer_name' => 'Pak Hendra Lain',
            'new_customer_phone' => '+62 813 9988 7766',
            'service_id' => $service->id,
            'weight_kg' => '3',
        ])->assertRedirect();

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame(2, Order::query()->where('customer_id', $customer->id)->count());
    }

    public function test_inactive_service_cannot_be_used_for_new_order(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering')->firstOrFail();
        $service->update(['is_active' => false]);

        $customer = Customer::query()->create([
            'name' => 'Dina',
            'phone' => '6281111111111',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'weight_kg' => '2',
        ])->assertSessionHasErrors('service_id');

        $this->assertSame(0, Order::query()->count());
    }
}
