<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleOrder(User $actor): Order
    {
        $this->seed(ServiceSeeder::class);
        $service = Service::query()->where('slug', 'cuci-kering')->with('statusSteps')->firstOrFail();

        return app(OrderService::class)->createOrder([
            'customer_mode' => 'new',
            'new_customer_name' => 'Ibu Melati',
            'new_customer_phone' => '081277778888',
            'service_id' => $service->id,
            'weight_kg' => 3,
        ], $actor);
    }

    public function test_staff_can_advance_status_and_ready_for_pickup_timestamp_is_recorded(): void
    {
        $staff = User::factory()->staff()->create(['name' => 'Staff Internal Rahasia']);
        $order = $this->createSampleOrder($staff);
        $steps = $order->service->statusSteps;

        $washingStep = $steps->firstWhere('name', 'Sedang Dicuci');
        $readyStep = $steps->firstWhere('step_key', StatusStepKey::ReadyForPickup);

        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $washingStep->id,
            'notes' => 'Masuk mesin 1',
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame('Sedang Dicuci', $order->current_status_name);
        $this->assertNull($order->ready_for_pickup_at);
        $this->assertSame(2, $order->statusHistories()->count());

        // Cannot move backwards to Diterima
        $receivedStep = $steps->firstWhere('step_key', StatusStepKey::Received);
        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $receivedStep->id,
        ])->assertSessionHas('error');

        // Unpaid order CAN reach ready_for_pickup
        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $readyStep->id,
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(StatusStepKey::ReadyForPickup, $order->current_status_key);
        $this->assertNotNull($order->ready_for_pickup_at);
        $this->assertSame(3, $order->statusHistories()->count());
    }

    public function test_unpaid_order_cannot_be_completed_by_staff_but_can_be_approved_by_admin(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $order = $this->createSampleOrder($staff);
        $completedStep = $order->service->statusSteps->firstWhere('step_key', StatusStepKey::Completed);

        // Staff blocked
        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $completedStep->id,
        ])->assertSessionHas('error');

        $this->assertSame(StatusStepKey::Received, $order->fresh()->current_status_key);

        // Admin blocked without reason
        $this->actingAs($admin)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $completedStep->id,
        ])->assertSessionHas('error');

        // Admin allowed with recorded reason
        $this->actingAs($admin)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $completedStep->id,
            'unpaid_approval_reason' => 'Pelanggan langganan, transfer besok pagi.',
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(StatusStepKey::Completed, $order->current_status_key);
        $this->assertNotNull($order->completed_at);
        $this->assertSame($admin->id, $order->unpaid_completion_approved_by);
        $this->assertSame('Pelanggan langganan, transfer besok pagi.', $order->unpaid_completion_reason);
    }

    public function test_paid_order_can_be_completed_by_staff(): void
    {
        $staff = User::factory()->staff()->create();
        $order = $this->createSampleOrder($staff);
        $order->update([
            'paid_amount' => $order->total_amount,
            'remaining_amount' => 0,
            'payment_status' => PaymentStatus::Paid,
        ]);

        $completedStep = $order->service->statusSteps->firstWhere('step_key', StatusStepKey::Completed);

        $this->actingAs($staff)->patch(route('orders.status.update', $order), [
            'service_status_step_id' => $completedStep->id,
        ])->assertRedirect(route('orders.show', $order));

        $this->assertSame(StatusStepKey::Completed, $order->fresh()->current_status_key);
    }

    public function test_public_tracking_page_works_without_login_and_hides_sensitive_data(): void
    {
        $staff = User::factory()->staff()->create(['name' => 'Staff Internal Rahasia']);
        $order = $this->createSampleOrder($staff);

        // Invalid token returns 404
        $this->get('/tracking/invalidtoken123456')->assertNotFound();

        // Valid token works without auth and hides phone & staff name
        $this->get('/tracking/'.$order->tracking_token)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Ibu Melati')
            ->assertSee('Cuci Kering')
            ->assertSee('Diterima')
            ->assertDontSee('6281277778888')
            ->assertDontSee('081277778888')
            ->assertDontSee('Staff Internal Rahasia');
    }
}
