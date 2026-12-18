<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'order_number',
    'tracking_token',
    'customer_id',
    'service_id',
    'service_name_snapshot',
    'price_per_kg_snapshot',
    'estimated_duration_hours_snapshot',
    'weight_kg',
    'total_amount',
    'paid_amount',
    'remaining_amount',
    'payment_status',
    'current_status_step_id',
    'current_status_name',
    'current_status_key',
    'notes',
    'received_at',
    'estimated_finish_at',
    'ready_for_pickup_at',
    'completed_at',
    'unpaid_completion_approved_by',
    'unpaid_completion_reason',
    'unpaid_completion_approved_at',
    'created_by',
])]
class Order extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_kg_snapshot' => 'decimal:2',
            'estimated_duration_hours_snapshot' => 'integer',
            'weight_kg' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'current_status_key' => StatusStepKey::class,
            'received_at' => 'datetime',
            'estimated_finish_at' => 'datetime',
            'ready_for_pickup_at' => 'datetime',
            'completed_at' => 'datetime',
            'unpaid_completion_approved_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function currentStatusStep(): BelongsTo
    {
        return $this->belongsTo(ServiceStatusStep::class, 'current_status_step_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function unpaidCompletionApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unpaid_completion_approved_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)
            ->orderBy('changed_at')
            ->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)
            ->orderByDesc('paid_at')
            ->orderByDesc('id');
    }

    public function getTrackingUrlAttribute(): string
    {
        return url('/tracking/'.$this->tracking_token);
    }

    public function getFormattedWeightAttribute(): string
    {
        return rtrim(rtrim(number_format((float) $this->weight_kg, 2, ',', '.'), '0'), ',');
    }
}
