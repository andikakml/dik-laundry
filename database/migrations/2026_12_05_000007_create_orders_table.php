<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->string('tracking_token', 64)->unique();

            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('service_id')->constrained('services');

            // Service snapshot at order creation time
            $table->string('service_name_snapshot', 120);
            $table->decimal('price_per_kg_snapshot', 12, 2);
            $table->unsignedInteger('estimated_duration_hours_snapshot');

            // Weight & billing
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2);
            $table->string('payment_status', 20)->default('unpaid')->index();

            // Laundry process status
            $table->foreignId('current_status_step_id')->nullable()->constrained('service_status_steps')->nullOnDelete();
            $table->string('current_status_name', 100);
            $table->string('current_status_key', 30)->index();

            $table->text('notes')->nullable();

            // Operational timestamps
            $table->timestamp('received_at')->index();
            $table->timestamp('estimated_finish_at');
            $table->timestamp('ready_for_pickup_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();

            // Special admin approval if completed while unpaid
            $table->foreignId('unpaid_completion_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('unpaid_completion_reason')->nullable();
            $table->timestamp('unpaid_completion_approved_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
