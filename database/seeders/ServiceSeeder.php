<?php

namespace Database\Seeders;

use App\Enums\StatusStepKey;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Cuci Kering',
                'slug' => 'cuci-kering',
                'price_per_kg' => 5000,
                'estimated_duration_hours' => 24,
                'description' => 'Layanan cuci dan pengeringan tanpa lipat/setrika.',
                'steps' => [
                    ['name' => 'Diterima', 'step_key' => StatusStepKey::Received->value],
                    ['name' => 'Sedang Dicuci', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dikeringkan', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dikemas', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value],
                    ['name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value],
                ],
            ],
            [
                'name' => 'Cuci Kering Lipat',
                'slug' => 'cuci-kering-lipat',
                'price_per_kg' => 6000,
                'estimated_duration_hours' => 36,
                'description' => 'Layanan cuci, pengeringan, dan lipat rapi siap simpan.',
                'steps' => [
                    ['name' => 'Diterima', 'step_key' => StatusStepKey::Received->value],
                    ['name' => 'Sedang Dicuci', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dikeringkan', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dilipat', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dikemas', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value],
                    ['name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value],
                ],
            ],
            [
                'name' => 'Cuci Kering Setrika',
                'slug' => 'cuci-kering-setrika',
                'price_per_kg' => 7000,
                'estimated_duration_hours' => 48,
                'description' => 'Layanan lengkap cuci, pengeringan, setrika uap, dan lipat rapi.',
                'steps' => [
                    ['name' => 'Diterima', 'step_key' => StatusStepKey::Received->value],
                    ['name' => 'Sedang Dicuci', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dikeringkan', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Disetrika', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Sedang Dikemas', 'step_key' => StatusStepKey::Process->value],
                    ['name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value],
                    ['name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value],
                ],
            ],
        ];

        foreach ($services as $item) {
            $service = Service::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'price_per_kg' => $item['price_per_kg'],
                    'estimated_duration_hours' => $item['estimated_duration_hours'],
                    'description' => $item['description'],
                    'is_active' => true,
                ],
            );

            if ($service->statusSteps()->count() === 0) {
                foreach ($item['steps'] as $index => $step) {
                    $service->statusSteps()->create([
                        'name' => $step['name'],
                        'step_key' => $step['step_key'],
                        'sort_order' => $index + 1,
                    ]);
                }
            }
        }
    }
}
