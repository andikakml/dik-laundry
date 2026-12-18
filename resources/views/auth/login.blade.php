<x-layouts.guest title="Masuk">
    @if (session('success'))
        <div class="mb-5">
            <x-alert type="success" :message="session('success')" />
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" data-turbo="false" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="form-label">Alamat Email</label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="username"
                   placeholder="admin@diklaundry.local"
                   class="form-input mt-1.5">
            @error('email')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="form-label">Password</label>
            <div class="relative mt-1.5">
                <input id="password"
                       name="password"
                       type="password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan password Anda"
                       class="form-input pr-10">
                <button type="button" id="toggle-password"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 cursor-pointer"
                        aria-label="Tampilkan atau sembunyikan password">
                    <span id="eye-show"><x-icon name="eye" class="w-4 h-4" /></span>
                    <span id="eye-hide" class="hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                <span>Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit" class="btn-primary w-full py-2.5 text-sm mt-2">
            Masuk ke Dashboard
            <x-icon name="arrow-right" class="w-4 h-4" />
        </button>
    </form>

    <script>
        (function () {
            const btn = document.getElementById('toggle-password');
            const input = document.getElementById('password');
            const showIcon = document.getElementById('eye-show');
            const hideIcon = document.getElementById('eye-hide');

            btn?.addEventListener('click', () => {
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                showIcon?.classList.toggle('hidden', isPassword);
                hideIcon?.classList.toggle('hidden', !isPassword);
            });
        })();
    </script>
</x-layouts.guest>
