<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\StatusStepKey;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_operational_metrics_and_overdue_pickup_reminders(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering-setrika')->with('statusSteps')->firstOrFail();

        // 1. Order overdue (> 3 days in ready_for_pickup, unpaid)
        $overdueOrder = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Terlambat Ambil',
            'new_customer_phone' => '081244445555',
            'service_id' => $service->id,
            'weight_kg' => 3, // 21.000
            'payment_option' => 'later',
        ], $staff);

        $readyStep = $service->statusSteps->firstWhere('step_key', StatusStepKey::ReadyForPickup);
        app(OrderStatusService::class)->advanceStatus($overdueOrder, $readyStep, $staff);

        // Backdate ready_for_pickup_at to 5 days ago
        $overdueOrder->update([
            'ready_for_pickup_at' => now('Asia/Jakarta')->subDays(5),
        ]);

        // 2. Order ready_for_pickup only 1 day ago (NOT overdue)
        $recentReadyOrder = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Baru Siap',
            'new_customer_phone' => '081266667777',
            'service_id' => $service->id,
            'weight_kg' => 2, // 14.000
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::Qris->value,
        ], $staff);
        app(OrderStatusService::class)->advanceStatus($recentReadyOrder, $readyStep, $staff);
        $recentReadyOrder->update([
            'ready_for_pickup_at' => now('Asia/Jakarta')->subDay(),
        ]);

        // 3. Completed order even if ready_for_pickup_at was 6 days ago must NOT appear in overdue list
        $completedOrder = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Sudah Ambil',
            'new_customer_phone' => '081288889999',
            'service_id' => $service->id,
            'weight_kg' => 2,
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::Cash->value,
        ], $staff);
        $completedStep = $service->statusSteps->firstWhere('step_key', StatusStepKey::Completed);
        app(OrderStatusService::class)->advanceStatus($completedOrder, $completedStep, $staff);
        $completedOrder->update([
            'ready_for_pickup_at' => now('Asia/Jakarta')->subDays(6),
        ]);

        $response = $this->actingAs($staff)->get('/dashboard');

        $response->assertOk()
            ->assertSee('1 cucian belum diambil lebih dari 3 hari.')
            ->assertSee('Pelanggan Terlambat Ambil')
            ->assertSee($overdueOrder->order_number)
            ->assertSee('Ingatkan via WhatsApp')
            ->assertSee('Rp28.000'); // 14.000 + 14.000 today income
    }

    public function test_dashboard_today_income_and_overdue_command(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering')->with('statusSteps')->firstOrFail();

        $order = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Budi Santoso',
            'new_customer_phone' => '081212121212',
            'service_id' => $service->id,
            'weight_kg' => 4, // 20.000
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::BankTransfer->value,
        ], $staff);

        $readyStep = $service->statusSteps->firstWhere('step_key', StatusStepKey::ReadyForPickup);
        app(OrderStatusService::class)->advanceStatus($order, $readyStep, $staff);
        $order->update(['ready_for_pickup_at' => now('Asia/Jakarta')->subDays(4)]);

        $this->actingAs($staff)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp20.000')
            ->assertSee('Budi Santoso');

        $this->artisan('orders:check-overdue-pickups')
            ->expectsOutputToContain('Ditemukan 1 cucian belum diambil lebih dari 3 hari.')
            ->assertSuccessful();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'reminder.overdue_pickups',
        ]);
    }
}
