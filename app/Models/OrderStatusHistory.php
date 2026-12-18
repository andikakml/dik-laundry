<?php

namespace App\Models;

use App\Enums\StatusStepKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'service_status_step_id',
    'from_status_name',
    'to_status_name',
    'to_status_key',
    'changed_by',
    'notes',
    'changed_at',
])]
class OrderStatusHistory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'to_status_key' => StatusStepKey::class,
            'changed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(ServiceStatusStep::class, 'service_status_step_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by')->withTrashed();
    }
}
