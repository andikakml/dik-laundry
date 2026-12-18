<x-layouts.app title="Layanan" subtitle="Kelola jenis layanan, harga per kg, estimasi pengerjaan, dan tahapan proses">
    <x-slot:headerActions>
        <a href="{{ route('services.create') }}" class="btn-primary">
            <x-icon name="plus" class="w-4 h-4" />
            Tambah Layanan
        </a>
    </x-slot:headerActions>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @forelse ($services as $service)
            <div class="surface-card flex flex-col overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:border-sky-300/80">
                <div class="border-b border-slate-100 bg-gradient-to-br from-slate-50/80 to-white p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold tracking-tight text-slate-900">{{ $service->name }}</h2>
                            @if ($service->description)
                                <p class="mt-1 text-xs text-slate-500">{{ $service->description }}</p>
                            @endif
                        </div>
                        <x-badge :variant="$service->is_active ? 'emerald' : 'slate'">
                            {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </div>

                    <div class="mt-4 flex items-baseline justify-between rounded-xl bg-white px-4 py-3 ring-1 ring-slate-200/80">
                        <div>
                            <span class="text-2xl font-bold tracking-tight text-sky-700 tabular-nums">
                                Rp{{ number_format((float) $service->price_per_kg, 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-medium text-slate-400">/ kg</span>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                            <x-icon name="clock" class="w-3 h-3" />
                            {{ $service->formatted_estimated_duration }}
                        </span>
                    </div>
                </div>

                <div class="flex-1 p-5">
                    <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Tahapan Proses ({{ $service->statusSteps->count() }} tahap)
                    </p>
                    <ol class="space-y-2">
                        @foreach ($service->statusSteps as $step)
                            <li class="flex items-center gap-2.5 text-xs text-slate-700">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-sky-50 text-[10px] font-bold text-sky-700 ring-1 ring-sky-600/15">
                                    {{ $step->sort_order }}
                                </span>
                                <span class="flex-1 truncate font-medium">{{ $step->name }}</span>
                                <x-badge :variant="$step->step_key->badgeVariant()" :dot="false" class="text-[10px]">
                                    {{ $step->step_key->label() }}
                                </x-badge>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5">
                    <a href="{{ route('services.edit', $service) }}" class="btn-secondary py-1.5 px-3">
                        <x-icon name="pencil" class="w-3.5 h-3.5" />
                        Edit Layanan &amp; Tahapan
                    </a>

                    <form method="POST" action="{{ route('services.toggle-active', $service) }}"
                          data-confirm-title="{{ $service->is_active ? 'Nonaktifkan Layanan?' : 'Aktifkan Layanan?' }}"
                          data-confirm-message="Layanan {{ $service->name }} akan {{ $service->is_active ? 'disembunyikan dari form pesanan baru' : 'tersedia kembali untuk pesanan baru' }}."
                          data-confirm-button="{{ $service->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                          data-confirm-variant="{{ $service->is_active ? 'rose' : 'emerald' }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="{{ $service->is_active ? 'btn-danger-outline' : 'inline-flex items-center rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 cursor-pointer' }}">
                            {{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="lg:col-span-3 surface-card p-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                    <x-icon name="sparkles" class="w-6 h-6" />
                </div>
                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada layanan laundry terdaftar.</p>
                <a href="{{ route('services.create') }}" class="btn-primary mt-4">
                    <x-icon name="plus" class="w-4 h-4" />
                    Tambah Layanan Pertama
                </a>
            </div>
        @endforelse
    </div>
</x-layouts.app>
