<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transaction_number',
    'order_id',
    'amount',
    'payment_method',
    'paid_at',
    'received_by',
    'notes',
    'status',
    'voided_by',
    'voided_at',
    'void_reason',
    'idempotency_key',
])]
class OrderPayment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'paid_at' => 'datetime',
            'status' => PaymentRecordStatus::class,
            'voided_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by')->withTrashed();
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by')->withTrashed();
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', PaymentRecordStatus::Valid);
    }

    public function isValid(): bool
    {
        return $this->status === PaymentRecordStatus::Valid;
    }
}
