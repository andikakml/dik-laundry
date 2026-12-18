<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder28k(User $actor): Order
    {
        $this->seed(ServiceSeeder::class);
        $service = Service::query()->where('slug', 'cuci-kering-setrika')->firstOrFail();

        return app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pak Doni',
            'new_customer_phone' => '081255556666',
            'service_id' => $service->id,
            'weight_kg' => 4, // 4 * 7000 = 28000
        ], $actor);
    }

    public function test_full_payment_is_enforced_and_partial_or_overpayment_is_rejected(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->createOrder28k($staff);

        // Partial payment (10.000 < 28.000) must be rejected
        $this->actingAs($staff)->post(route('orders.payments.store', $order), [
            'amount' => 10000,
            'payment_method' => PaymentMethod::Qris->value,
            'idempotency_key' => 'idem-partial',
        ])->assertSessionHas('error');

        $this->assertSame(0, OrderPayment::query()->count());

        // Overpayment (30.000 > 28.000) must be rejected
        $this->actingAs($staff)->post(route('orders.payments.store', $order), [
            'amount' => 30000,
            'payment_method' => PaymentMethod::Cash->value,
            'idempotency_key' => 'idem-over',
        ])->assertSessionHas('error');

        $this->assertSame(0, OrderPayment::query()->count());

        // Full payment (28.000) succeeds
        $this->actingAs($staff)->post(route('orders.payments.store', $order), [
            'amount' => 28000,
            'payment_method' => PaymentMethod::Qris->value,
            'notes' => 'Pelunasan QRIS',
            'idempotency_key' => 'idem-full-1',
        ])->assertRedirect(route('orders.show', $order));

        // Duplicate submit with same idempotency_key must NOT double charge
        $this->actingAs($staff)->post(route('orders.payments.store', $order), [
            'amount' => 28000,
            'payment_method' => PaymentMethod::Qris->value,
            'idempotency_key' => 'idem-full-1',
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertEquals(28000.00, (float) $order->paid_amount);
        $this->assertEquals(0.00, (float) $order->remaining_amount);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(1, OrderPayment::query()->count());

        // Payments index page shows the transaction
        $this->actingAs($staff)->get(route('payments.index'))
            ->assertOk()
            ->assertSee('Pak Doni')
            ->assertSee('QRIS');
    }

    public function test_only_admin_can_void_payment_and_order_balance_recalculates(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $order = $this->createOrder28k($staff);

        $this->actingAs($staff)->post(route('orders.payments.store', $order), [
            'amount' => 28000,
            'payment_method' => PaymentMethod::BankTransfer->value,
        ])->assertRedirect();

        $payment = OrderPayment::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // Staff cannot void
        $this->actingAs($staff)->patch(route('payments.void', $payment), [
            'void_reason' => 'Salah input nominal',
        ])->assertForbidden();

        // Admin voids with reason
        $this->actingAs($admin)->patch(route('payments.void', $payment), [
            'void_reason' => 'Transfer belum masuk rekening.',
        ])->assertRedirect();

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentRecordStatus::Voided, $payment->status);
        $this->assertSame($admin->id, $payment->voided_by);
        $this->assertSame('Transfer belum masuk rekening.', $payment->void_reason);
        $this->assertEquals(0.00, (float) $order->paid_amount);
        $this->assertEquals(28000.00, (float) $order->remaining_amount);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
    }

    public function test_staff_can_record_full_payment_inline_and_partial_option_is_rejected(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering-setrika')->firstOrFail();

        // 1. Create order with full QRIS payment immediately
        $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'new',
            'new_customer_name' => 'Ibu Lunas',
            'new_customer_phone' => '081211112222',
            'service_id' => $service->id,
            'weight_kg' => '4', // 28.000
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::Qris->value,
        ])->assertRedirect();

        $paidOrder = Order::query()->whereHas('customer', fn ($q) => $q->where('name', 'Ibu Lunas'))->firstOrFail();
        $this->assertSame(PaymentStatus::Paid, $paidOrder->payment_status);
        $this->assertEquals(28000.00, (float) $paidOrder->paid_amount);
        $this->assertEquals(0.00, (float) $paidOrder->remaining_amount);
        $this->assertSame(1, $paidOrder->payments()->count());

        // 2. Partial option is rejected by validation
        $this->actingAs($staff)->post('/orders', [
            'customer_mode' => 'new',
            'new_customer_name' => 'Pak DP',
            'new_customer_phone' => '081233334444',
            'service_id' => $service->id,
            'weight_kg' => '4',
            'payment_option' => 'partial',
            'initial_payment_method' => PaymentMethod::Cash->value,
        ])->assertSessionHasErrors('payment_option');

        $this->assertSame(1, Order::query()->count());
    }
}
