<x-layouts.app
    :title="$isAdmin ? 'Pembayaran' : 'Setoran Saya'"
    :subtitle="$isAdmin ? 'Riwayat seluruh transaksi pembayaran yang diterima toko' : 'Riwayat transaksi pembayaran yang Anda terima'">
    <x-card>
        <form method="GET" action="{{ route('payments.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="relative lg:col-span-2">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 w-4 h-4 text-slate-400" />
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari no. transaksi, nota, atau pelanggan..."
                       class="form-input pl-10">
            </div>

            <select name="method" class="form-select">
                <option value="">Semua Metode</option>
                @foreach ($methods as $m)
                    <option value="{{ $m->value }}" {{ $method === $m->value ? 'selected' : '' }}>{{ $m->label() }}</option>
                @endforeach
            </select>

            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" {{ $status === $s->value ? 'selected' : '' }}>{{ $s->label() }}</option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-input">

            <div class="flex items-center gap-2">
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-input min-w-0 flex-1">
                <button type="submit" class="btn-dark shrink-0 py-2.5 px-4">Filter</button>
            </div>
        </form>

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200/80 bg-gradient-to-r from-emerald-50/80 via-emerald-50/40 to-white px-5 py-3.5">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600">
                    <x-icon name="wallet" class="w-4.5 h-4.5" />
                </div>
                <span class="text-sm font-semibold text-emerald-950">
                    {{ $isAdmin ? 'Total uang masuk valid (sesuai filter)' : 'Total setoran Anda (sesuai filter)' }}
                </span>
            </div>
            <span class="text-xl font-bold text-emerald-700 tabular-nums">
                Rp{{ number_format((float) $validSummaryTotal, 0, ',', '.') }}
            </span>
        </div>

        <div class="table-wrap">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Nota &amp; Pelanggan</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Penerima</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>
                                <p class="font-mono text-xs font-bold text-slate-900">{{ $payment->transaction_number }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">{{ $payment->paid_at->translatedFormat('d M Y, H:i') }} WIB</p>
                            </td>
                            <td>
                                <a href="{{ route('orders.show', $payment->order_id) }}" class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-sky-700 hover:bg-sky-100">
                                    {{ $payment->order?->order_number ?? '-' }}
                                </a>
                                <p class="mt-1 text-xs font-medium text-slate-700">{{ $payment->order?->customer?->name ?? '-' }}</p>
                            </td>
                            <td>
                                <x-badge :variant="$payment->payment_method->badgeVariant()">
                                    {{ $payment->payment_method->label() }}
                                </x-badge>
                            </td>
                            <td class="font-bold tabular-nums {{ $payment->isValid() ? 'text-slate-900' : 'text-slate-400 line-through' }}">
                                Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}
                            </td>
                            <td class="text-xs text-slate-600">
                                {{ $payment->receiver?->name ?? '-' }}
                            </td>
                            <td>
                                <x-badge :variant="$payment->status->badgeVariant()">
                                    {{ $payment->status->label() }}
                                </x-badge>
                                @if (! $payment->isValid())
                                    <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $payment->void_reason }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-14 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <x-icon name="wallet" class="w-6 h-6" />
                                </div>
                                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada transaksi pembayaran tercatat.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="mt-5 border-t border-slate-100 pt-4">
                {{ $payments->links() }}
            </div>
        @endif
    </x-card>
</x-layouts.app>
