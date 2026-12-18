<x-layouts.app title="Pelanggan" subtitle="Daftar pelanggan dan pencarian berdasarkan nama atau nomor WhatsApp">
    @if (auth()->user()?->isStaff())
        <x-slot:headerActions>
            <a href="{{ route('customers.create') }}" class="btn-primary">
                <x-icon name="plus" class="w-4 h-4" />
                Tambah Pelanggan
            </a>
        </x-slot:headerActions>
    @endif

    <x-card>
        <form method="GET" action="{{ route('customers.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 w-4 h-4 text-slate-400" />
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama atau nomor WhatsApp (08... / 628...)..."
                       class="form-input pl-10">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-dark py-2.5 px-4">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('customers.index') }}" class="btn-secondary py-2.5">Reset</a>
                @endif
            </div>
        </form>

        <div class="table-wrap">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Nama Pelanggan</th>
                        <th>Nomor WhatsApp</th>
                        <th>Tanggal Terdaftar</th>
                        <th>Didaftarkan Oleh</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('customers.show', $customer) }}" class="group flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-xs font-bold text-sky-700 ring-1 ring-sky-600/10">
                                        {{ strtoupper(substr($customer->name, 0, 2)) }}
                                    </div>
                                    <span class="font-semibold text-slate-900 group-hover:text-sky-600">{{ $customer->name }}</span>
                                </a>
                            </td>
                            <td>
                                <span class="font-mono text-xs font-semibold text-slate-700">{{ $customer->display_phone }}</span>
                                <span class="ml-1.5 text-[11px] text-slate-400">({{ $customer->phone }})</span>
                            </td>
                            <td class="text-xs text-slate-600 tabular-nums">
                                {{ $customer->created_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td class="text-xs text-slate-500">
                                {{ $customer->creator?->name ?? '-' }}
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('customers.show', $customer) }}" class="btn-secondary py-1.5 px-2.5">
                                        Riwayat
                                    </a>
                                    @if (auth()->user()?->isAdmin())
                                        <a href="{{ route('customers.edit', $customer) }}" class="btn-secondary py-1.5 px-2.5">
                                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                                            Edit
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-14 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <x-icon name="users" class="w-6 h-6" />
                                </div>
                                <p class="mt-3 text-sm font-semibold text-slate-700">
                                    @if ($search !== '')
                                        Pelanggan dengan kata kunci "{{ $search }}" tidak ditemukan.
                                    @else
                                        Belum ada pelanggan terdaftar.
                                    @endif
                                </p>
                                @if ($search === '')
                                    <p class="mt-1 text-xs text-slate-500">Klik <strong>Tambah Pelanggan</strong> untuk mulai mendaftarkan.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="mt-5 border-t border-slate-100 pt-4">
                {{ $customers->links() }}
            </div>
        @endif
    </x-card>
</x-layouts.app>
