<x-layouts.app title="Tambah Pelanggan" subtitle="Daftarkan pelanggan baru berdasarkan nomor WhatsApp">
    <div class="max-w-xl">
        <x-card title="Data Pelanggan Baru" icon="users">
            <form method="POST" action="{{ route('customers.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label">Nama Pelanggan</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                           placeholder="Contoh: Ibu Rina"
                           class="form-input mt-1.5">
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="form-label">Nomor WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                           placeholder="081234567890"
                           class="form-input mt-1.5 font-mono">
                    <p class="mt-1.5 text-xs text-slate-500">Nomor otomatis dinormalisasi ke format 628... agar tidak terjadi duplikasi.</p>
                    @error('phone') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('customers.index') }}" class="btn-secondary py-2.5 px-4">Batal</a>
                    <button type="submit" class="btn-primary py-2.5 px-5">Simpan Pelanggan</button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
