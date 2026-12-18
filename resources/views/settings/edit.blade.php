<x-layouts.app title="Pengaturan" subtitle="Konfigurasi profil usaha, pengingat, dan pesan WhatsApp">
    <div class="max-w-2xl">
        <x-card title="Pengaturan Aplikasi" subtitle="Identitas usaha yang tampil pada nota digital dan halaman tracking" icon="settings">
            <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="business_name" class="form-label">Nama Usaha</label>
                    <input id="business_name" name="business_name" type="text"
                           value="{{ old('business_name', $settings['business_name']) }}" required
                           class="form-input mt-1.5">
                    @error('business_name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="business_phone" class="form-label">Nomor WhatsApp Toko</label>
                        <input id="business_phone" name="business_phone" type="text"
                               value="{{ old('business_phone', $settings['business_phone']) }}"
                               placeholder="081234567890"
                               class="form-input mt-1.5 font-mono">
                        @error('business_phone') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pickup_reminder_days" class="form-label">Batas Hari Pengingat Belum Diambil</label>
                        <input id="pickup_reminder_days" name="pickup_reminder_days" type="number" min="1" max="30"
                               value="{{ old('pickup_reminder_days', $settings['pickup_reminder_days']) }}" required
                               class="form-input mt-1.5 font-semibold tabular-nums">
                        @error('pickup_reminder_days') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="business_address" class="form-label">Alamat Usaha</label>
                    <textarea id="business_address" name="business_address" rows="2"
                              class="form-input mt-1.5">{{ old('business_address', $settings['business_address']) }}</textarea>
                    @error('business_address') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="whatsapp_footer" class="form-label">Catatan Penutup Pesan WhatsApp</label>
                    <textarea id="whatsapp_footer" name="whatsapp_footer" rows="2"
                              class="form-input mt-1.5">{{ old('whatsapp_footer', $settings['whatsapp_footer']) }}</textarea>
                    @error('whatsapp_footer') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end border-t border-slate-100 pt-4">
                    <button type="submit" class="btn-primary py-2.5 px-5">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
