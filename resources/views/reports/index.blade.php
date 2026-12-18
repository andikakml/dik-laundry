<x-layouts.app title="Laporan Keuangan" subtitle="{{ $range['label'] }}">
    <x-slot:headerActions>
        <a href="{{ route('reports.export-csv', request()->query()) }}" data-turbo="false" class="btn-secondary">
            <x-icon name="download" class="w-3.5 h-3.5" />
            Export CSV Arus Kas
        </a>
    </x-slot:headerActions>

    {{-- Filter Form --}}
    <x-card>
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-end" id="report-filter-form">
            <div>
                <label for="period" class="form-label">Jenis Periode</label>
                <select id="period" name="period" class="form-select mt-1.5">
                    <option value="daily" {{ $filters['period'] === 'daily' ? 'selected' : '' }}>Harian</option>
                    <option value="weekly" {{ $filters['period'] === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                    <option value="monthly" {{ $filters['period'] === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                    <option value="custom" {{ $filters['period'] === 'custom' ? 'selected' : '' }}>Rentang Tanggal Khusus</option>
                </select>
            </div>

            <div id="filter-date-wrap" class="{{ in_array($filters['period'], ['daily', 'weekly'], true) ? '' : 'hidden' }}">
                <label for="date" class="form-label">Pilih Tanggal</label>
                <input id="date" type="date" name="date" value="{{ $filters['date'] }}" class="form-input mt-1.5">
            </div>

            <div id="filter-month-wrap" class="{{ $filters['period'] === 'monthly' ? '' : 'hidden' }}">
                <label for="month" class="form-label">Pilih Bulan</label>
                <input id="month" type="month" name="month" value="{{ $filters['month'] }}" class="form-input mt-1.5">
            </div>

            <div id="filter-custom-wrap" class="{{ $filters['period'] === 'custom' ? 'flex' : 'hidden' }} flex-wrap items-end gap-3">
                <div>
                    <label for="date_from" class="form-label">Dari Tanggal</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-input mt-1.5">
                </div>
                <div>
                    <label for="date_to" class="form-label">Sampai Tanggal</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-input mt-1.5">
                </div>
            </div>

            <button type="submit" class="btn-dark py-2.5 px-5">
                Tampilkan Laporan
            </button>
        </form>
    </x-card>

    {{-- Section 1: Laporan Arus Kas Pembayaran --}}
    <div class="space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-xs font-bold text-white shadow-xs">1</span>
            <div>
                <h2 class="text-sm font-bold tracking-tight text-slate-900">Laporan Arus Kas Pembayaran (Uang Masuk)</h2>
                <p class="text-xs text-slate-500">Dihitung berdasarkan waktu uang benar-benar diterima. Tagihan belum dibayar tidak dihitung di sini.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-md shadow-emerald-900/15">
                <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10 blur-xl"></div>
                <span class="text-xs font-semibold text-emerald-100">Total Uang Masuk</span>
                <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums">
                    Rp{{ number_format((float) $cashflow['total_income'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-emerald-100/85">{{ $cashflow['transaction_count'] }} transaksi valid</p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Tunai</span>
                    <x-badge variant="emerald" :dot="false">Cash</x-badge>
                </div>
                <p class="mt-3 text-xl font-bold text-slate-900 tabular-nums">
                    Rp{{ number_format((float) $cashflow['cash'], 0, ',', '.') }}
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">QRIS</span>
                    <x-badge variant="sky" :dot="false">QRIS</x-badge>
                </div>
                <p class="mt-3 text-xl font-bold text-slate-900 tabular-nums">
                    Rp{{ number_format((float) $cashflow['qris'], 0, ',', '.') }}
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Transfer Bank</span>
                    <x-badge variant="indigo" :dot="false">Transfer</x-badge>
                </div>
                <p class="mt-3 text-xl font-bold text-slate-900 tabular-nums">
                    Rp{{ number_format((float) $cashflow['bank_transfer'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Rekap Harian pada Periode --}}
        @if ($dailyBreakdown->isNotEmpty())
            <x-card title="Rekap Pemasukan Per Tanggal" subtitle="Rincian metode pembayaran per hari dalam periode terpilih" icon="calendar">
                <div class="table-wrap">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Tunai</th>
                                <th>QRIS</th>
                                <th>Transfer Bank</th>
                                <th>Transaksi</th>
                                <th class="text-right">Total Pemasukan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dailyBreakdown as $row)
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $row['date_label'] }}</td>
                                    <td class="text-slate-700 tabular-nums">Rp{{ number_format((float) $row['cash'], 0, ',', '.') }}</td>
                                    <td class="text-slate-700 tabular-nums">Rp{{ number_format((float) $row['qris'], 0, ',', '.') }}</td>
                                    <td class="text-slate-700 tabular-nums">Rp{{ number_format((float) $row['bank_transfer'], 0, ',', '.') }}</td>
                                    <td class="text-slate-500 tabular-nums">{{ $row['count'] }}</td>
                                    <td class="text-right font-bold text-emerald-700 tabular-nums">
                                        Rp{{ number_format((float) $row['total'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif

        {{-- Daftar Transaksi Pembayaran Periode --}}
        <x-card title="Daftar Transaksi Pembayaran Diterima" subtitle="Seluruh pembayaran valid dalam periode {{ $range['label'] }}" icon="wallet">
            @if ($payments->isEmpty())
                <p class="text-sm text-slate-500">Tidak ada transaksi pembayaran valid pada periode ini.</p>
            @else
                <div class="table-wrap">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Waktu Diterima</th>
                                <th>No. Transaksi</th>
                                <th>Nota &amp; Pelanggan</th>
                                <th>Metode</th>
                                <th>Penerima</th>
                                <th class="text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="text-xs text-slate-600 tabular-nums">
                                        {{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="font-mono text-xs font-bold text-slate-900">
                                        {{ $payment->transaction_number }}
                                    </td>
                                    <td>
                                        <a href="{{ route('orders.show', $payment->order_id) }}" class="font-mono text-xs font-semibold text-sky-700 hover:underline">
                                            {{ $payment->order?->order_number ?? '-' }}
                                        </a>
                                        <span class="ml-1 text-xs text-slate-600">&middot; {{ $payment->order?->customer?->name ?? '-' }}</span>
                                    </td>
                                    <td>
                                        <x-badge :variant="$payment->payment_method->badgeVariant()">
                                            {{ $payment->payment_method->label() }}
                                        </x-badge>
                                    </td>
                                    <td class="text-xs text-slate-600">{{ $payment->receiver?->name ?? '-' }}</td>
                                    <td class="text-right font-bold text-slate-900 tabular-nums">
                                        Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

    {{-- Section 2: Laporan Omzet / Tagihan Pesanan (Terpisah) --}}
    <div class="space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-600 text-xs font-bold text-white shadow-xs">2</span>
            <div>
                <h2 class="text-sm font-bold tracking-tight text-slate-900">Laporan Omzet / Tagihan Pesanan (Terpisah dari Arus Kas)</h2>
                <p class="text-xs text-slate-500">Menghitung nilai tagihan pesanan yang masuk pada periode ini agar tidak bercampur dengan kas pembayaran.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="surface-card p-5">
                <span class="text-xs font-semibold text-slate-500">Jumlah Pesanan Masuk</span>
                <p class="mt-2.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $orderSummary['order_count'] }}</p>
            </div>
            <div class="surface-card p-5">
                <span class="text-xs font-semibold text-slate-500">Total Berat Cucian</span>
                <p class="mt-2.5 text-2xl font-bold text-slate-900 tabular-nums">
                    {{ rtrim(rtrim(number_format((float) $orderSummary['total_weight_kg'], 2, ',', '.'), '0'), ',') }} kg
                </p>
            </div>
            <div class="surface-card p-5">
                <span class="text-xs font-semibold text-slate-500">Total Tagihan (Omzet)</span>
                <p class="mt-2.5 text-2xl font-bold text-slate-900 tabular-nums">
                    Rp{{ number_format((float) $orderSummary['total_billing'], 0, ',', '.') }}
                </p>
            </div>
            <div class="surface-card border-rose-200/70 bg-gradient-to-br from-rose-50/40 to-white p-5">
                <span class="text-xs font-semibold text-rose-700">Sisa Tagihan (Periode Ini)</span>
                <p class="mt-2.5 text-2xl font-bold text-rose-600 tabular-nums">
                    Rp{{ number_format((float) $orderSummary['period_remaining'], 0, ',', '.') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Section 3: Laporan Piutang Keseluruhan --}}
    <x-card title="3. Daftar Piutang (Seluruh Pesanan Belum Lunas)" subtitle="Total piutang aktif saat ini: Rp{{ number_format((float) $totalReceivables, 0, ',', '.') }}" icon="receipt">
        @if ($receivableOrders->isEmpty())
            <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 py-8 text-center">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <x-icon name="check-circle" class="w-5 h-5" />
                </div>
                <p class="mt-2.5 text-sm font-semibold text-slate-700">Tidak ada piutang. Seluruh pesanan sudah lunas.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Nomor Nota</th>
                            <th>Pelanggan</th>
                            <th>Status Cucian</th>
                            <th>Total Tagihan</th>
                            <th>Sudah Dibayar</th>
                            <th class="text-right">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receivableOrders as $ro)
                            <tr>
                                <td>
                                    <a href="{{ route('orders.show', $ro) }}" class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-sky-700 hover:bg-sky-100">
                                        {{ $ro->order_number }}
                                    </a>
                                    <p class="mt-1 text-[11px] text-slate-400 tabular-nums">{{ $ro->received_at->translatedFormat('d M Y') }}</p>
                                </td>
                                <td>
                                    <p class="font-semibold text-slate-900">{{ $ro->customer->name }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $ro->customer->display_phone }}</p>
                                </td>
                                <td>
                                    <x-badge :variant="$ro->current_status_key->badgeVariant()">{{ $ro->current_status_name }}</x-badge>
                                </td>
                                <td class="text-slate-700 tabular-nums">Rp{{ number_format((float) $ro->total_amount, 0, ',', '.') }}</td>
                                <td class="font-medium text-emerald-700 tabular-nums">Rp{{ number_format((float) $ro->paid_amount, 0, ',', '.') }}</td>
                                <td class="text-right font-bold text-rose-600 tabular-nums">
                                    Rp{{ number_format((float) $ro->remaining_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <script>
        (function () {
            const periodSelect = document.getElementById('period');
            const dateWrap = document.getElementById('filter-date-wrap');
            const monthWrap = document.getElementById('filter-month-wrap');
            const customWrap = document.getElementById('filter-custom-wrap');

            function syncPeriodInputs() {
                const val = periodSelect.value;
                dateWrap.classList.toggle('hidden', val !== 'daily' && val !== 'weekly');
                monthWrap.classList.toggle('hidden', val !== 'monthly');
                customWrap.classList.toggle('hidden', val !== 'custom');
                customWrap.classList.toggle('flex', val === 'custom');
            }

            periodSelect?.addEventListener('change', syncPeriodInputs);
            syncPeriodInputs();
        })();
    </script>
</x-layouts.app>
