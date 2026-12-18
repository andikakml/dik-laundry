<?php

namespace Tests\Feature;

use App\Enums\StatusStepKey;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\CustomerService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_normalization_handles_common_indonesian_formats(): void
    {
        $this->assertSame('6281234567890', CustomerService::normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', CustomerService::normalizePhone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', CustomerService::normalizePhone('62081234567890'));
        $this->assertSame('6281234567890', CustomerService::normalizePhone('81234567890'));
    }

    public function test_staff_can_create_search_and_prevent_duplicate_customers(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post('/customers', [
            'name' => 'Ibu Sari',
            'phone' => '0812-3456-7890',
        ])->assertRedirect();

        $customer = Customer::query()->where('phone', '6281234567890')->firstOrFail();
        $this->assertSame('Ibu Sari', $customer->name);
        $this->assertSame($staff->id, $customer->created_by);

        // Duplicate with different formatting must be rejected
        $this->actingAs($staff)->post('/customers', [
            'name' => 'Ibu Sari Duplikat',
            'phone' => '+62 812 3456 7890',
        ])->assertSessionHasErrors('phone');

        // Search by 08... format finds normalized 628... record
        $this->actingAs($staff)->get('/customers?search=08123456')
            ->assertOk()
            ->assertSee('Ibu Sari');

        // Quick search JSON endpoint
        $this->actingAs($staff)->getJson('/customers/search?q=Sari')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Ibu Sari',
                'phone' => '6281234567890',
            ]);
    }

    public function test_staff_cannot_manage_services(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/services')->assertForbidden();
        $this->actingAs($staff)->get('/services/create')->assertForbidden();
    }

    public function test_admin_can_create_update_and_toggle_service_with_custom_steps(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/services', [
            'name' => 'Setrika Saja',
            'price_per_kg' => 4500,
            'estimated_duration_hours' => 24,
            'description' => 'Khusus setrika uap',
            'is_active' => '1',
            'steps' => [
                ['name' => 'Diterima', 'step_key' => StatusStepKey::Received->value],
                ['name' => 'Sedang Disetrika', 'step_key' => StatusStepKey::Process->value],
                ['name' => 'Sedang Dikemas', 'step_key' => StatusStepKey::Process->value],
                ['name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value],
                ['name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value],
            ],
        ])->assertRedirect('/services');

        $service = Service::query()->where('name', 'Setrika Saja')->with('statusSteps')->firstOrFail();
        $this->assertEquals(4500.00, (float) $service->price_per_kg);
        $this->assertCount(5, $service->statusSteps);
        $this->assertSame('Sedang Disetrika', $service->statusSteps[1]->name);

        // Update price and add another process step
        $this->actingAs($admin)->put("/services/{$service->id}", [
            'name' => 'Setrika Express',
            'price_per_kg' => 6000,
            'estimated_duration_hours' => 12,
            'description' => 'Setrika cepat 12 jam',
            'is_active' => '1',
            'steps' => [
                ['id' => $service->statusSteps[0]->id, 'name' => 'Diterima', 'step_key' => StatusStepKey::Received->value],
                ['id' => $service->statusSteps[1]->id, 'name' => 'Sedang Disetrika', 'step_key' => StatusStepKey::Process->value],
                ['name' => 'Quality Check', 'step_key' => StatusStepKey::Process->value],
                ['id' => $service->statusSteps[3]->id, 'name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value],
                ['id' => $service->statusSteps[4]->id, 'name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value],
            ],
        ])->assertRedirect('/services');

        $service->refresh()->load('statusSteps');
        $this->assertSame('Setrika Express', $service->name);
        $this->assertEquals(6000.00, (float) $service->price_per_kg);
        $this->assertSame('Quality Check', $service->statusSteps[2]->name);

        $this->actingAs($admin)->patch("/services/{$service->id}/toggle-active")
            ->assertRedirect();

        $this->assertFalse($service->fresh()->is_active);
    }

    public function test_service_seeder_creates_three_default_services_with_steps(): void
    {
        $this->seed(ServiceSeeder::class);

        $this->assertSame(3, Service::query()->count());
        $this->assertDatabaseHas('services', ['slug' => 'cuci-kering']);
        $this->assertDatabaseHas('services', ['slug' => 'cuci-kering-lipat']);
        $this->assertDatabaseHas('services', ['slug' => 'cuci-kering-setrika']);

        $cuciSetrika = Service::query()->where('slug', 'cuci-kering-setrika')->with('statusSteps')->firstOrFail();
        $this->assertCount(7, $cuciSetrika->statusSteps);
    }
}
