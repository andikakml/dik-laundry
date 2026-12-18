<?php

namespace App\Services;

use App\Enums\StatusStepKey;
use App\Models\Service;
use App\Models\ServiceStatusStep;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceManagementService
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{id?: int|null, name: string, step_key: string}>  $steps
     */
    public function create(array $data, array $steps): Service
    {
        return DB::transaction(function () use ($data, $steps): Service {
            $service = Service::query()->create([
                'name' => trim((string) $data['name']),
                'slug' => $this->generateUniqueSlug((string) $data['name']),
                'price_per_kg' => $data['price_per_kg'],
                'estimated_duration_hours' => (int) $data['estimated_duration_hours'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncSteps($service, $steps);

            $this->activityLogService->log(
                action: 'service.created',
                description: "Menambahkan layanan baru: {$service->name} (Rp".number_format((float) $service->price_per_kg, 0, ',', '.').'/kg).',
                subject: $service,
            );

            return $service->load('statusSteps');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{id?: int|null, name: string, step_key: string}>  $steps
     */
    public function update(Service $service, array $data, array $steps): Service
    {
        return DB::transaction(function () use ($service, $data, $steps): Service {
            $newName = trim((string) $data['name']);
            $slug = $service->name !== $newName
                ? $this->generateUniqueSlug($newName, $service->id)
                : $service->slug;

            $service->update([
                'name' => $newName,
                'slug' => $slug,
                'price_per_kg' => $data['price_per_kg'],
                'estimated_duration_hours' => (int) $data['estimated_duration_hours'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            $this->syncSteps($service, $steps);

            $this->activityLogService->log(
                action: 'service.updated',
                description: "Memperbarui layanan: {$service->name} (Rp".number_format((float) $service->price_per_kg, 0, ',', '.').'/kg).',
                subject: $service,
            );

            return $service->refresh()->load('statusSteps');
        });
    }

    public function toggleActive(Service $service): Service
    {
        $service->update([
            'is_active' => ! $service->is_active,
        ]);

        $statusLabel = $service->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->activityLogService->log(
            action: 'service.toggled',
            description: "Layanan {$service->name} {$statusLabel}.",
            subject: $service,
        );

        return $service->refresh();
    }

    /**
     * @param  array<int, array{id?: int|null, name: string, step_key: string}>  $steps
     */
    private function syncSteps(Service $service, array $steps): void
    {
        $orderedSteps = $this->normalizeStepSequence($steps);
        $keptIds = [];

        // Shift existing sort orders to prevent unique constraint collisions during reorder
        ServiceStatusStep::query()
            ->where('service_id', $service->id)
            ->update(['sort_order' => DB::raw('sort_order + 1000')]);

        foreach ($orderedSteps as $index => $stepData) {
            $sortOrder = $index + 1;
            $stepId = isset($stepData['id']) && $stepData['id'] !== null && $stepData['id'] !== ''
                ? (int) $stepData['id']
                : null;

            $existing = $stepId
                ? ServiceStatusStep::query()
                    ->where('service_id', $service->id)
                    ->where('id', $stepId)
                    ->first()
                : null;

            if ($existing) {
                $existing->update([
                    'name' => trim($stepData['name']),
                    'step_key' => $stepData['step_key'],
                    'sort_order' => $sortOrder,
                ]);
                $keptIds[] = $existing->id;
            } else {
                $created = ServiceStatusStep::query()->create([
                    'service_id' => $service->id,
                    'name' => trim($stepData['name']),
                    'step_key' => $stepData['step_key'],
                    'sort_order' => $sortOrder,
                ]);
                $keptIds[] = $created->id;
            }
        }

        ServiceStatusStep::query()
            ->where('service_id', $service->id)
            ->whereNotIn('id', $keptIds)
            ->delete();
    }

    /**
     * Guarantee canonical lifecycle order:
     * received -> process... -> ready_for_pickup -> completed.
     *
     * @param  array<int, array{id?: int|null, name: string, step_key: string}>  $steps
     * @return array<int, array{id?: int|null, name: string, step_key: string}>
     */
    private function normalizeStepSequence(array $steps): array
    {
        $received = null;
        $processes = [];
        $ready = null;
        $completed = null;

        foreach ($steps as $step) {
            $name = trim((string) ($step['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $key = (string) ($step['step_key'] ?? StatusStepKey::Process->value);

            match ($key) {
                StatusStepKey::Received->value => $received ??= [
                    'id' => $step['id'] ?? null,
                    'name' => $name,
                    'step_key' => StatusStepKey::Received->value,
                ],
                StatusStepKey::ReadyForPickup->value => $ready ??= [
                    'id' => $step['id'] ?? null,
                    'name' => $name,
                    'step_key' => StatusStepKey::ReadyForPickup->value,
                ],
                StatusStepKey::Completed->value => $completed ??= [
                    'id' => $step['id'] ?? null,
                    'name' => $name,
                    'step_key' => StatusStepKey::Completed->value,
                ],
                default => $processes[] = [
                    'id' => $step['id'] ?? null,
                    'name' => $name,
                    'step_key' => StatusStepKey::Process->value,
                ],
            };
        }

        $received ??= ['id' => null, 'name' => 'Diterima', 'step_key' => StatusStepKey::Received->value];
        $ready ??= ['id' => null, 'name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value];
        $completed ??= ['id' => null, 'name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value];

        return [
            $received,
            ...$processes,
            $ready,
            $completed,
        ];
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'layanan';
        $slug = $base;
        $counter = 2;

        while (
            Service::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
