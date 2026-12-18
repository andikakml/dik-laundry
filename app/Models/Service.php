<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'slug', 'price_per_kg', 'estimated_duration_hours', 'description', 'is_active'])]
class Service extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'estimated_duration_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function statusSteps(): HasMany
    {
        return $this->hasMany(ServiceStatusStep::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getFormattedEstimatedDurationAttribute(): string
    {
        $hours = (int) $this->estimated_duration_hours;

        if ($hours >= 24 && $hours % 24 === 0) {
            $days = intdiv($hours, 24);

            return "{$days} hari ({$hours} jam)";
        }

        return "{$hours} jam";
    }
}
