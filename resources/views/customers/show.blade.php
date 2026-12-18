<x-layouts.app title="Detail Pelanggan" subtitle="Informasi pelanggan dan riwayat pesanan laundry">
    <x-slot:headerActions>
        @if (auth()->user()?->isStaff())
            <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="btn-primary">
                <x-icon name="plus" class="w-4 h-4" />
                Buat Pesanan
            </a>
        @endif
        @if (auth()->user()?->isAdmin())
            <a href="{{ route('customers.edit', $customer) }}" class="btn-secondary">
                <x-icon name="pencil" class="w-3.5 h-3.5" />
                Edit Data
            </a>
        @endif
    </x-slot:headerActions>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card title="Profil Pelanggan" icon="users" class="lg:col-span-1">
            <div class="mb-5 flex items-center gap-3.5 rounded-xl bg-slate-50/90 p-3.5 border border-slate-100">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-sm font-bold text-white shadow-sm">
                    {{ strtoupper(substr($customer->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-base font-bold text-slate-900">{{ $customer->name }}</p>
                    <p class="font-mono text-xs text-slate-500">{{ $customer->display_phone }}</p>
                </div>
            </div>

            <dl class="space-y-3.5 text-sm">
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nomor WhatsApp</dt>
                    <dd class="mt-1 flex items-center justify-between gap-2">
                        <span class="font-mono font-medium text-slate-900">{{ $customer->display_phone }}</span>
                        <a href="{{ $customer->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                            <x-icon name="message-circle" class="w-3.5 h-3.5" />
                            Buka WA
                        </a>
                    </dd>
                    <dd class="mt-0.5 text-[11px] text-slate-400">Format kanonik: {{ $customer->phone }}</dd>
                </div>
                <div class="border-t border-slate-100 pt-3">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tanggal Terdaftar</dt>
                    <dd class="mt-1 text-slate-700 tabular-nums">{{ $customer->created_at->translatedFormat('d M Y, H:i') }} WIB</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Didaftarkan Oleh</dt>
                    <dd class="mt-1 text-slate-700">{{ $customer->creator?->name ?? '-' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Riwayat Pesanan" subtitle="Seluruh pesanan laundry atas nama pelanggan ini" icon="shopping-bag" class="lg:col-span-2">
            @if ($orders->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-8 text-center">
                    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-2xs ring-1 ring-slate-200/80">
                        <x-icon name="shopping-bag" class="w-5 h-5" />
                    </div>
                    <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada riwayat pesanan</p>
                    <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="btn-primary mt-3.5">
                        <x-icon name="plus" class="w-4 h-4" />
                        Buat Pesanan Pertama
                    </a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Nota</th>
                                <th>Layanan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-1 font-mono text-xs font-semibold text-sky-700 hover:bg-sky-100">
                                            {{ $order->order_number }}
                                        </a>
                                        <p class="mt-1 text-[11px] text-slate-400 tabular-nums">{{ $order->received_at->translatedFormat('d M Y') }}</p>
                                    </td>
                                    <td>
                                        <p class="font-medium text-slate-800">{{ $order->service_name_snapshot }}</p>
                                        <p class="text-xs text-slate-500 tabular-nums">{{ $order->formatted_weight }} kg</p>
                                    </td>
                                    <td class="font-bold text-slate-900 tabular-nums">
                                        Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        <div class="flex flex-col gap-1 items-start">
                                            <x-badge :variant="$order->current_status_key->badgeVariant()">{{ $order->current_status_name }}</x-badge>
                                            <x-badge :variant="$order->payment_status->badgeVariant()">{{ $order->payment_status->label() }}</x-badge>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('orders.show', $order) }}" class="btn-secondary py-1.5 px-3">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($orders->hasPages())
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        {{ $orders->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
