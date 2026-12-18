@php
    $initialMode = old('customer_mode', 'existing');
    $oldItems = old('items', []);
@endphp
<x-layouts.app title="Buat Pesanan Baru" subtitle="Catat pesanan laundry, berat cucian, dan rincian pakaian">
    <x-slot:headerActions>
        <a href="{{ route('orders.index') }}" class="btn-secondary">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            Kembali
        </a>
    </x-slot:headerActions>

    <form method="POST" action="{{ route('orders.store') }}" id="create-order-form">
        @csrf

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                {{-- 1. Pelanggan --}}
                <x-card title="1. Pelanggan" subtitle="Cari pelanggan terdaftar atau daftarkan pelanggan baru langsung di sini" icon="users">
                    <input type="hidden" name="customer_mode" id="customer_mode" value="{{ $initialMode }}">

                    <div class="mb-4 inline-flex rounded-xl border border-slate-200/90 bg-slate-100/80 p-1">
                        <button type="button" id="tab-existing"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all cursor-pointer">
                            Pelanggan Terdaftar
                        </button>
                        <button type="button" id="tab-new"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-all cursor-pointer">
                            + Pelanggan Baru
                        </button>
                    </div>

                    {{-- Existing customer panel --}}
                    <div id="panel-existing" class="space-y-3">
                        <input type="hidden" name="customer_id" id="customer_id"
                               value="{{ old('customer_id', $selectedCustomer?->id) }}">

                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 w-4 h-4 text-slate-400" />
                            <input type="text" id="customer-search-input"
                                   placeholder="Ketik nama atau nomor WhatsApp pelanggan..."
                                   autocomplete="off"
                                   class="form-input pl-10">
                            <div id="customer-search-results"
                                 class="absolute z-20 mt-1.5 hidden max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"></div>
                        </div>

                        <div id="selected-customer-box"
                             class="{{ old('customer_id', $selectedCustomer?->id) ? '' : 'hidden' }} flex items-center justify-between rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-3 text-sm">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-600 text-xs font-bold text-white">
                                    <x-icon name="check" class="w-4 h-4" />
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-900" id="selected-customer-name">
                                        {{ $selectedCustomer?->name ?? 'Pelanggan terpilih' }}
                                    </p>
                                    <p class="font-mono text-xs text-slate-600" id="selected-customer-phone">
                                        {{ $selectedCustomer?->display_phone ?? '' }}
                                    </p>
                                </div>
                            </div>
                            <button type="button" id="clear-selected-customer"
                                    class="rounded-lg px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-white hover:text-rose-600 cursor-pointer">
                                Ganti
                            </button>
                        </div>

                        @if ($recentCustomers->isNotEmpty())
                            <div>
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pelanggan Terakhir</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($recentCustomers as $rc)
                                        <button type="button"
                                                class="quick-customer rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-sky-300 hover:bg-sky-50 hover:text-sky-800 cursor-pointer"
                                                data-id="{{ $rc->id }}"
                                                data-name="{{ $rc->name }}"
                                                data-phone="{{ $rc->display_phone }}">
                                            {{ $rc->name }} <span class="text-slate-400">({{ $rc->display_phone }})</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @error('customer_id') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- New customer panel --}}
                    <div id="panel-new" class="hidden grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new_customer_name" class="form-label">Nama Pelanggan Baru</label>
                            <input id="new_customer_name" name="new_customer_name" type="text"
                                   value="{{ old('new_customer_name') }}"
                                   placeholder="Contoh: Pak Budi"
                                   class="form-input mt-1.5">
                            @error('new_customer_name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="new_customer_phone" class="form-label">Nomor WhatsApp</label>
                            <input id="new_customer_phone" name="new_customer_phone" type="text"
                                   value="{{ old('new_customer_phone') }}"
                                   placeholder="081234567890"
                                   class="form-input mt-1.5">
                            <p class="mt-1 text-[11px] text-slate-500">Jika nomor sudah terdaftar, data pelanggan lama otomatis digunakan.</p>
                            @error('new_customer_phone') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </x-card>

                {{-- 2. Layanan & Berat --}}
                <x-card title="2. Layanan & Berat Cucian" subtitle="Pilih satu layanan aktif dan masukkan berat cucian dalam kilogram" icon="sparkles">
                    @if ($services->isEmpty())
                        <x-alert type="warning" message="Belum ada layanan aktif. Hubungi Admin untuk mengaktifkan layanan." />
                    @else
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @foreach ($services as $service)
                                <label class="service-card relative flex cursor-pointer flex-col rounded-2xl border border-slate-200/90 bg-white p-4 transition-all duration-150 hover:border-sky-300 hover:bg-sky-50/20 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50/50 has-[:checked]:ring-2 has-[:checked]:ring-sky-500/25">
                                    <input type="radio"
                                           name="service_id"
                                           value="{{ $service->id }}"
                                           data-name="{{ $service->name }}"
                                           data-price="{{ (float) $service->price_per_kg }}"
                                           data-hours="{{ $service->estimated_duration_hours }}"
                                           class="sr-only service-radio"
                                           {{ old('service_id') == $service->id ? 'checked' : '' }}>
                                    <span class="text-sm font-bold text-slate-900">{{ $service->name }}</span>
                                    <span class="mt-2 text-lg font-bold text-sky-700 tabular-nums">
                                        Rp{{ number_format((float) $service->price_per_kg, 0, ',', '.') }}<span class="text-xs font-medium text-slate-400">/kg</span>
                                    </span>
                                    <span class="mt-1.5 inline-flex items-center gap-1 text-xs text-slate-500">
                                        <x-icon name="clock" class="w-3.5 h-3.5 text-slate-400" />
                                        Estimasi {{ $service->formatted_estimated_duration }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('service_id') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror

                    <div class="mt-5 max-w-xs">
                        <label for="weight_kg" class="form-label">Berat Cucian (Kg)</label>
                        <div class="relative mt-1.5">
                            <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="0.1" max="1000"
                                   value="{{ old('weight_kg') }}" required
                                   placeholder="Contoh: 2.5"
                                   class="form-input pr-12 font-semibold tabular-nums">
                            <span class="pointer-events-none absolute right-3.5 top-2.5 text-sm font-semibold text-slate-400">kg</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">Mendukung berat pecahan seperti 1.5 kg atau 2.5 kg.</p>
                        @error('weight_kg') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </x-card>

                {{-- 3. Rincian Isi Cucian (Opsional) --}}
                <x-card title="3. Rincian Isi Cucian (Opsional)" subtitle="Tidak wajib diisi dan tidak memengaruhi harga" icon="package">
                    <div class="mb-3.5 flex flex-wrap gap-1.5">
                        @foreach (['Kemeja', 'Kaos', 'Celana', 'Jaket', 'Sprei', 'Handuk'] as $preset)
                            <button type="button"
                                    class="add-preset-item rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700 cursor-pointer"
                                    data-item="{{ $preset }}">
                                + {{ $preset }}
                            </button>
                        @endforeach
                        <button type="button" id="add-custom-item"
                                class="rounded-full border border-dashed border-sky-300 bg-sky-50/50 px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100/60 cursor-pointer">
                            + Kategori Lain
                        </button>
                    </div>

                    <div id="order-items-container" class="space-y-2.5">
                        @foreach ($oldItems as $idx => $item)
                            <div class="order-item-row flex items-center gap-2">
                                <input type="text" data-field="item_name" name="items[{{ $idx }}][item_name]"
                                       value="{{ $item['item_name'] ?? '' }}" placeholder="Jenis pakaian"
                                       class="form-input flex-1 py-2">
                                <input type="number" data-field="quantity" name="items[{{ $idx }}][quantity]"
                                       value="{{ $item['quantity'] ?? 1 }}" min="1" max="999"
                                       class="form-input w-24 py-2 text-center tabular-nums">
                                <span class="text-xs font-medium text-slate-500">buah</span>
                                <button type="button" class="remove-item rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    @error('items.*.item_name') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    @error('items.*.quantity') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </x-card>

                {{-- 4. Catatan Tambahan --}}
                <x-card title="4. Catatan Tambahan (Opsional)">
                    <textarea id="notes" name="notes" rows="3"
                              placeholder="Contoh: Noda membandel di kerah kemeja putih, baju merah mudah luntur..."
                              class="form-input">{{ old('notes') }}</textarea>
                    @error('notes') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </x-card>

                {{-- 5. Pembayaran --}}
                @php
                    $selectedPaymentOption = old('payment_option', 'later');
                @endphp
                <x-card title="5. Pembayaran" subtitle="Pilih bayar lunas sekarang atau bayar saat pengambilan" icon="wallet">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer flex-col rounded-2xl border border-[#d6e2ec] bg-white p-4 transition-all hover:border-[#98b8d1] has-[:checked]:border-[#0e2631] has-[:checked]:bg-[#f2f7fa] has-[:checked]:ring-2 has-[:checked]:ring-[#98b8d1]/35">
                            <input type="radio" name="payment_option" value="later" class="sr-only payment-option-radio"
                                   {{ $selectedPaymentOption === 'later' ? 'checked' : '' }}>
                            <span class="text-sm font-bold text-[#0e2631]">Bayar Nanti</span>
                            <span class="mt-0.5 text-xs text-[#5b7482]">Bayar lunas saat pengambilan</span>
                        </label>
                        <label class="flex cursor-pointer flex-col rounded-2xl border border-[#d6e2ec] bg-white p-4 transition-all hover:border-[#98b8d1] has-[:checked]:border-[#0e2631] has-[:checked]:bg-[#f2f7fa] has-[:checked]:ring-2 has-[:checked]:ring-[#98b8d1]/35">
                            <input type="radio" name="payment_option" value="full" class="sr-only payment-option-radio"
                                   {{ $selectedPaymentOption === 'full' ? 'checked' : '' }}>
                            <span class="text-sm font-bold text-[#0e2631]">Bayar Lunas</span>
                            <span class="mt-0.5 text-xs text-[#5b7482]">Lunas penuh sekarang</span>
                        </label>
                    </div>

                    <div id="initial-payment-fields" class="mt-4 hidden grid-cols-1 gap-4 sm:grid-cols-2 rounded-2xl border border-[#dce6ee] bg-[#f5f9fc] p-4">
                        <div>
                            <label for="initial_payment_method" class="form-label">Metode Pembayaran</label>
                            <select id="initial_payment_method" name="initial_payment_method" class="form-select mt-1.5">
                                @foreach ($paymentMethods as $pm)
                                    <option value="{{ $pm->value }}" {{ old('initial_payment_method', 'cash') === $pm->value ? 'selected' : '' }}>
                                        {{ $pm->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('initial_payment_method') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="initial_payment_notes" class="form-label">Catatan Pembayaran (Opsional)</label>
                            <input id="initial_payment_notes" name="initial_payment_notes" type="text"
                                   value="{{ old('initial_payment_notes') }}"
                                   placeholder="Contoh: Transfer BCA a.n. Rina / uang pas"
                                   class="form-input mt-1.5">
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- Right Sticky Receipt Summary Panel --}}
            <div class="lg:col-span-1">
                <div class="sticky top-22 space-y-4">
                    <div class="surface-card overflow-hidden">
                        <div class="relative overflow-hidden bg-[#0e2631] px-5 py-4 text-white">
                            <div class="pointer-events-none absolute -right-6 -top-6 h-20 w-20 rounded-full bg-[#98b8d1]/20 blur-lg" aria-hidden="true"></div>
                            <div class="relative flex items-center gap-2.5">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white">
                                    <x-icon name="receipt" class="w-4 h-4" />
                                </div>
                                <div>
                                    <h2 class="text-sm font-bold tracking-tight">Ringkasan Pesanan</h2>
                                    <p class="text-[11px] text-[#98b8d1]">Kalkulasi otomatis real-time</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-5">
                            <dl class="space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Layanan</dt>
                                    <dd class="font-semibold text-slate-900 text-right" id="summary-service">-</dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Harga / Kg</dt>
                                    <dd class="font-medium text-slate-900 tabular-nums" id="summary-price">Rp0</dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Berat</dt>
                                    <dd class="font-medium text-slate-900 tabular-nums" id="summary-weight">0 kg</dd>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-slate-500">Estimasi</dt>
                                    <dd class="font-medium text-slate-900" id="summary-duration">-</dd>
                                </div>
                                <div class="flex items-center justify-between border-t border-dashed border-[#dce6ee] pt-3.5">
                                    <dt class="font-bold text-[#0e2631]">Total Tagihan</dt>
                                    <dd class="text-xl font-bold text-[#0e2631] tabular-nums" id="summary-total">Rp0</dd>
                                </div>
                                <div class="rounded-2xl bg-[#f4f8fb] p-3 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <dt class="text-[#5b7482]">Dibayar Sekarang</dt>
                                        <dd class="font-bold text-[#0d6b53] tabular-nums" id="summary-paid-now">Rp0</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-[#5b7482]">Sisa Pembayaran</dt>
                                        <dd class="font-bold text-[#0e2631] tabular-nums" id="summary-remaining">Rp0</dd>
                                    </div>
                                </div>
                            </dl>

                            <button type="submit" class="btn-primary mt-5 w-full py-2.5 text-sm">
                                Simpan Pesanan
                                <x-icon name="arrow-right" class="w-4 h-4" />
                            </button>
                            <a href="{{ route('orders.index') }}" class="btn-secondary mt-2 w-full py-2">
                                Batal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        (function () {
            // 1. Customer mode switcher
            const modeInput = document.getElementById('customer_mode');
            const tabExisting = document.getElementById('tab-existing');
            const tabNew = document.getElementById('tab-new');
            const panelExisting = document.getElementById('panel-existing');
            const panelNew = document.getElementById('panel-new');

            function setCustomerMode(mode) {
                modeInput.value = mode;
                const isExisting = mode === 'existing';

                panelExisting.classList.toggle('hidden', !isExisting);
                panelNew.classList.toggle('hidden', isExisting);
                panelNew.classList.toggle('grid', !isExisting);

                tabExisting.className = isExisting
                    ? 'rounded-lg bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-900 shadow-xs cursor-pointer transition-all'
                    : 'rounded-lg px-3.5 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer transition-all';
                tabNew.className = !isExisting
                    ? 'rounded-lg bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-900 shadow-xs cursor-pointer transition-all'
                    : 'rounded-lg px-3.5 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer transition-all';
            }

            tabExisting?.addEventListener('click', () => setCustomerMode('existing'));
            tabNew?.addEventListener('click', () => setCustomerMode('new'));
            setCustomerMode(modeInput.value || 'existing');

            // 2. Live customer search & quick pick
            const searchInput = document.getElementById('customer-search-input');
            const resultsBox = document.getElementById('customer-search-results');
            const customerIdInput = document.getElementById('customer_id');
            const selectedBox = document.getElementById('selected-customer-box');
            const selectedName = document.getElementById('selected-customer-name');
            const selectedPhone = document.getElementById('selected-customer-phone');
            const clearBtn = document.getElementById('clear-selected-customer');
            let searchTimer = null;

            function selectCustomer(id, name, phone) {
                customerIdInput.value = id;
                selectedName.textContent = name;
                selectedPhone.textContent = phone;
                selectedBox.classList.remove('hidden');
                resultsBox.classList.add('hidden');
                searchInput.value = '';
            }

            clearBtn?.addEventListener('click', () => {
                customerIdInput.value = '';
                selectedBox.classList.add('hidden');
                searchInput.focus();
            });

            document.querySelectorAll('.quick-customer').forEach((btn) => {
                btn.addEventListener('click', () => {
                    selectCustomer(btn.dataset.id, btn.dataset.name, btn.dataset.phone);
                });
            });

            searchInput?.addEventListener('input', () => {
                clearTimeout(searchTimer);
                const q = searchInput.value.trim();
                if (q.length < 2) {
                    resultsBox.classList.add('hidden');
                    return;
                }

                searchTimer = setTimeout(async () => {
                    try {
                        const res = await fetch(`{{ route('customers.search') }}?q=${encodeURIComponent(q)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const json = await res.json();
                        const items = json.data || [];

                        if (items.length === 0) {
                            resultsBox.innerHTML = `
                                <div class="p-3.5 text-xs text-slate-500">
                                    Pelanggan tidak ditemukan.
                                    <button type="button" id="switch-to-new-from-search" class="ml-1 font-semibold text-sky-700 hover:underline cursor-pointer">
                                        Daftarkan pelanggan baru
                                    </button>
                                </div>`;
                            resultsBox.classList.remove('hidden');
                            document.getElementById('switch-to-new-from-search')?.addEventListener('click', () => {
                                setCustomerMode('new');
                                resultsBox.classList.add('hidden');
                                const isNumeric = /^[0-9+\-\s]+$/.test(q);
                                if (isNumeric) {
                                    document.getElementById('new_customer_phone').value = q;
                                    document.getElementById('new_customer_name').focus();
                                } else {
                                    document.getElementById('new_customer_name').value = q;
                                    document.getElementById('new_customer_phone').focus();
                                }
                            });
                            return;
                        }

                        resultsBox.innerHTML = items.map((c) => `
                            <button type="button"
                                    class="customer-result flex w-full items-center justify-between px-4 py-2.5 text-left text-sm hover:bg-sky-50/60 cursor-pointer"
                                    data-id="${c.id}" data-name="${c.name.replace(/"/g, '&quot;')}" data-phone="${c.display_phone}">
                                <span class="font-semibold text-slate-900">${c.name}</span>
                                <span class="font-mono text-xs text-slate-500">${c.display_phone}</span>
                            </button>
                        `).join('');

                        resultsBox.querySelectorAll('.customer-result').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                selectCustomer(btn.dataset.id, btn.dataset.name, btn.dataset.phone);
                            });
                        });
                        resultsBox.classList.remove('hidden');
                    } catch (_) {
                        resultsBox.classList.add('hidden');
                    }
                }, 220);
            });

            document.addEventListener('click', (e) => {
                if (!resultsBox.contains(e.target) && e.target !== searchInput) {
                    resultsBox.classList.add('hidden');
                }
            });

            // 3. Auto price & payment calculator
            const weightInput = document.getElementById('weight_kg');
            const summaryService = document.getElementById('summary-service');
            const summaryPrice = document.getElementById('summary-price');
            const summaryWeight = document.getElementById('summary-weight');
            const summaryDuration = document.getElementById('summary-duration');
            const summaryTotal = document.getElementById('summary-total');
            const summaryPaidNow = document.getElementById('summary-paid-now');
            const summaryRemaining = document.getElementById('summary-remaining');
            const paymentFields = document.getElementById('initial-payment-fields');

            function formatRupiah(amount) {
                return 'Rp' + Math.round(amount).toLocaleString('id-ID');
            }

            function syncPaymentUi() {
                const option = document.querySelector('.payment-option-radio:checked')?.value || 'later';
                const showFields = option === 'full';
                paymentFields.classList.toggle('hidden', !showFields);
                paymentFields.classList.toggle('grid', showFields);
            }

            function recalculate() {
                const checked = document.querySelector('.service-radio:checked');
                const weight = parseFloat(weightInput.value) || 0;
                const option = document.querySelector('.payment-option-radio:checked')?.value || 'later';

                let total = 0;
                if (!checked) {
                    summaryService.textContent = '-';
                    summaryPrice.textContent = 'Rp0';
                    summaryDuration.textContent = '-';
                    summaryWeight.textContent = weight > 0 ? `${weight} kg` : '0 kg';
                    summaryTotal.textContent = 'Rp0';
                } else {
                    const price = parseFloat(checked.dataset.price) || 0;
                    const hours = parseInt(checked.dataset.hours, 10) || 0;
                    total = weight * price;

                    summaryService.textContent = checked.dataset.name;
                    summaryPrice.textContent = formatRupiah(price);
                    summaryWeight.textContent = weight > 0 ? `${weight} kg` : '0 kg';
                    summaryDuration.textContent = hours >= 24 && hours % 24 === 0 ? `${hours / 24} hari (${hours} jam)` : `${hours} jam`;
                    summaryTotal.textContent = formatRupiah(total);
                }

                const paidNow = option === 'full' ? total : 0;
                const remaining = Math.max(0, total - paidNow);
                summaryPaidNow.textContent = formatRupiah(paidNow);
                summaryRemaining.textContent = formatRupiah(remaining);
            }

            document.querySelectorAll('.service-radio').forEach((radio) => {
                radio.addEventListener('change', recalculate);
            });
            document.querySelectorAll('.payment-option-radio').forEach((radio) => {
                radio.addEventListener('change', () => {
                    syncPaymentUi();
                    recalculate();
                });
            });
            weightInput?.addEventListener('input', recalculate);
            syncPaymentUi();
            recalculate();

            // 4. Optional clothing items builder
            const itemsContainer = document.getElementById('order-items-container');
            const addCustomBtn = document.getElementById('add-custom-item');

            function reindexItems() {
                itemsContainer.querySelectorAll('.order-item-row').forEach((row, idx) => {
                    row.querySelector('[data-field="item_name"]').name = `items[${idx}][item_name]`;
                    row.querySelector('[data-field="quantity"]').name = `items[${idx}][quantity]`;
                });
            }

            function addItemRow(name = '', qty = 1) {
                if (name !== '') {
                    const existing = Array.from(itemsContainer.querySelectorAll('.order-item-row')).find((row) => {
                        return row.querySelector('[data-field="item_name"]').value.trim().toLowerCase() === name.toLowerCase();
                    });
                    if (existing) {
                        const qtyInput = existing.querySelector('[data-field="quantity"]');
                        qtyInput.value = (parseInt(qtyInput.value, 10) || 0) + 1;
                        return;
                    }
                }

                const row = document.createElement('div');
                row.className = 'order-item-row flex items-center gap-2';
                row.innerHTML = `
                    <input type="text" data-field="item_name" placeholder="Jenis pakaian (misal: Kemeja)"
                           class="form-input flex-1 py-2">
                    <input type="number" data-field="quantity" value="${qty}" min="1" max="999"
                           class="form-input w-24 py-2 text-center tabular-nums">
                    <span class="text-xs font-medium text-slate-500">buah</span>
                    <button type="button" class="remove-item rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">&times;</button>
                `;
                row.querySelector('[data-field="item_name"]').value = name;
                itemsContainer.appendChild(row);
                reindexItems();
                if (name === '') {
                    row.querySelector('[data-field="item_name"]').focus();
                }
            }

            document.querySelectorAll('.add-preset-item').forEach((btn) => {
                btn.addEventListener('click', () => addItemRow(btn.dataset.item, 1));
            });
            addCustomBtn?.addEventListener('click', () => addItemRow('', 1));

            itemsContainer?.addEventListener('click', (e) => {
                if (e.target.classList.contains('remove-item')) {
                    e.target.closest('.order-item-row')?.remove();
                    reindexItems();
                }
            });
        })();
    </script>
</x-layouts.app>
