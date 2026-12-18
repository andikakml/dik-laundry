<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_active_user_can_login_and_activity_is_logged(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->staff()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_cannot_access_admin_only_pages(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/dashboard')->assertOk();
        $this->actingAs($staff)->get('/staff')->assertForbidden();
        $this->actingAs($staff)->get('/settings')->assertForbidden();
    }

    public function test_admin_can_manage_staff_and_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/staff')->assertOk();

        $this->actingAs($admin)->post('/staff', [
            'name' => 'Budi Staff',
            'email' => 'budi@diklaundry.local',
            'role' => UserRole::Staff->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])->assertRedirect('/staff');

        $staff = User::query()->where('email', 'budi@diklaundry.local')->firstOrFail();
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($staff->is_active);

        $this->actingAs($admin)->patch("/staff/{$staff->id}/toggle-active")
            ->assertRedirect();

        $this->assertFalse($staff->fresh()->is_active);

        $this->actingAs($admin)->put('/settings', [
            'business_name' => 'Dik-Laundry Pusat',
            'business_phone' => '081299998888',
            'business_address' => 'Jl. Merdeka 10',
            'pickup_reminder_days' => 4,
            'whatsapp_footer' => 'Terima kasih!',
        ])->assertRedirect('/settings');

        $this->assertSame('Dik-Laundry Pusat', Setting::getValue('business_name'));
        $this->assertSame('4', Setting::getValue('pickup_reminder_days'));
        $this->assertGreaterThanOrEqual(3, ActivityLog::query()->count());
    }
}
