<x-layouts.app title="Tambah Staff" subtitle="Buat akun baru untuk operasional Dik-Laundry">
    <div class="max-w-xl">
        <x-card title="Informasi Akun" icon="user-cog">
            <form method="POST" action="{{ route('staff.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="form-input mt-1.5">
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="form-input mt-1.5">
                    @error('email') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="role" class="form-label">Role</label>
                    <select id="role" name="role" required class="form-select mt-1.5">
                        @foreach ($roles as $r)
                            <option value="{{ $r->value }}" {{ old('role', 'staff') === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="form-label">Password</label>
                        <input id="password" name="password" type="password" required class="form-input mt-1.5">
                        @error('password') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="form-input mt-1.5">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700 cursor-pointer pt-1">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                           class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <span>Akun aktif</span>
                </label>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('staff.index') }}" class="btn-secondary py-2.5 px-4">Batal</a>
                    <button type="submit" class="btn-primary py-2.5 px-5">Simpan Akun</button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
