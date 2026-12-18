@php
    $allSteps = $order->service?->statusSteps ?? collect();
    $isCompleted = $order->current_status_key === \App\Enums\StatusStepKey::Completed;
    $isReady = $order->current_status_key === \App\Enums\StatusStepKey::ReadyForPickup;
    $currentStepOrder = $allSteps->firstWhere('id', $order->current_status_step_id)?->sort_order
        ?? $allSteps->firstWhere('step_key', $order->current_status_key)?->sort_order
        ?? 0;
    $totalSteps = max(1, $allSteps->count());
    $progressPercent = $isCompleted ? 100 : (int) round(($currentStepOrder / $totalSteps) * 100);
@endphp
<x-layouts.tracking
    title="Tracking {{ $order->order_number }}"
    :business-name="$businessName"
    :business-address="$businessAddress">

    <div class="animate-page-in space-y-5">
        {{-- Hero Status Card --}}
        <div class="relative overflow-hidden rounded-[24px] {{ $isCompleted ? 'bg-[#0d6b53]' : 'bg-[#0e2631]' }} p-6 text-white shadow-[0_14px_34px_-14px_rgba(14,38,49,0.4)]">
            <div class="pointer-events-none absolute -right-10 -top-10 h-36 w-36 rounded-full bg-[#98b8d1]/20 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-12 -left-10 h-36 w-36 rounded-full bg-white/10 blur-2xl"></div>

            <div class="relative flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-white/75">Nomor Nota</p>
                    <p class="mt-0.5 font-mono text-lg font-bold tracking-tight text-white">{{ $order->order_number }}</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-xs font-semibold text-white backdrop-blur-xs ring-1 ring-white/25">
                    <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                    {{ $order->current_status_name }}
                </span>
            </div>

            <div class="relative mt-6">
                <div class="flex items-center justify-between text-xs text-white/85">
                    <span class="font-medium">Progres Pengerjaan</span>
                    <span class="font-bold tabular-nums">{{ $progressPercent }}%</span>
                </div>
                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-white/15">
                    <div class="animate-bar-x h-full rounded-full bg-white shadow-xs"
                         style="width: {{ $progressPercent }}%"></div>
                </div>
            </div>

            @if ($isReady)
                <div class="relative mt-5 flex items-start gap-2.5 rounded-xl bg-amber-400/20 px-4 py-3 text-xs text-amber-50 ring-1 ring-amber-200/40 backdrop-blur-xs">
                    <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-amber-200" />
                    <p class="leading-relaxed">
                        Cucian Anda sudah selesai diproses dan <strong class="text-white">siap diambil</strong> di {{ $businessName }}.
                    </p>
                </div>
            @endif
        </div>

        {{-- Visual Stepper Card --}}
        @if ($allSteps->isNotEmpty())
            <div class="surface-card p-5 sm:p-6">
                <h2 class="text-sm font-bold tracking-tight text-slate-900">Tahapan Layanan</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ $order->service_name_snapshot }}</p>

                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($allSteps as $step)
                        @php
                            $done = $step->sort_order < $currentStepOrder || ($isCompleted && $step->sort_order <= $currentStepOrder);
                            $current = ! $isCompleted && $step->sort_order === $currentStepOrder;
                        @endphp
                        <div class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold
                            {{ $done ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($current ? 'border-sky-400 bg-sky-50 text-sky-800 ring-2 ring-sky-500/20' : 'border-slate-200 bg-slate-50/70 text-slate-400') }}">
                            @if ($done)
                                <x-icon name="check" class="w-3.5 h-3.5 text-emerald-600" />
                            @else
                                <span class="text-[10px] font-bold">{{ $step->sort_order }}.</span>
                            @endif
                            <span>{{ $step->name }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Order Details / Digital Receipt Card --}}
        <div class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <x-icon name="receipt" class="w-4 h-4" />
                    </div>
                    <h2 class="text-sm font-bold tracking-tight text-slate-900">Detail Pesanan</h2>
                </div>
                <x-badge :variant="$order->payment_status->badgeVariant()">
                    {{ $order->payment_status->label() }}
                </x-badge>
            </div>

            <div class="p-5 sm:p-6">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Nama Pelanggan</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $order->customer->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Layanan</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $order->service_name_snapshot }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Berat</dt>
                        <dd class="font-medium text-slate-900 text-right tabular-nums">{{ $order->formatted_weight }} Kg</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-dashed border-slate-200 pt-3">
                        <dt class="font-semibold text-slate-700">Total Harga</dt>
                        <dd class="text-base font-bold text-slate-900 text-right tabular-nums">
                            Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-3">
                        <dt class="text-xs text-slate-500">Tanggal Masuk</dt>
                        <dd class="text-xs font-medium text-slate-700 text-right tabular-nums">{{ $order->received_at->translatedFormat('d M Y, H:i') }} WIB</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-xs text-slate-500">Estimasi Selesai</dt>
                        <dd class="text-xs font-medium text-slate-700 text-right tabular-nums">{{ $order->estimated_finish_at->translatedFormat('d M Y, H:i') }} WIB</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Timeline Status Card --}}
        <div class="surface-card p-5 sm:p-6">
            <h2 class="text-sm font-bold tracking-tight text-slate-900">Timeline Status Cucian</h2>
            <ol class="relative mt-4 space-y-4 border-l-2 border-slate-200 pl-5">
                @foreach ($order->statusHistories as $history)
                    <li class="relative">
                        <span class="absolute -left-[27px] top-0.5 flex h-3 w-3 rounded-full {{ $loop->last ? 'bg-sky-600 ring-4 ring-sky-100' : 'bg-emerald-500 ring-4 ring-white' }}"></span>
                        <p class="text-sm font-semibold {{ $loop->last ? 'text-sky-900' : 'text-slate-900' }}">{{ $history->to_status_name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500 tabular-nums">
                            {{ $history->changed_at->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</x-layouts.tracking>
