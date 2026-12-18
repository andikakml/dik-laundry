<x-layouts.app title="Edit Pelanggan" subtitle="Perbarui data pelanggan {{ $customer->name }}">
    <div class="max-w-xl">
        <x-card title="Data Pelanggan" icon="users">
            <form method="POST" action="{{ route('customers.update', $customer) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="form-label">Nama Pelanggan</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" required
                           class="form-input mt-1.5">
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="form-label">Nomor WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $customer->display_phone) }}" required
                           class="form-input mt-1.5 font-mono">
                    <p class="mt-1.5 text-xs text-slate-500">Tersimpan sebagai <span class="font-mono font-medium">{{ $customer->phone }}</span>.</p>
                    @error('phone') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('customers.show', $customer) }}" class="btn-secondary py-2.5 px-4">Batal</a>
                    <button type="submit" class="btn-primary py-2.5 px-5">Simpan Perubahan</button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
