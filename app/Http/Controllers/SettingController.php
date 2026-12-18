<?php

namespace App\Http\Controllers;

use App\Http\Requests\Setting\UpdateSettingRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {}

    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => [
                'business_name' => Setting::getValue('business_name', 'Dik-Laundry'),
                'business_phone' => Setting::getValue('business_phone', ''),
                'business_address' => Setting::getValue('business_address', ''),
                'pickup_reminder_days' => Setting::getValue('pickup_reminder_days', '3'),
                'whatsapp_footer' => Setting::getValue('whatsapp_footer', 'Terima kasih telah mempercayakan cucian Anda kepada Dik-Laundry.'),
            ],
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Setting::setValue('business_name', $validated['business_name'], 'general');
        Setting::setValue('business_phone', $validated['business_phone'] ?? '', 'general');
        Setting::setValue('business_address', $validated['business_address'] ?? '', 'general');
        Setting::setValue('pickup_reminder_days', $validated['pickup_reminder_days'], 'reminder');
        Setting::setValue('whatsapp_footer', $validated['whatsapp_footer'] ?? '', 'whatsapp');

        $this->activityLogService->log(
            action: 'settings.updated',
            description: 'Memperbarui pengaturan aplikasi.',
            properties: ['business_name' => $validated['business_name']],
        );

        return redirect()->route('settings.edit')
            ->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
