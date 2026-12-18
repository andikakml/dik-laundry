<?php

namespace App\Http\Controllers;

use App\Enums\StatusStepKey;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Models\Service;
use App\Services\ServiceManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(
        private readonly ServiceManagementService $serviceManagementService,
    ) {}

    public function index(): View
    {
        $services = Service::query()
            ->with('statusSteps')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('services.index', [
            'services' => $services,
        ]);
    }

    public function create(): View
    {
        $defaultSteps = [
            ['name' => 'Diterima', 'step_key' => StatusStepKey::Received->value],
            ['name' => 'Sedang Dicuci', 'step_key' => StatusStepKey::Process->value],
            ['name' => 'Sedang Dikeringkan', 'step_key' => StatusStepKey::Process->value],
            ['name' => 'Sedang Dikemas', 'step_key' => StatusStepKey::Process->value],
            ['name' => 'Siap Diambil', 'step_key' => StatusStepKey::ReadyForPickup->value],
            ['name' => 'Selesai / Sudah Diambil', 'step_key' => StatusStepKey::Completed->value],
        ];

        return view('services.create', [
            'defaultSteps' => $defaultSteps,
        ]);
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $service = $this->serviceManagementService->create(
            data: [
                'name' => $validated['name'],
                'price_per_kg' => $validated['price_per_kg'],
                'estimated_duration_hours' => $validated['estimated_duration_hours'] ?? 24,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ],
            steps: $validated['steps'],
        );

        return redirect()->route('services.index')
            ->with('success', "Layanan {$service->name} berhasil ditambahkan.");
    }

    public function edit(Service $service): View
    {
        $service->load('statusSteps');

        return view('services.edit', [
            'service' => $service,
        ]);
    }

    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        $validated = $request->validated();

        $this->serviceManagementService->update(
            service: $service,
            data: [
                'name' => $validated['name'],
                'price_per_kg' => $validated['price_per_kg'],
                'estimated_duration_hours' => $validated['estimated_duration_hours'] ?? $service->estimated_duration_hours ?? 24,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ],
            steps: $validated['steps'],
        );

        return redirect()->route('services.index')
            ->with('success', "Layanan {$service->name} berhasil diperbarui.");
    }

    public function toggleActive(Service $service): RedirectResponse
    {
        $updated = $this->serviceManagementService->toggleActive($service);
        $statusLabel = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Layanan {$updated->name} berhasil {$statusLabel}.");
    }
}
