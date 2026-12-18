<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CustomerService
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {}

    public static function normalizePhone(string $rawPhone): string
    {
        $digits = preg_replace('/\D+/', '', trim($rawPhone)) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '620')) {
            return '62'.substr($digits, 3);
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function paginate(string $search = '', int $perPage = 15): LengthAwarePaginator
    {
        $trimmed = trim($search);
        $normalizedPhone = $trimmed !== '' ? self::normalizePhone($trimmed) : '';

        return Customer::query()
            ->with('creator:id,name')
            ->when($trimmed !== '', function ($query) use ($trimmed, $normalizedPhone) {
                $query->where(function ($subQuery) use ($trimmed, $normalizedPhone) {
                    $subQuery->where('name', 'like', "%{$trimmed}%")
                        ->orWhere('phone', 'like', "%{$trimmed}%");

                    if ($normalizedPhone !== '' && $normalizedPhone !== $trimmed) {
                        $subQuery->orWhere('phone', 'like', "%{$normalizedPhone}%");
                    }
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function searchQuick(string $term, int $limit = 10): Collection
    {
        $trimmed = trim($term);
        if ($trimmed === '') {
            return collect();
        }

        $normalizedPhone = self::normalizePhone($trimmed);

        return Customer::query()
            ->where(function ($query) use ($trimmed, $normalizedPhone) {
                $query->where('name', 'like', "%{$trimmed}%")
                    ->orWhere('phone', 'like', "%{$trimmed}%");

                if ($normalizedPhone !== '' && $normalizedPhone !== $trimmed) {
                    $query->orWhere('phone', 'like', "%{$normalizedPhone}%");
                }
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    public function findByPhone(string $rawPhone): ?Customer
    {
        $normalized = self::normalizePhone($rawPhone);

        if ($normalized === '') {
            return null;
        }

        return Customer::query()->where('phone', $normalized)->first();
    }

    public function create(string $name, string $rawPhone, ?User $actor = null): Customer
    {
        $normalizedPhone = self::normalizePhone($rawPhone);

        $customer = Customer::query()->create([
            'name' => trim($name),
            'phone' => $normalizedPhone,
            'created_by' => $actor?->getAuthIdentifier() ?? auth()->id(),
        ]);

        $this->activityLogService->log(
            action: 'customer.created',
            description: "Mendaftarkan pelanggan baru: {$customer->name} ({$customer->display_phone}).",
            subject: $customer,
            user: $actor,
        );

        return $customer;
    }

    public function findOrCreateByPhone(string $name, string $rawPhone, ?User $actor = null): Customer
    {
        $existing = $this->findByPhone($rawPhone);

        if ($existing) {
            return $existing;
        }

        return $this->create($name, $rawPhone, $actor);
    }

    public function update(Customer $customer, string $name, string $rawPhone, ?User $actor = null): Customer
    {
        $normalizedPhone = self::normalizePhone($rawPhone);

        $customer->update([
            'name' => trim($name),
            'phone' => $normalizedPhone,
        ]);

        $this->activityLogService->log(
            action: 'customer.updated',
            description: "Memperbarui data pelanggan: {$customer->name} ({$customer->display_phone}).",
            subject: $customer,
            user: $actor,
        );

        return $customer->refresh();
    }
}
