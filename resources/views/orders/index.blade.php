@php
    $isStaff = auth()->user()?->isStaff() ?? false;
@endphp
<x-layouts.app title="Pesanan" subtitle="{{ $isStaff ? 'Kelola pesanan laundry harian dan perbarui status cucian' : 'Monitoring seluruh pesanan laundry outlet' }}">
    @if ($isStaff)
        <x-slot:headerActions>
            <a href="{{ route('orders.create') }}" class="btn-primary">
                <x-icon name="plus" class="w-4 h-4" />
                Buat Pesanan
            </a>
        </x-slot:headerActions>
    @endif

    <x-card>
        {{-- Quick Status Tabs --}}
        <div class="mb-5 flex flex-wrap items-center gap-1.5 border-b border-[#edf3f8] pb-4">
            <a href="{{ route('orders.index', array_filter(['search' => $search, 'payment_status' => $paymentStatus])) }}"
               class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $statusKey === '' ? 'bg-[#111315] text-white' : 'bg-[#edf3f8] text-[#5b7482] hover:bg-[#dfe9f2] hover:text-[#0e2631]' }}">
                <span>Semua</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $statusKey === '' ? 'bg-white/20 text-white' : 'bg-white text-[#0e2631]' }}">{{ $totalOrdersCount }}</span>
            </a>
            @foreach ($statusKeys as $sk)
                @php
                    $cnt = (int) ($statusCounts[$sk->value] ?? 0);
                    $isActiveTab = $statusKey === $sk->value;
                @endphp
                <a href="{{ route('orders.index', array_filter(['search' => $search, 'status' => $sk->value, 'payment_status' => $paymentStatus])) }}"
                   class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $isActiveTab ? 'bg-[#0e2631] text-white' : 'bg-[#edf3f8] text-[#5b7482] hover:bg-[#dfe9f2] hover:text-[#0e2631]' }}">
                    <span>{{ $sk->label() }}</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-white text-[#0e2631]' }}">{{ $cnt }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('orders.index') }}" class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 w-4 h-4 text-slate-400" />
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nomor nota, nama pelanggan, atau nomor WA..."
                       class="form-input pl-10">
            </div>

            <select name="status" class="form-select lg:w-48">
                <option value="">Semua Status Cucian</option>
                @foreach ($statusKeys as $sk)
                    <option value="{{ $sk->value }}" {{ $statusKey === $sk->value ? 'selected' : '' }}>{{ $sk->label() }}</option>
                @endforeach
            </select>

            <select name="payment_status" class="form-select lg:w-48">
                <option value="">Semua Status Bayar</option>
                @foreach ($paymentStatuses as $ps)
                    @if ($ps === \App\Enums\PaymentStatus::Partial)
                        @continue
                    @endif
                    <option value="{{ $ps->value }}" {{ $paymentStatus === $ps->value ? 'selected' : '' }}>{{ $ps->label() }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-dark py-2.5 px-4">Filter</button>
                @if ($search !== '' || $statusKey !== '' || $paymentStatus !== '')
                    <a href="{{ route('orders.index') }}" class="btn-secondary py-2.5">Reset</a>
                @endif
            </div>
        </form>

        <div class="table-wrap">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Nomor Nota</th>
                        <th>Pelanggan</th>
                        <th>Layanan &amp; Berat</th>
                        <th>Total</th>
                        <th>Status Cucian</th>
                        <th>Pembayaran</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('orders.show', $order) }}"
                                   class="inline-flex items-center rounded-full bg-[#edf3f8] px-3 py-1 font-mono text-xs font-bold text-[#0e2631] hover:bg-[#dfe9f2]">
                                    {{ $order->order_number }}
                                </a>
                                <p class="mt-1 text-[11px] text-slate-400 tabular-nums">
                                    {{ $order->received_at->translatedFormat('d M Y, H:i') }}
                                </p>
                            </td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-[11px] font-bold text-slate-600">
                                        {{ strtoupper(substr($order->customer->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ $order->customer->name }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">{{ $order->customer->display_phone }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="font-medium text-slate-800">{{ $order->service_name_snapshot }}</p>
                                <p class="text-xs text-slate-500 tabular-nums">{{ $order->formatted_weight }} kg &times; Rp{{ number_format((float) $order->price_per_kg_snapshot, 0, ',', '.') }}</p>
                            </td>
                            <td class="font-bold text-slate-900 tabular-nums">
                                Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}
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
                            </td>
                            <td class="text-right">
                                @php
                                    $nextStep = $nextStepsMap[$order->id] ?? null;
                                @endphp
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    @if ($isStaff)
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
                                                        class="{{ $nextStep->step_key === \App\Enums\StatusStepKey::ReadyForPickup ? 'btn-amber' : 'btn-primary' }} py-1.5 px-2.5"
                                                        title="Majukan status ke {{ $nextStep->name }}">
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
                                                    <button type="submit" class="btn-emerald py-1.5 px-2.5">
                                                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                                                        Sudah Diambil
                                                    </button>
                                                </form>
                                            @else
                                                <a href="{{ route('orders.show', $order) }}#serah-terima"
                                                   class="btn-emerald py-1.5 px-2.5">
                                                    <x-icon name="wallet" class="w-3.5 h-3.5" />
                                                    Lunasi &amp; Ambil
                                                </a>
                                            @endif
                                            <a href="{{ app(\App\Services\WhatsAppService::class)->buildReadyForPickupUrl($order) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="btn-amber py-1.5 px-2.5">
                                                <x-icon name="message-circle" class="w-3.5 h-3.5" />
                                                WA Siap
                                            </a>
                                        @elseif ($order->current_status_key === \App\Enums\StatusStepKey::Completed)
                                            <a href="{{ app(\App\Services\WhatsAppService::class)->buildCompletedUrl($order) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="btn-emerald py-1.5 px-2.5">
                                                <x-icon name="message-circle" class="w-3.5 h-3.5" />
                                                WA Terima Kasih
                                            </a>
                                        @endif
                                    @endif
                                    <a href="{{ route('orders.show', $order) }}" class="btn-secondary py-1.5 px-3">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <x-icon name="shopping-bag" class="w-6 h-6" />
                                </div>
                                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada pesanan ditemukan</p>
                                <p class="mt-1 text-xs text-slate-500">Klik <strong>Buat Pesanan</strong> untuk mencatat pesanan baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="mt-5 border-t border-slate-100 pt-4">
                {{ $orders->links() }}
            </div>
        @endif
    </x-card>
</x-layouts.app>
