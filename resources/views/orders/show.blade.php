@php
    $isReadyForPickup = $order->current_status_key === \App\Enums\StatusStepKey::ReadyForPickup;
    $isCompleted = $order->current_status_key === \App\Enums\StatusStepKey::Completed;
    $isPaid = $order->payment_status === \App\Enums\PaymentStatus::Paid;
    $isAdmin = auth()->user()?->isAdmin() ?? false;
    $isStaff = ! $isAdmin;
    $allSteps = $order->service?->statusSteps ?? collect();
    $currentStepOrder = $allSteps->firstWhere('id', $order->current_status_step_id)?->sort_order
        ?? $allSteps->firstWhere('step_key', $order->current_status_key)?->sort_order
        ?? 0;
    $totalSteps = max(1, $allSteps->count());
    $progressPct = $isCompleted ? 100 : (int) round(($currentStepOrder / $totalSteps) * 100);
    $immediateNextStep = $nextSteps->first();
@endphp
<x-layouts.app title="Detail Pesanan {{ $order->order_number }}" subtitle="Nota digital, progres cucian, dan histori status">
    <x-slot:headerActions>
        @if ($isStaff)
            @if ($isCompleted)
                <a href="{{ $completedWhatsappUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn-emerald">
                    <x-icon name="message-circle" class="w-3.5 h-3.5" />
                    Kirim WA Terima Kasih
                </a>
            @endif
            @if ($isReadyForPickup)
                <a href="#serah-terima" class="btn-emerald">
                    <x-icon name="check-circle" class="w-3.5 h-3.5" />
                    Serahkan Cucian
                </a>
                <a href="{{ $readyWhatsappUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn-amber">
                    <x-icon name="message-circle" class="w-3.5 h-3.5" />
                    Kirim WA Siap Diambil
                </a>
            @endif
            <a href="{{ $receiptWhatsappUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="{{ $isCompleted ? 'btn-secondary' : 'btn-emerald' }}">
                <x-icon name="message-circle" class="w-3.5 h-3.5" />
                Kirim Nota WhatsApp
            </a>
        @endif
        <a href="{{ route('orders.index') }}" class="btn-secondary">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            Kembali
        </a>
    </x-slot:headerActions>

    @if ($isCompleted)
        <div class="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 sm:px-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600">
                    <x-icon name="check-circle" class="w-5 h-5" />
                </div>
                <div>
                    <p class="text-sm font-bold text-emerald-950">Cucian Sudah Diambil (Selesai)</p>
                    <p class="mt-0.5 text-xs text-emerald-800">
                        Diserahkan pada {{ $order->completed_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB.
                        Kirim pesan terima kasih ke pelanggan melalui WhatsApp.
                    </p>
                </div>
            </div>
            <a href="{{ $completedWhatsappUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="btn-emerald shrink-0">
                <x-icon name="message-circle" class="w-3.5 h-3.5" />
                Kirim WA Terima Kasih
            </a>
        </div>
    @elseif ($isReadyForPickup)
        <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 sm:px-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-600">
                    <x-icon name="check-circle" class="w-5 h-5" />
                </div>
                <div>
                    <p class="text-sm font-bold text-amber-950">Cucian Siap Diambil</p>
                    <p class="mt-0.5 text-xs text-amber-800">
                        Siap sejak {{ $order->ready_for_pickup_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB.
                        Kirim notifikasi WhatsApp atau langsung serahkan cucian saat pelanggan datang.
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="#serah-terima" class="btn-emerald">
                    <x-icon name="check-circle" class="w-3.5 h-3.5" />
                    Tandai Sudah Diambil
                </a>
                <a href="{{ $readyWhatsappUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn-amber">
                    <x-icon name="message-circle" class="w-3.5 h-3.5" />
                    Kirim WhatsApp
                </a>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column: Main Order Info --}}
        <div class="space-y-5 lg:col-span-2">
            {{-- Interactive Status Workflow & Stepper --}}
            @if ($allSteps->isNotEmpty())
                <x-card title="Progres &amp; Ubah Status Cucian" subtitle="{{ $order->service_name_snapshot }} &middot; Tahap {{ min($currentStepOrder, $totalSteps) }} dari {{ $totalSteps }}" icon="sparkles">
                    <x-slot:headerActions>
                        <x-badge :variant="$order->current_status_key->badgeVariant()">
                            {{ $order->current_status_name }}
                        </x-badge>
                    </x-slot:headerActions>

                    {{-- Progress Bar --}}
                    <div class="mb-4">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-[#edf3f8]">
                            <div class="h-full rounded-full transition-all duration-300 {{ $isCompleted ? 'bg-[#0d6b53]' : ($isReadyForPickup ? 'bg-amber-500' : 'bg-[#0e2631]') }}"
                                 style="width: {{ $progressPct }}%"></div>
                        </div>
                    </div>

                    {{-- Visual Stepper --}}
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
                        @foreach ($allSteps as $step)
                            @php
                                $done = $step->sort_order < $currentStepOrder || ($isCompleted && $step->sort_order <= $currentStepOrder);
                                $current = ! $isCompleted && $step->sort_order === $currentStepOrder;
                                $isNext = ! $isCompleted && $immediateNextStep && $step->id === $immediateNextStep->id;
                            @endphp
                            <div class="flex items-center gap-2 rounded-2xl border px-3 py-2 text-xs
                                {{ $done ? 'border-[#cde6dd] bg-[#e9f6f1] text-[#0d6b53]' : ($current ? 'border-[#0e2631] bg-[#edf3f8] text-[#0e2631] ring-2 ring-[#98b8d1]/40' : ($isNext ? 'border-dashed border-[#98b8d1] bg-white text-[#0e2631]' : 'border-[#e6eef4] bg-[#f7fafc] text-[#8aa0ae]')) }}">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold
                                    {{ $done ? 'bg-[#111315] text-white' : ($current ? 'bg-[#0e2631] text-white' : ($isNext ? 'bg-[#e7f0f7] text-[#0e2631]' : 'bg-[#e3ecf2] text-[#7c94a3]')) }}">
                                    @if ($done)
                                        <x-icon name="check" class="w-3 h-3" />
                                    @else
                                        {{ $step->sort_order }}
                                    @endif
                                </span>
                                <span class="truncate font-semibold">{{ $step->name }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- 1-Click Action Bar (Staff Only; Admin is Read-Only Monitoring) --}}
                    @if ($isStaff)
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            @if ($isCompleted)
                                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                                    <x-icon name="check-circle" class="w-4 h-4 shrink-0 text-emerald-600" />
                                    <span>Seluruh tahapan selesai. Cucian diserahkan pada {{ $order->completed_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB.</span>
                                </div>
                            @elseif ($immediateNextStep && $immediateNextStep->step_key !== \App\Enums\StatusStepKey::Completed)
                                <form method="POST" action="{{ route('orders.status.update', $order) }}"
                                      class="flex flex-col gap-2.5 sm:flex-row sm:items-center"
                                      data-confirm-title="Konfirmasi Ubah Status Cucian"
                                      data-confirm-message="Ubah status pesanan {{ $order->order_number }} dari &quot;{{ $order->current_status_name }}&quot; menjadi &quot;{{ $immediateNextStep->name }}&quot;?"
                                      data-confirm-button="Ya, Ubah Status"
                                      data-confirm-variant="{{ $immediateNextStep->step_key === \App\Enums\StatusStepKey::ReadyForPickup ? 'amber' : 'sky' }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="service_status_step_id" value="{{ $immediateNextStep->id }}">
                                    <input type="text" name="notes" value="{{ old('notes') }}"
                                           placeholder="Catatan singkat (opsional, misal: masuk mesin 2)..."
                                           class="form-input flex-1 py-2 text-xs">
                                    <button type="submit"
                                            class="{{ $immediateNextStep->step_key === \App\Enums\StatusStepKey::ReadyForPickup ? 'btn-amber' : 'btn-primary' }} shrink-0 py-2.5 px-4 text-xs">
                                        <span>Lanjut ke: {{ $immediateNextStep->name }}</span>
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                    </button>
                                </form>

                                @if ($nextSteps->count() > 1)
                                    <details class="mt-3">
                                        <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-sky-700">
                                            Atau lompat ke tahap lain...
                                        </summary>
                                        <form method="POST" action="{{ route('orders.status.update', $order) }}"
                                              class="mt-2.5 space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                                              id="status-update-form"
                                              data-confirm-title="Konfirmasi Ubah Status Cucian"
                                              data-confirm-message="Ubah status pesanan {{ $order->order_number }} menjadi &quot;{{ $immediateNextStep->name }}&quot;?"
                                              data-confirm-button="Ya, Simpan Status"
                                              data-confirm-variant="sky">
                                            @csrf
                                            @method('PATCH')
                                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                <select id="service_status_step_id" name="service_status_step_id" required class="form-select py-2 text-xs">
                                                    @foreach ($nextSteps as $idx => $step)
                                                        <option value="{{ $step->id }}"
                                                                data-step-key="{{ $step->step_key->value }}"
                                                                {{ old('service_status_step_id', $immediateNextStep->id) == $step->id ? 'selected' : '' }}>
                                                            {{ $step->sort_order }}. {{ $step->name }} {{ $idx === 0 ? '(Tahap Berikutnya)' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="notes" value="{{ old('notes') }}"
                                                       placeholder="Catatan perubahan (opsional)"
                                                       class="form-input py-2 text-xs">
                                            </div>

                                            @if (! $isPaid)
                                                <div id="unpaid-warning-box" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                                                    <p class="font-semibold">Pesanan belum lunas.</p>
                                                    <p class="mt-0.5">Gunakan panel <strong>Serahkan Cucian</strong> di kanan untuk melunasi sekaligus menyelesaikan pesanan.</p>
                                                </div>
                                            @endif

                                            <div class="flex justify-end">
                                                <button type="submit" class="btn-dark py-2 px-4 text-xs">
                                                    Simpan Tahap Terpilih
                                                </button>
                                            </div>
                                        </form>
                                    </details>
                                @endif
                            @elseif ($isReadyForPickup)
                                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5">
                                    <p class="text-xs font-medium text-amber-900">
                                        Cucian sudah di tahap <strong>Siap Diambil</strong>. Gunakan panel <strong>Serahkan Cucian</strong> saat pelanggan datang mengambil.
                                    </p>
                                    <a href="#serah-terima" class="btn-emerald shrink-0 py-1.5 px-3">
                                        Serahkan Cucian
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </x-card>
            @endif

            <x-card title="Informasi Nota" icon="receipt">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nomor Nota</p>
                        <p class="mt-1 font-mono text-base font-bold text-slate-900">{{ $order->order_number }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Status</p>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <x-badge :variant="$order->current_status_key->badgeVariant()">
                                {{ $order->current_status_name }}
                            </x-badge>
                            <x-badge :variant="$order->payment_status->badgeVariant()">
                                {{ $order->payment_status->label() }}
                            </x-badge>
                        </div>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pelanggan</p>
                        <p class="mt-1 font-semibold text-slate-900">
                            <a href="{{ route('customers.show', $order->customer) }}" class="hover:text-sky-600">
                                {{ $order->customer->name }}
                            </a>
                        </p>
                        <p class="font-mono text-xs text-slate-500">{{ $order->customer->display_phone }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Layanan (Snapshot)</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $order->service_name_snapshot }}</p>
                        <p class="text-xs text-slate-500 tabular-nums">
                            Rp{{ number_format((float) $order->price_per_kg_snapshot, 0, ',', '.') }}/kg &middot; Estimasi {{ $order->estimated_duration_hours_snapshot }} jam
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tanggal Masuk</p>
                        <p class="mt-1 text-sm font-medium text-slate-800 tabular-nums">{{ $order->received_at->translatedFormat('d M Y, H:i') }} WIB</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Estimasi Selesai</p>
                        <p class="mt-1 text-sm font-medium text-slate-800 tabular-nums">{{ $order->estimated_finish_at->translatedFormat('d M Y, H:i') }} WIB</p>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4 sm:grid-cols-4">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500">Berat Cucian</p>
                        <p class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ $order->formatted_weight }} kg</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500">Total Tagihan</p>
                        <p class="mt-1 text-base font-bold text-slate-900 tabular-nums">
                            Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500">Sudah Dibayar</p>
                        <p class="mt-1 text-base font-bold text-emerald-700 tabular-nums">
                            Rp{{ number_format((float) $order->paid_amount, 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500">Sisa Pembayaran</p>
                        <p class="mt-1 text-base font-bold tabular-nums {{ (float) $order->remaining_amount > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                            Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                @if ($order->notes)
                    <div class="mt-4 rounded-xl border border-amber-200/90 bg-amber-50/70 px-4 py-3">
                        <p class="text-xs font-semibold text-amber-800">Catatan Pesanan</p>
                        <p class="mt-0.5 text-sm text-amber-950">{{ $order->notes }}</p>
                    </div>
                @endif

                @if ($order->unpaid_completion_approved_by)
                    <div class="mt-4 rounded-xl border border-indigo-200/90 bg-indigo-50/70 px-4 py-3">
                        <p class="text-xs font-semibold text-indigo-900">
                            Persetujuan Khusus Pengambilan Belum Lunas (Admin: {{ $order->unpaidCompletionApprover?->name ?? '-' }})
                        </p>
                        <p class="mt-0.5 text-xs text-indigo-800">{{ $order->unpaid_completion_reason }}</p>
                    </div>
                @endif
            </x-card>

            {{-- Rincian Isi Cucian --}}
            <x-card title="Rincian Isi Cucian" subtitle="Data opsional yang dicatat staff saat penerimaan" icon="package">
                @if ($order->items->isEmpty())
                    <p class="text-sm text-slate-500">Tidak ada rincian isi pakaian dicatat untuk pesanan ini.</p>
                @else
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach ($order->items as $item)
                            <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 px-3.5 py-2.5 text-sm">
                                <span class="font-medium text-slate-700">{{ $item->item_name }}</span>
                                <span class="rounded-lg bg-white px-2 py-0.5 text-xs font-bold text-slate-900 shadow-2xs ring-1 ring-slate-200/80 tabular-nums">{{ $item->quantity }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Riwayat Pembayaran Pesanan --}}
            <x-card title="Riwayat Pembayaran" subtitle="Seluruh transaksi pembayaran untuk pesanan ini" icon="wallet">
                @if ($order->payments->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada pembayaran tercatat untuk pesanan ini.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($order->payments as $payment)
                            <div class="rounded-xl border p-4 {{ $payment->isValid() ? 'border-slate-200/90 bg-white' : 'border-rose-200 bg-rose-50/40' }}">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-slate-900">{{ $payment->transaction_number }}</span>
                                            <x-badge :variant="$payment->payment_method->badgeVariant()">{{ $payment->payment_method->label() }}</x-badge>
                                            <x-badge :variant="$payment->status->badgeVariant()">{{ $payment->status->label() }}</x-badge>
                                        </div>
                                        <p class="mt-1.5 text-xs text-slate-500 tabular-nums">
                                            {{ $payment->paid_at->translatedFormat('d M Y, H:i') }} WIB &middot; Diterima oleh {{ $payment->receiver?->name ?? '-' }}
                                        </p>
                                        @if ($payment->notes)
                                            <p class="mt-1 text-xs text-slate-600">Catatan: {{ $payment->notes }}</p>
                                        @endif
                                        @if (! $payment->isValid())
                                            <p class="mt-1 text-xs font-medium text-rose-700">
                                                Dibatalkan oleh {{ $payment->voider?->name ?? '-' }} ({{ $payment->voided_at?->translatedFormat('d M Y, H:i') }}): {{ $payment->void_reason }}
                                            </p>
                                        @endif
                                    </div>
                                    <p class="text-sm font-bold tabular-nums {{ $payment->isValid() ? 'text-slate-900' : 'text-slate-400 line-through' }}">
                                        Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}
                                    </p>
                                </div>

                                @if ($isAdmin && $payment->isValid())
                                    <details class="mt-3 border-t border-slate-100 pt-2.5">
                                        <summary class="cursor-pointer text-xs font-semibold text-rose-600 hover:underline">
                                            Batalkan / Koreksi Transaksi (Admin)
                                        </summary>
                                        <form method="POST" action="{{ route('payments.void', $payment) }}"
                                              class="mt-2.5 flex flex-col gap-2 sm:flex-row"
                                              data-confirm-title="Batalkan Transaksi Pembayaran?"
                                              data-confirm-message="Transaksi {{ $payment->transaction_number }} sebesar Rp{{ number_format((float) $payment->amount, 0, ',', '.') }} akan dibatalkan dan saldo tagihan pesanan dihitung ulang."
                                              data-confirm-button="Ya, Batalkan Transaksi"
                                              data-confirm-variant="rose">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="void_reason" required minlength="5"
                                                   placeholder="Tulis alasan pembatalan transaksi..."
                                                   class="form-input flex-1 py-1.5 text-xs border-rose-300 focus:border-rose-500 focus:ring-rose-500/15">
                                            <button type="submit"
                                                    class="shrink-0 rounded-xl bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                                Konfirmasi Batalkan
                                            </button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Histori Status --}}
            <x-card title="Histori Status Cucian" subtitle="Seluruh perubahan status tercatat secara permanen" icon="clock">
                <ol class="relative space-y-4 border-l-2 border-slate-200 pl-5">
                    @foreach ($order->statusHistories as $history)
                        <li class="relative">
                            <span class="absolute -left-[27px] top-0.5 flex h-3 w-3 rounded-full {{ $loop->last ? 'bg-sky-600 ring-4 ring-sky-100' : 'bg-emerald-500 ring-4 ring-white' }}"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-900">
                                    @if ($history->from_status_name)
                                        <span class="font-normal text-slate-400">{{ $history->from_status_name }} &rarr;</span>
                                    @endif
                                    {{ $history->to_status_name }}
                                </p>
                                <span class="text-xs font-medium text-slate-400 tabular-nums">
                                    {{ $history->changed_at->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Oleh: {{ $history->changedBy?->name ?? 'Sistem' }}
                                @if ($history->notes)
                                    &middot; {{ $history->notes }}
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>

        {{-- Right Column: Role-specific Controls --}}
        <div class="space-y-5 lg:col-span-1">
            @if ($isAdmin)
                <x-card title="Kontrol &amp; Monitoring Admin" subtitle="Aksi operasional harian (status, pembayaran, WA) dilakukan oleh Staff" icon="shield">
                    <p class="text-xs leading-relaxed text-[#5b7482]">
                        Sebagai <strong>Admin</strong>, Anda dapat memantau seluruh detail pesanan, membatalkan/mengoreksi transaksi pembayaran yang keliru pada riwayat pembayaran, serta memberikan persetujuan khusus pengambilan belum lunas di bawah ini.
                    </p>

                    @if (! $isCompleted && ! $isPaid)
                        <div class="mt-4 border-t border-[#edf3f8] pt-4">
                            <p class="text-xs font-bold text-[#0e2631]">Persetujuan Khusus Ambil Belum Lunas</p>
                            <p class="mt-0.5 text-[11px] text-[#5b7482]">
                                Sisa tagihan Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }}. Isi alasan persetujuan jika cucian diizinkan diambil sebelum lunas.
                            </p>
                            <form method="POST" action="{{ route('orders.pickup', $order) }}" class="mt-3 space-y-2.5"
                                  data-confirm-title="Setujui Pengambilan Belum Lunas?"
                                  data-confirm-message="Pesanan {{ $order->order_number }} akan ditandai Selesai / Sudah Diambil dengan status belum lunas atas persetujuan Admin."
                                  data-confirm-button="Ya, Setujui &amp; Selesaikan"
                                  data-confirm-variant="rose">
                                @csrf
                                <input type="hidden" name="settle_payment" value="0">
                                <textarea name="unpaid_approval_reason" rows="2" required
                                          placeholder="Tulis alasan persetujuan khusus Admin..."
                                          class="form-input py-2 text-xs">{{ old('unpaid_approval_reason') }}</textarea>
                                <button type="submit" class="btn-danger-outline w-full py-2">
                                    Serahkan Tanpa Pelunasan (Admin)
                                </button>
                            </form>
                        </div>
                    @endif
                </x-card>
            @endif

            @if ($isStaff)
            {{-- Quick Handover / Sudah Diambil Card (Staff Only) --}}
            @if (! $isCompleted)
                <div id="serah-terima" class="scroll-mt-24">
                    <x-card title="Serahkan Cucian (Sudah Diambil)"
                            subtitle="{{ $isPaid ? 'Tagihan sudah lunas, langsung serahkan cucian' : 'Lunasi sisa tagihan sekaligus tandai sudah diambil dalam 1 langkah' }}"
                            icon="check-circle"
                            class="{{ $isReadyForPickup ? 'ring-2 ring-emerald-500/25 border-emerald-300/90' : '' }}">
                        @if ($isPaid)
                            <form method="POST" action="{{ route('orders.pickup', $order) }}" class="space-y-3.5">
                                @csrf
                                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                                    <x-icon name="check-circle" class="w-4 h-4 shrink-0 text-emerald-600" />
                                    <span>Pembayaran Lunas &middot; Siap diserahkan</span>
                                </div>

                                <div>
                                    <label for="pickup_notes_paid" class="form-label">Catatan Serah Terima (Opsional)</label>
                                    <input id="pickup_notes_paid" name="notes" type="text" value="{{ old('notes') }}"
                                           placeholder="Contoh: Diambil langsung oleh pelanggan"
                                           class="form-input mt-1.5">
                                </div>

                                <button type="submit" class="btn-emerald w-full py-2.5 text-sm">
                                    <x-icon name="check-circle" class="w-4 h-4" />
                                    Tandai Sudah Diambil
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('orders.pickup', $order) }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="settle_payment" value="1">
                                <input type="hidden" name="idempotency_key" value="{{ $pickupIdempotencyKey }}">

                                <div class="flex items-center justify-between rounded-xl border border-amber-200/90 bg-amber-50/80 px-3.5 py-2.5">
                                    <span class="text-xs font-semibold text-amber-900">Sisa Tagihan</span>
                                    <span class="text-sm font-bold text-rose-600 tabular-nums">
                                        Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div>
                                    <label for="pickup_payment_method" class="form-label">Metode Pelunasan</label>
                                    <select id="pickup_payment_method" name="payment_method" required class="form-select mt-1.5">
                                        @foreach ($paymentMethods as $pm)
                                            <option value="{{ $pm->value }}" {{ old('payment_method', 'cash') === $pm->value ? 'selected' : '' }}>
                                                {{ $pm->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_method') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="pickup_notes_unpaid" class="form-label">Catatan Pengambilan (Opsional)</label>
                                    <input id="pickup_notes_unpaid" name="notes" type="text" value="{{ old('notes') }}"
                                           placeholder="Contoh: Lunas & diambil oleh keluarga"
                                           class="form-input mt-1.5">
                                </div>

                                <button type="submit" class="btn-emerald w-full py-2.5 text-sm">
                                    <x-icon name="check-circle" class="w-4 h-4" />
                                    Lunasi Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }} &amp; Sudah Diambil
                                </button>
                            </form>

                            @if ($isAdmin)
                                <details class="mt-4 border-t border-slate-100 pt-3">
                                    <summary class="cursor-pointer text-xs font-semibold text-slate-500 hover:text-rose-600">
                                        Serahkan belum lunas (Persetujuan Khusus Admin)
                                    </summary>
                                    <form method="POST" action="{{ route('orders.pickup', $order) }}" class="mt-3 space-y-2.5">
                                        @csrf
                                        <input type="hidden" name="settle_payment" value="0">
                                        <textarea name="unpaid_approval_reason" rows="2" required
                                                  placeholder="Tulis alasan persetujuan khusus Admin..."
                                                  class="form-input py-2 text-xs border-rose-200 focus:border-rose-500 focus:ring-rose-500/15">{{ old('unpaid_approval_reason') }}</textarea>
                                        <button type="submit" class="btn-danger-outline w-full py-2">
                                            Serahkan Tanpa Pelunasan
                                        </button>
                                    </form>
                                </details>
                            @endif
                        @endif
                    </x-card>
                </div>
            @endif

            {{-- Catat Pembayaran Panel (Pelunasan Penuh) --}}
            <x-card title="Catat Pelunasan" subtitle="Pelunasan penuh sesuai tagihan pesanan">
                @if ($isPaid)
                    <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-xs font-semibold text-emerald-800">
                        <x-icon name="check-circle" class="w-4 h-4 shrink-0 text-emerald-600" />
                        <span>Tagihan sudah lunas (Rp{{ number_format((float) $order->paid_amount, 0, ',', '.') }}).</span>
                    </div>
                @else
                    <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $paymentIdempotencyKey }}">
                        <input type="hidden" name="amount" value="{{ (int) round((float) $order->remaining_amount) }}">

                        <div class="flex items-center justify-between rounded-xl border border-[#dce6ee] bg-[#f5f9fc] px-3.5 py-2.5">
                            <span class="text-xs font-semibold text-[#5b7482]">Total Pelunasan</span>
                            <span class="text-sm font-bold text-[#0e2631] tabular-nums">
                                Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }}
                            </span>
                        </div>

                        <div>
                            <label for="payment_method" class="form-label">Metode Pembayaran</label>
                            <select id="payment_method" name="payment_method" required class="form-select mt-1.5">
                                @foreach ($paymentMethods as $pm)
                                    <option value="{{ $pm->value }}" {{ old('payment_method', 'cash') === $pm->value ? 'selected' : '' }}>
                                        {{ $pm->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('payment_method') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="payment_notes" class="form-label">Catatan (Opsional)</label>
                            <input id="payment_notes" name="notes" type="text" value="{{ old('notes') }}"
                                   placeholder="Contoh: Transfer BCA / uang pas"
                                   class="form-input mt-1.5">
                        </div>

                        <button type="submit" class="btn-emerald w-full py-2.5 text-sm">
                            Catat Pelunasan Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }}
                        </button>
                    </form>
                @endif
            </x-card>
            @endif

            {{-- WhatsApp Nota & Tracking Link --}}
            <x-card title="{{ $isStaff ? 'Nota Digital & Tracking' : 'Link Tracking Pelanggan' }}" subtitle="{{ $isStaff ? 'Kirim nota, pesan selesai, dan link pantau ke WhatsApp' : 'Pantau tampilan halaman tracking publik pelanggan' }}">
                @if ($isStaff)
                    <div class="space-y-2">
                        @if ($isCompleted)
                            <a href="{{ $completedWhatsappUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn-emerald w-full py-2.5 text-sm">
                                <x-icon name="message-circle" class="w-4 h-4" />
                                Kirim WA Terima Kasih
                            </a>
                        @endif
                        <a href="{{ $receiptWhatsappUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="{{ $isCompleted ? 'btn-secondary' : 'btn-emerald' }} w-full py-2.5 text-sm">
                            <x-icon name="message-circle" class="w-4 h-4" />
                            Kirim Nota via WhatsApp
                        </a>
                    </div>
                @endif

                <div class="mt-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-slate-600">Link Tracking Pelanggan</p>
                        <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 text-xs font-semibold text-sky-600 hover:text-sky-700 hover:underline">
                            Buka Halaman
                            <x-icon name="external-link" class="w-3 h-3" />
                        </a>
                    </div>
                    <div class="mt-1.5 flex items-center gap-1.5">
                        <input type="text" readonly value="{{ $order->tracking_url }}" id="tracking-url-input"
                               class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-[11px] text-slate-700">
                        <button type="button" id="copy-tracking-url" class="btn-secondary shrink-0 py-2 px-3">
                            Salin
                        </button>
                    </div>
                </div>

                @if ($isCompleted)
                    <details class="mt-4">
                        <summary class="cursor-pointer text-xs font-semibold text-emerald-700 hover:text-emerald-800">
                            Lihat pratinjau pesan WA Terima Kasih
                        </summary>
                        <pre class="mt-2 whitespace-pre-wrap rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-3.5 font-sans text-xs leading-relaxed text-slate-700">{{ $completedPreviewText }}</pre>
                    </details>
                @endif

                <details class="mt-3">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-900">
                        Lihat pratinjau pesan Nota WhatsApp
                    </summary>
                    <pre class="mt-2 whitespace-pre-wrap rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-sans text-xs leading-relaxed text-slate-700">{{ $receiptPreviewText }}</pre>
                </details>
            </x-card>
        </div>
    </div>

    <script>
        (function () {
            const copyBtn = document.getElementById('copy-tracking-url');
            const urlInput = document.getElementById('tracking-url-input');
            copyBtn?.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(urlInput.value);
                    copyBtn.textContent = 'Tersalin';
                    setTimeout(() => { copyBtn.textContent = 'Salin'; }, 1500);
                } catch (_) {
                    urlInput.select();
                }
            });

            const stepSelect = document.getElementById('service_status_step_id');
            const statusJumpForm = document.getElementById('status-update-form');
            const unpaidWarning = document.getElementById('unpaid-warning-box');
            function syncUnpaidWarning() {
                if (!stepSelect) return;
                const selected = stepSelect.options[stepSelect.selectedIndex];
                const isCompletedTarget = selected?.dataset?.stepKey === 'completed';
                if (unpaidWarning) {
                    unpaidWarning.classList.toggle('hidden', !isCompletedTarget);
                }
                if (statusJumpForm && selected) {
                    const cleanLabel = selected.textContent.replace(/^\d+\.\s*/, '').replace(/\s*\(Tahap Berikutnya\)\s*$/, '').trim();
                    statusJumpForm.dataset.confirmMessage = `Ubah status pesanan {{ $order->order_number }} dari "{{ $order->current_status_name }}" menjadi "${cleanLabel}"?`;
                    statusJumpForm.dataset.confirmVariant = selected.dataset.stepKey === 'ready_for_pickup' ? 'amber' : 'sky';
                }
            }
            stepSelect?.addEventListener('change', syncUnpaidWarning);
            syncUnpaidWarning();

            const fillRemainingBtn = document.getElementById('fill-remaining-btn');
            const paymentAmountInput = document.getElementById('payment_amount');
            fillRemainingBtn?.addEventListener('click', () => {
                if (paymentAmountInput) {
                    paymentAmountInput.value = fillRemainingBtn.dataset.remaining || '';
                    paymentAmountInput.focus();
                }
            });
        })();
    </script>
</x-layouts.app>
