<x-layouts.app title="Dashboard Kerja Staff" :hide-page-header="true">
    {{-- Bento Row 1: Editorial Staff Hero + Shift Cash Card (Zero Redundancy) --}}
    <div class="stagger-1 grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="cleanpro-hero relative overflow-hidden flex flex-col justify-between rounded-[24px] border border-white/95 p-6 sm:p-7 lg:col-span-8 shadow-[0_8px_28px_-14px_rgba(14,38,49,0.16)]">
            <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-white/30 blur-xl" aria-hidden="true"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-[11px] font-semibold text-[#0e2631] backdrop-blur-xs">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#0d6b53]"></span>
                    Staff &middot; {{ auth()->user()->name }}
                </span>
                <span class="text-xs font-medium text-[#0e2631]/70 tabular-nums">
                    {{ now()->translatedFormat('l, d F Y') }}
                </span>
            </div>

            <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold leading-tight tracking-[-0.03em] text-[#0e2631]">
                        Dashboard <span class="text-[#5b7482]">Kerja Staff</span>
                    </h1>
                    <p class="mt-1.5 text-xs sm:text-sm text-[#0e2631]/70">
                        Kelola antrean cucian harian, serah terima, dan pengingat pelanggan.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a href="{{ route('customers.create') }}" class="btn-secondary">
                        <x-icon name="users" class="w-3.5 h-3.5" />
                        Pelanggan Baru
                    </a>
                    <a href="{{ route('orders.create') }}" class="btn-primary px-5 py-2.5">
                        <x-icon name="plus" class="w-4 h-4" />
                        Buat Pesanan
                    </a>
                </div>
            </div>
        </div>

        {{-- Right Bento Focus Card: Setoran Shift --}}
        <div class="relative overflow-hidden flex flex-col justify-between rounded-[24px] bg-[#0e2631] p-6 text-white lg:col-span-4 shadow-[0_12px_32px_-14px_rgba(14,38,49,0.42)]">
            <div class="pointer-events-none absolute -right-10 -top-10 h-36 w-36 rounded-full bg-[#98b8d1]/15 blur-xl" aria-hidden="true"></div>
            <div class="relative flex items-center justify-between">
                <span class="text-xs font-medium text-[#98b8d1]">Setoran Saya Hari Ini</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white">
                    <x-icon name="wallet" class="w-4 h-4" />
                </span>
            </div>

            <div class="my-4">
                <p class="text-3xl font-bold tracking-tight tabular-nums">
                    Rp{{ number_format((float) $stats['my_today_income'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-[#98b8d1]">
                    {{ $myTodayPayments->count() }} transaksi diterima pada shift hari ini
                </p>
            </div>

            <a href="{{ route('payments.index') }}"
               class="inline-flex items-center justify-between rounded-full bg-white/10 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/20">
                <span>Lihat Riwayat Setoran</span>
                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
            </a>
        </div>
    </div>

    {{-- Overdue Pickup Attention Banner --}}
    @if ($stats['overdue_pickup'] > 0)
        <div class="flex flex-col gap-3 rounded-[20px] border border-[#f2c8cc] bg-[#fdf2f3] p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5" role="alert">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-rose-600 text-white">
                    <x-icon name="alert-circle" class="h-4.5 w-4.5" />
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Perhatian Pengambilan</p>
                    <p class="text-sm font-semibold text-[#0e2631]">
                        {{ $stats['overdue_pickup'] }} cucian belum diambil lebih dari {{ $reminderDays }} hari.
                    </p>
                </div>
            </div>
            <a href="#daftar-pengingat" class="btn-secondary border-rose-200 text-rose-700 hover:bg-rose-50 shrink-0">
                Lihat Pengingat
                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
            </a>
        </div>
    @endif

    {{-- 4 Operational KPI Cards --}}
    <div class="stagger-2 grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <a href="{{ route('orders.index') }}" class="kpi-card group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Pesanan Hari Ini</span>
                <x-icon name="shopping-bag" class="w-4 h-4 text-[#8aa0ae] group-hover:text-[#0e2631] transition-colors" />
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['today_orders'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Masuk hari ini</p>
        </a>

        <a href="{{ route('orders.index', ['status' => 'process']) }}" class="kpi-card group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Antrean Diproses</span>
                <x-icon name="washing-machine" class="w-4 h-4 text-[#8aa0ae] group-hover:text-[#0e2631] transition-colors" />
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['in_process'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Diterima &amp; dalam proses</p>
        </a>

        <a href="{{ route('orders.index', ['status' => 'ready_for_pickup']) }}" class="kpi-card group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Siap Diambil</span>
                <x-icon name="check-circle" class="w-4 h-4 text-amber-600" />
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['ready_for_pickup'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Menunggu diambil</p>
        </a>

        <a href="#daftar-pengingat" class="kpi-card group {{ $stats['overdue_pickup'] > 0 ? 'bg-[#fdf5f5] border-[#f2c8cc]' : '' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Belum Diambil &gt; {{ $reminderDays }} Hari</span>
                <x-icon name="clock" class="w-4 h-4 {{ $stats['overdue_pickup'] > 0 ? 'text-rose-600' : 'text-[#8aa0ae]' }}" />
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight tabular-nums {{ $stats['overdue_pickup'] > 0 ? 'text-rose-600' : 'text-[#0e2631]' }}">
                {{ $stats['overdue_pickup'] }}
            </p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Perlu pengingat WA</p>
        </a>
    </div>

    {{-- Active Laundry Queue (Quick 1-Click Status Update) --}}
    <div class="stagger-3">
    <x-card title="Antrean Kerja Cucian" subtitle="Perbarui status cucian langsung dalam 1 klik" icon="washing-machine">
        <x-slot:headerActions>
            <a href="{{ route('orders.index') }}" class="btn-secondary py-1.5 px-3">
                Semua Pesanan
                <x-icon name="arrow-right" class="w-3 h-3" />
            </a>
        </x-slot:headerActions>

        @if ($activeQueueOrders->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#cfe0ec] bg-[#f5f9fc] py-10 text-center">
                <p class="text-sm font-semibold text-[#0e2631]">Tidak ada antrean cucian aktif saat ini.</p>
                <p class="mt-1 text-xs text-[#5b7482]">Pesanan baru yang Anda buat akan langsung muncul di antrean ini.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Nota &amp; Pelanggan</th>
                            <th>Layanan</th>
                            <th>Status Saat Ini</th>
                            <th>Pembayaran</th>
                            <th class="text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeQueueOrders as $row)
                            @php
                                $order = $row['order'];
                                $nextStep = $row['next_step'];
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('orders.show', $order) }}" class="font-mono text-xs font-bold text-[#0e2631] hover:underline">
                                        {{ $order->order_number }}
                                    </a>
                                    <p class="text-sm font-semibold text-[#0e2631]">{{ $order->customer->name }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-semibold text-[#0e2631]">{{ $order->service_name_snapshot }}</p>
                                    <p class="text-[11px] text-[#5b7482] tabular-nums">
                                        {{ $order->formatted_weight }} kg &middot; Est. {{ $order->estimated_finish_at->translatedFormat('d M, H:i') }}
                                    </p>
                                </td>
                                <td>
                                    <x-badge :variant="$order->current_status_key->badgeVariant()">
                                        {{ $order->current_status_name }}
                                    </x-badge>
                                </td>
                                <td>
                                    <x-badge :variant="$order->payment_status->badgeVariant()">
                                        {{ $order->payment_status->label() }}
                                    </x-badge>
                                    @if ((float) $order->remaining_amount > 0)
                                        <p class="mt-0.5 text-[11px] font-semibold text-rose-600 tabular-nums">
                                            Sisa Rp{{ number_format((float) $order->remaining_amount, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($nextStep && $order->current_status_key !== \App\Enums\StatusStepKey::ReadyForPickup && $nextStep->step_key !== \App\Enums\StatusStepKey::Completed)
                                            <form method="POST" action="{{ route('orders.status.update', $order) }}"
                                                  data-confirm-title="Konfirmasi Ubah Status Cucian"
                                                  data-confirm-message="Ubah status pesanan {{ $order->order_number }} ({{ $order->customer->name }}) dari &quot;{{ $order->current_status_name }}&quot; menjadi &quot;{{ $nextStep->name }}&quot;?"
                                                  data-confirm-button="Ya, Ubah Status"
                                                  data-confirm-variant="{{ $nextStep->step_key === \App\Enums\StatusStepKey::ReadyForPickup ? 'amber' : 'sky' }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="service_status_step_id" value="{{ $nextStep->id }}">
                                                <input type="hidden" name="return_back" value="1">
                                                <button type="submit"
                                                        class="{{ $nextStep->step_key === \App\Enums\StatusStepKey::ReadyForPickup ? 'btn-amber' : 'btn-primary' }} py-1.5 px-3">
                                                    <span>{{ $nextStep->name }}</span>
                                                    <x-icon name="arrow-right" class="w-3 h-3" />
                                                </button>
                                            </form>
                                        @elseif ($order->current_status_key === \App\Enums\StatusStepKey::ReadyForPickup)
                                            @if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                                                <form method="POST" action="{{ route('orders.pickup', $order) }}"
                                                      data-confirm-title="Konfirmasi Pengambilan Cucian"
                                                      data-confirm-message="Tandai pesanan {{ $order->order_number }} atas nama {{ $order->customer->name }} sebagai Sudah Diambil?"
                                                      data-confirm-button="Ya, Sudah Diambil"
                                                      data-confirm-variant="emerald">
                                                    @csrf
                                                    <button type="submit" class="btn-emerald py-1.5 px-3">
                                                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                                        Sudah Diambil
                                                    </button>
                                                </form>
                                            @else
                                                <a href="{{ route('orders.show', $order) }}#serah-terima" class="btn-emerald py-1.5 px-3">
                                                    <x-icon name="wallet" class="w-3.5 h-3.5" />
                                                    Lunasi &amp; Ambil
                                                </a>
                                            @endif
                                            @if ($row['ready_whatsapp_url'])
                                                <a href="{{ $row['ready_whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-amber py-1.5 px-3">
                                                    WA Siap
                                                </a>
                                            @endif
                                        @endif
                                        <a href="{{ route('orders.show', $order) }}" class="btn-secondary py-1.5 px-3">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
    </div>

    {{-- Bottom Row: Overdue Reminders + Shift Transactions --}}
    <div class="stagger-4 grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div id="daftar-pengingat" class="lg:col-span-7">
            <x-card title="Pengingat Cucian (&gt; {{ $reminderDays }} Hari)" subtitle="Hubungi pelanggan via WhatsApp agar cucian segera diambil" icon="clock">
                @if ($overdueOrders->isEmpty())
                    <div class="rounded-2xl border border-dashed border-[#cfe0ec] bg-[#f5f9fc] py-8 text-center">
                        <p class="text-sm font-medium text-[#0e2631]">Semua cucian masih dalam batas waktu wajar.</p>
                        <p class="mt-0.5 text-xs text-[#5b7482]">Belum ada cucian siap diambil lebih dari {{ $reminderDays }} hari.</p>
                    </div>
                @else
                    <div class="divide-y divide-[#edf3f8]">
                        @foreach ($overdueOrders as $item)
                            @php
                                $o = $item['order'];
                            @endphp
                            <div class="flex flex-col gap-2.5 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('orders.show', $o) }}" class="font-mono text-xs font-bold text-[#0e2631] hover:underline">{{ $o->order_number }}</a>
                                        <x-badge variant="rose">{{ $item['waiting_days'] }} hari</x-badge>
                                    </div>
                                    <p class="mt-0.5 text-sm font-semibold text-[#0e2631]">{{ $o->customer->name }}</p>
                                    <p class="text-xs text-[#5b7482] tabular-nums">
                                        Sisa: <strong class="{{ (float) $o->remaining_amount > 0 ? 'text-rose-600' : 'text-[#0d6b53]' }}">Rp{{ number_format((float) $o->remaining_amount, 0, ',', '.') }}</strong>
                                    </p>
                                </div>
                                <a href="{{ $item['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-primary shrink-0 py-1.5 px-3.5">
                                    <x-icon name="message-circle" class="w-3.5 h-3.5" />
                                    Ingatkan via WhatsApp
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <div class="lg:col-span-5">
            <x-card title="Transaksi Shift Hari Ini" subtitle="Pembayaran terakhir yang Anda terima" icon="wallet">
                @if ($myTodayPayments->isEmpty())
                    <div class="rounded-2xl border border-dashed border-[#cfe0ec] bg-[#f5f9fc] py-8 text-center">
                        <p class="text-xs font-medium text-[#5b7482]">Belum ada pembayaran diterima hari ini.</p>
                    </div>
                @else
                    <div class="divide-y divide-[#edf3f8]">
                        @foreach ($myTodayPayments as $payment)
                            <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold text-[#0e2631]">
                                        <span class="font-mono">{{ $payment->order?->order_number ?? '-' }}</span>
                                        &middot; {{ $payment->order?->customer?->name ?? '-' }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-[#5b7482] tabular-nums">
                                        {{ $payment->paid_at->translatedFormat('H:i') }} WIB &middot; {{ $payment->payment_method->label() }}
                                    </p>
                                </div>
                                <span class="text-sm font-bold text-[#0e2631] tabular-nums">
                                    Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
