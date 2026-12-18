<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\OrderPayment;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_reports(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/reports')->assertForbidden();
        $this->actingAs($staff)->get('/reports/export-csv')->assertForbidden();
    }

    public function test_cashflow_and_billing_reports_are_separated_and_accurate(): void
    {
        $this->seed(ServiceSeeder::class);
        $admin = User::factory()->admin()->create();
        $service = Service::query()->where('slug', 'cuci-kering-setrika')->firstOrFail();

        // Order 1: created today, 4 kg (28.000), full QRIS 28.000 today
        $orderToday = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Hari Ini',
            'new_customer_phone' => '081200001111',
            'service_id' => $service->id,
            'weight_kg' => 4,
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::Qris->value,
        ], $admin);

        // Order 2: created 3 days ago, 5 kg (35.000), unpaid when created, then paid Cash 35.000 TODAY
        $oldOrder = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Kemarin',
            'new_customer_phone' => '081200002222',
            'service_id' => $service->id,
            'weight_kg' => 5,
            'payment_option' => 'later',
        ], $admin);
        $oldOrder->update(['received_at' => now('Asia/Jakarta')->subDays(3)]);

        app(PaymentService::class)->recordPayment(
            order: $oldOrder,
            amount: 35000,
            method: PaymentMethod::Cash,
            actor: $admin,
        );

        // Order 3: created today, 2 kg (14.000), completely UNPAID (must not count as cashflow)
        $unpaidOrder = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Belum Bayar',
            'new_customer_phone' => '081200003333',
            'service_id' => $service->id,
            'weight_kg' => 2,
            'payment_option' => 'later',
        ], $admin);

        // Voided payment must not count as cashflow
        $voidedPayment = app(PaymentService::class)->recordPayment(
            order: $unpaidOrder,
            amount: 14000,
            method: PaymentMethod::BankTransfer,
            actor: $admin,
        );
        app(PaymentService::class)->voidPayment($voidedPayment, 'Salah input', $admin);

        $today = now('Asia/Jakarta')->toDateString();
        $response = $this->actingAs($admin)->get("/reports?period=daily&date={$today}");

        $response->assertOk()
            // Cashflow today: 28.000 (QRIS) + 35.000 (Cash) = 63.000
            ->assertSee('Rp63.000')
            ->assertSee('Rp35.000')
            ->assertSee('Rp28.000')
            // Order billing today: Order 1 (28.000) + Order 3 (14.000) = 42.000 (Order 2 was 3 days ago)
            ->assertSee('Rp42.000')
            // Receivables: Order 3 remaining (14.000)
            ->assertSee('Rp14.000')
            ->assertSee($orderToday->order_number)
            ->assertSee($unpaidOrder->order_number);

        // Monthly & Custom periods also render cleanly
        $month = now('Asia/Jakarta')->format('Y-m');
        $this->actingAs($admin)->get("/reports?period=monthly&month={$month}")
            ->assertOk()
            ->assertSee('Rp63.000');

        $from = now('Asia/Jakarta')->subDays(5)->toDateString();
        $this->actingAs($admin)->get("/reports?period=custom&date_from={$from}&date_to={$today}")
            ->assertOk()
            ->assertSee('Rp63.000');

        // CSV Export
        $csvResponse = $this->actingAs($admin)->get("/reports/export-csv?period=daily&date={$today}");
        $csvResponse->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertSame(2, OrderPayment::query()->valid()->count());
    }
}
