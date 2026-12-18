<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleSeparationAndQuickStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_staff_see_different_dashboards_and_payment_scopes(): void
    {
        $this->seed(ServiceSeeder::class);
        $admin = User::factory()->admin()->create();
        $staffA = User::factory()->staff()->create(['name' => 'Staff A']);
        $staffB = User::factory()->staff()->create(['name' => 'Staff B']);
        $service = Service::query()->where('slug', 'cuci-kering')->with('statusSteps')->firstOrFail();

        // Order handled by Staff A (20.000)
        $orderA = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan A',
            'new_customer_phone' => '081211110001',
            'service_id' => $service->id,
            'weight_kg' => 4,
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::Cash->value,
        ], $staffA);

        // Order handled by Staff B (15.000)
        $orderB = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan B',
            'new_customer_phone' => '081211110002',
            'service_id' => $service->id,
            'weight_kg' => 3,
            'payment_option' => 'full',
            'initial_payment_method' => PaymentMethod::Qris->value,
        ], $staffB);

        // Admin dashboard sees full store analytics & total 35.000
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Grafik Pemasukan Harian')
            ->assertSee('Aktivitas Staff Terbaru')
            ->assertSee('Rp35.000');

        // Staff A dashboard sees operational workbench & only own shift payment 20.000
        $this->actingAs($staffA)->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Kerja Staff')
            ->assertSee('Antrean Kerja Cucian')
            ->assertSee('Setoran Saya Hari Ini')
            ->assertSee('Rp20.000')
            ->assertDontSee('Grafik Pemasukan Harian')
            ->assertDontSee('Aktivitas Staff Terbaru');

        // Staff A on /payments only sees own payment, NOT Staff B's payment
        $this->actingAs($staffA)->get('/payments')
            ->assertOk()
            ->assertSee('Setoran Saya')
            ->assertSee($orderA->order_number)
            ->assertDontSee($orderB->order_number);

        // Admin on /payments sees both
        $this->actingAs($admin)->get('/payments')
            ->assertOk()
            ->assertSee($orderA->order_number)
            ->assertSee($orderB->order_number);
    }

    public function test_only_admin_can_edit_master_customer_data(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $customer = Customer::query()->create([
            'name' => 'Ibu Ani',
            'phone' => '6281234560000',
            'created_by' => $staff->id,
        ]);

        // Staff cannot edit master customer
        $this->actingAs($staff)->get(route('customers.edit', $customer))->assertForbidden();
        $this->actingAs($staff)->put(route('customers.update', $customer), [
            'name' => 'Ibu Ani Diubah Staff',
            'phone' => '081234560000',
        ])->assertForbidden();

        // Admin can edit master customer
        $this->actingAs($admin)->get(route('customers.edit', $customer))->assertOk();
        $this->actingAs($admin)->put(route('customers.update', $customer), [
            'name' => 'Ibu Ani Updated',
            'phone' => '081234560000',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertSame('Ibu Ani Updated', $customer->fresh()->name);
    }

    public function test_quick_status_advance_with_return_back_updates_order_in_one_click(): void
    {
        $this->seed(ServiceSeeder::class);
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering')->with('statusSteps')->firstOrFail();

        $order = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pak Joko',
            'new_customer_phone' => '081299991234',
            'service_id' => $service->id,
            'weight_kg' => 2,
        ], $staff);

        $washingStep = $service->statusSteps->firstWhere('name', 'Sedang Dicuci');

        $this->actingAs($staff)
            ->from('/orders')
            ->patch(route('orders.status.update', $order), [
                'service_status_step_id' => $washingStep->id,
                'return_back' => '1',
            ])
            ->assertRedirect('/orders');

        $this->assertSame('Sedang Dicuci', $order->fresh()->current_status_name);
    }

    public function test_admin_cannot_perform_staff_operational_tasks(): void
    {
        $this->seed(ServiceSeeder::class);
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $service = Service::query()->where('slug', 'cuci-kering')->with('statusSteps')->firstOrFail();

        // Admin cannot access create order or create customer forms/POST
        $this->actingAs($admin)->get('/orders/create')->assertForbidden();
        $this->actingAs($admin)->post('/orders', [
            'customer_mode' => 'new',
            'new_customer_name' => 'Test Admin Order',
            'new_customer_phone' => '081255551111',
            'service_id' => $service->id,
            'weight_kg' => 2,
        ])->assertForbidden();

        $this->actingAs($admin)->get('/customers/create')->assertForbidden();
        $this->actingAs($admin)->post('/customers', [
            'name' => 'Test Admin Customer',
            'phone' => '081255552222',
        ])->assertForbidden();

        // Staff creates order
        $order = app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Pelanggan Staff',
            'new_customer_phone' => '081255553333',
            'service_id' => $service->id,
            'weight_kg' => 2,
        ], $staff);

        // Admin cannot record cashier payment
        $this->actingAs($admin)->post(route('orders.payments.store', $order), [
            'amount' => 10000,
            'payment_method' => PaymentMethod::Cash->value,
        ])->assertForbidden();

        // Admin cannot perform routine status advance
        $washingStep = $service->statusSteps->firstWhere('name', 'Sedang Dicuci');
        $this->actingAs($admin)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $washingStep->id,
        ])->assertForbidden();

        // Admin cannot perform routine cashier pickup with settlement
        $this->actingAs($admin)->post(route('orders.pickup', $order), [
            'settle_payment' => '1',
            'payment_method' => PaymentMethod::Cash->value,
        ])->assertForbidden();

        // Admin CAN still view monitoring pages
        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('orders.show', $order))->assertOk();
    }

    public function test_logout_redirects_to_login_without_flash_message(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionMissing('success');
    }
}
