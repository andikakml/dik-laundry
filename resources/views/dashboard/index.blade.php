@php
    $weeklyIncomeTotal = collect($dailyIncomeChart)->sum('total');
    $todayMethodTotal = max(1, collect($paymentMethodSummary)->sum('total'));
@endphp
<x-layouts.app title="Dashboard Admin" :hide-page-header="true">
    {{-- Bento Row 1: Editorial Admin Hero + Today Cashflow Dark Card (Zero Redundancy) --}}
    <div class="stagger-1 grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="cleanpro-hero relative overflow-hidden flex flex-col justify-between rounded-[24px] border border-white/95 p-6 sm:p-7 lg:col-span-8 shadow-[0_8px_28px_-14px_rgba(14,38,49,0.16)]">
            <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-white/30 blur-xl" aria-hidden="true"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-[11px] font-semibold text-[#0e2631] backdrop-blur-xs">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#0e2631]"></span>
                    Admin &middot; {{ auth()->user()->name }}
                </span>
                <span class="text-xs font-medium text-[#0e2631]/70 tabular-nums">
                    {{ now()->translatedFormat('l, d F Y') }}
                </span>
            </div>

            <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold leading-tight tracking-[-0.03em] text-[#0e2631]">
                        Dashboard <span class="text-[#5b7482]">Admin</span>
                    </h1>
                    <p class="mt-1.5 text-xs sm:text-sm text-[#0e2631]/70">
                        Pantau arus kas harian, kinerja outlet, dan kontrol seluruh operasional.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a href="{{ route('services.index') }}" class="btn-secondary">
                        <x-icon name="sparkles" class="w-3.5 h-3.5" />
                        Layanan &amp; Harga
                    </a>
                    <a href="{{ route('reports.index') }}" class="btn-primary px-5 py-2.5">
                        <x-icon name="bar-chart-3" class="w-3.5 h-3.5" />
                        Laporan Keuangan
                    </a>
                </div>
            </div>
        </div>

        {{-- Right Bento Executive Card: Today Cashflow --}}
        <div class="relative overflow-hidden flex flex-col justify-between rounded-[24px] bg-[#0e2631] p-6 text-white lg:col-span-4 shadow-[0_12px_32px_-14px_rgba(14,38,49,0.42)]">
            <div class="pointer-events-none absolute -right-10 -top-10 h-36 w-36 rounded-full bg-[#98b8d1]/15 blur-xl" aria-hidden="true"></div>
            <div class="relative flex items-center justify-between">
                <span class="text-xs font-medium text-[#98b8d1]">Uang Masuk Hari Ini</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white">
                    <x-icon name="wallet" class="w-4 h-4" />
                </span>
            </div>

            <div class="my-4">
                <p class="text-3xl font-bold tracking-tight tabular-nums">
                    Rp{{ number_format((float) $stats['today_income'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-[#98b8d1]">
                    Total transaksi valid diterima hari ini
                </p>
            </div>

            <a href="{{ route('payments.index', ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]) }}"
               class="inline-flex items-center justify-between rounded-full bg-white/10 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/20">
                <span>Lihat Transaksi Hari Ini</span>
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
                Lihat Daftar
                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
            </a>
        </div>
    @endif

    {{-- 5 Key Operational KPI Cards --}}
    <div class="stagger-2 grid grid-cols-2 gap-3.5 lg:grid-cols-5">
        <a href="{{ route('orders.index') }}" class="kpi-card group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Pesanan Hari Ini</span>
                <x-icon name="shopping-bag" class="w-4 h-4 text-[#8aa0ae] group-hover:text-[#0e2631]" />
            </div>
            <p class="mt-2.5 text-2xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['today_orders'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Masuk hari ini</p>
        </a>

        <a href="{{ route('orders.index', ['status' => 'process']) }}" class="kpi-card group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Sedang Diproses</span>
                <x-icon name="washing-machine" class="w-4 h-4 text-[#8aa0ae] group-hover:text-[#0e2631]" />
            </div>
            <p class="mt-2.5 text-2xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['in_process'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Dalam pengerjaan</p>
        </a>

        <a href="{{ route('orders.index', ['status' => 'ready_for_pickup']) }}" class="kpi-card group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Siap Diambil</span>
                <x-icon name="check-circle" class="w-4 h-4 text-amber-600" />
            </div>
            <p class="mt-2.5 text-2xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['ready_for_pickup'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Menunggu diambil</p>
        </a>

        <a href="#daftar-pengingat" class="kpi-card group {{ $stats['overdue_pickup'] > 0 ? 'bg-[#fdf5f5] border-[#f2c8cc]' : '' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">&gt; {{ $reminderDays }} Hari</span>
                <x-icon name="clock" class="w-4 h-4 {{ $stats['overdue_pickup'] > 0 ? 'text-rose-600' : 'text-[#8aa0ae]' }}" />
            </div>
            <p class="mt-2.5 text-2xl font-bold tracking-tight tabular-nums {{ $stats['overdue_pickup'] > 0 ? 'text-rose-600' : 'text-[#0e2631]' }}">
                {{ $stats['overdue_pickup'] }}
            </p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Belum diambil</p>
        </a>

        <a href="{{ route('orders.index', ['payment_status' => 'unpaid']) }}" class="kpi-card group col-span-2 lg:col-span-1">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#5b7482]">Belum Lunas</span>
                <x-icon name="receipt" class="w-4 h-4 text-[#8aa0ae] group-hover:text-[#0e2631]" />
            </div>
            <p class="mt-2.5 text-2xl font-bold tracking-tight text-[#0e2631] tabular-nums">{{ $stats['unpaid_orders'] }}</p>
            <p class="mt-1 text-[11px] text-[#7c94a3]">Piutang aktif</p>
        </a>
    </div>

    {{-- Chart + Payment Method Summary --}}
    <div class="stagger-3 grid grid-cols-1 gap-5 lg:grid-cols-12">
        <x-card title="Grafik Pemasukan Harian" subtitle="7 hari terakhir berdasarkan tanggal uang diterima" icon="trending-up" class="lg:col-span-8">
            <x-slot:headerActions>
                <div class="text-right">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#7c94a3]">Total 7 Hari</p>
                    <p class="text-sm font-bold text-[#0e2631] tabular-nums">Rp{{ number_format((float) $weeklyIncomeTotal, 0, ',', '.') }}</p>
                </div>
            </x-slot:headerActions>

            <div class="relative pt-4">
                <div class="pointer-events-none absolute inset-x-0 top-8 bottom-8 flex flex-col justify-between">
                    <div class="border-t border-dashed border-[#e1ebf2]"></div>
                    <div class="border-t border-dashed border-[#e1ebf2]"></div>
                    <div class="border-t border-dashed border-[#e1ebf2]"></div>
                </div>

                <div class="relative grid grid-cols-7 items-end gap-2 sm:gap-3" style="height: 200px;">
                    @foreach ($dailyIncomeChart as $bar)
                        @php
                            $heightPct = $bar['total'] > 0
                                ? max(10, (int) round(($bar['total'] / $maxChartIncome) * 100))
                                : 4;
                            $isToday = $loop->last;
                        @endphp
                        <div class="group relative flex h-full flex-col items-center justify-end gap-2">
                            {{-- Floating Dark Pill Tooltip on Hover --}}
                            <div class="pointer-events-none absolute -top-3 z-10 whitespace-nowrap rounded-full bg-[#111315] px-2.5 py-1 text-[10px] font-semibold text-white opacity-0 shadow-md transition-all duration-150 group-hover:-translate-y-1 group-hover:opacity-100 tabular-nums">
                                Rp{{ number_format($bar['total'], 0, ',', '.') }}
                            </div>
                            <span class="text-[10px] font-semibold tabular-nums transition-opacity duration-150 group-hover:opacity-0 {{ $bar['total'] > 0 ? ($isToday ? 'text-[#0e2631]' : 'text-[#5b7482]') : 'text-[#b5c7d3]' }}">
                                @if ($bar['total'] > 0)
                                    {{ number_format($bar['total'] / 1000, 0, ',', '.') }}rb
                                @else
                                    0
                                @endif
                            </span>
                            <div class="flex w-full max-w-[38px] flex-1 items-end">
                                <div class="animate-bar-y w-full rounded-t-xl transition-colors duration-150 {{ $bar['total'] > 0 ? ($isToday ? 'bg-[#0e2631]' : 'bg-[#98b8d1] group-hover:bg-[#0e2631]') : 'bg-[#edf3f8]' }}"
                                     style="height: {{ $heightPct }}%;"></div>
                            </div>
                            <span class="text-[11px] {{ $isToday ? 'font-bold text-[#0e2631]' : 'text-[#5b7482]' }}">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-card>

        <x-card title="Metode Pembayaran Hari Ini" subtitle="Distribusi pemasukan per metode" icon="wallet" class="lg:col-span-4">
            <div class="space-y-3.5">
                @foreach ($paymentMethodSummary as $summary)
                    @php
                        $sharePct = $stats['today_income'] > 0
                            ? min(100, (int) round(($summary['total'] / $todayMethodTotal) * 100))
                            : 0;
                    @endphp
                    <div class="rounded-2xl bg-[#f4f8fb] p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-badge :variant="$summary['method']->badgeVariant()">{{ $summary['label'] }}</x-badge>
                                <span class="text-[11px] font-medium text-[#7c94a3]">{{ $summary['count'] }}x</span>
                            </div>
                            <p class="text-sm font-bold text-[#0e2631] tabular-nums">
                                Rp{{ number_format((float) $summary['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-[#dfeaf2]">
                            <div class="animate-bar-x h-full rounded-full bg-[#0e2631]" style="width: {{ $sharePct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    {{-- Overdue Pickup Reminder List --}}
    @if ($overdueOrders->isNotEmpty())
        <div id="daftar-pengingat">
            <x-card title="Monitoring Cucian Belum Diambil (&gt; {{ $reminderDays }} Hari)" subtitle="Daftar pesanan yang perlu segera diingatkan oleh Staff" icon="clock">
                <div class="table-wrap">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Nomor Nota</th>
                                <th>Siap Diambil</th>
                                <th>Menunggu</th>
                                <th>Tagihan &amp; Sisa</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overdueOrders as $item)
                                @php
                                    $o = $item['order'];
                                @endphp
                                <tr>
                                    <td>
                                        <p class="font-semibold text-[#0e2631]">{{ $o->customer->name }}</p>
                                        <p class="font-mono text-xs text-[#5b7482]">{{ $o->customer->display_phone }}</p>
                                    </td>
                                    <td>
                                        <a href="{{ route('orders.show', $o) }}" class="font-mono text-xs font-bold text-[#0e2631] hover:underline">
                                            {{ $o->order_number }}
                                        </a>
                                    </td>
                                    <td class="text-xs text-[#5b7482] tabular-nums">
                                        {{ $o->ready_for_pickup_at?->translatedFormat('d M Y, H:i') }} WIB
                                    </td>
                                    <td>
                                        <x-badge variant="rose">{{ $item['waiting_days'] }} hari</x-badge>
                                    </td>
                                    <td class="text-xs tabular-nums">
                                        <p class="text-[#5b7482]">Total: Rp{{ number_format((float) $o->total_amount, 0, ',', '.') }}</p>
                                        <p class="font-semibold {{ (float) $o->remaining_amount > 0 ? 'text-rose-600' : 'text-[#0d6b53]' }}">
                                            Sisa: Rp{{ number_format((float) $o->remaining_amount, 0, ',', '.') }}
                                        </p>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('orders.show', $o) }}" class="btn-secondary py-1.5 px-3">
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    @endif

    {{-- Recent Orders + Recent Staff Activity --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-card title="Pesanan Terbaru" subtitle="6 pesanan terakhir yang masuk" icon="shopping-bag">
            <x-slot:headerActions>
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-[#0e2631] hover:underline">
                    Lihat Semua &rarr;
                </a>
            </x-slot:headerActions>

            @if ($recentOrders->isEmpty())
                <div class="rounded-2xl border border-dashed border-[#cfe0ec] bg-[#f5f9fc] py-8 text-center">
                    <p class="text-xs font-medium text-[#5b7482]">Belum ada pesanan tercatat.</p>
                </div>
            @else
                <div class="divide-y divide-[#edf3f8] -mx-2">
                    @foreach ($recentOrders as $order)
                        <a href="{{ route('orders.show', $order) }}"
                           class="flex items-center justify-between gap-3 rounded-xl px-2.5 py-3 transition-colors hover:bg-[#f4f8fb]">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#e7f0f7] text-xs font-bold text-[#0e2631]">
                                    {{ strtoupper(substr($order->customer->name, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <span class="font-mono text-[11px] font-semibold text-[#5b7482]">{{ $order->order_number }}</span>
                                    <p class="truncate text-sm font-semibold text-[#0e2631]">{{ $order->customer->name }}</p>
                                    <p class="truncate text-xs text-[#5b7482]">{{ $order->service_name_snapshot }} &middot; {{ $order->formatted_weight }} kg</p>
                                </div>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <x-badge :variant="$order->current_status_key->badgeVariant()">{{ $order->current_status_name }}</x-badge>
                                <span class="text-xs font-bold text-[#0e2631] tabular-nums">
                                    Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card title="Aktivitas Staff Terbaru" subtitle="Catatan audit aktivitas pengguna di sistem" icon="shield">
            @if ($recentActivities->isEmpty())
                <div class="rounded-2xl border border-dashed border-[#cfe0ec] bg-[#f5f9fc] py-8 text-center">
                    <p class="text-xs font-medium text-[#5b7482]">Belum ada aktivitas tercatat.</p>
                </div>
            @else
                <div class="divide-y divide-[#edf3f8]">
                    @foreach ($recentActivities as $activity)
                        <div class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#edf3f8] text-[10px] font-bold text-[#0e2631]">
                                    {{ strtoupper(substr($activity->user?->name ?? 'SY', 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm leading-snug text-[#0e2631]">{{ $activity->description }}</p>
                                    <p class="mt-0.5 text-xs text-[#5b7482]">
                                        {{ $activity->user?->name ?? 'Sistem' }}
                                        @if ($activity->user)
                                            &middot; {{ $activity->user->role->label() }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 text-[11px] font-medium text-[#7c94a3] tabular-nums">
                                {{ $activity->created_at->translatedFormat('d M, H:i') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
