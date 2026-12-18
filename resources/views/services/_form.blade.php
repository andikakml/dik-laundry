@php
    $rawSteps = old('steps');
    if (! is_array($rawSteps)) {
        $rawSteps = isset($service)
            ? $service->statusSteps->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'step_key' => $s->step_key->value,
            ])->all()
            : $defaultSteps;
    }

    $receivedStep = collect($rawSteps)->firstWhere('step_key', 'received') ?? ['id' => null, 'name' => 'Diterima', 'step_key' => 'received'];
    $processSteps = collect($rawSteps)->where('step_key', 'process')->values()->all();
    $readyStep = collect($rawSteps)->firstWhere('step_key', 'ready_for_pickup') ?? ['id' => null, 'name' => 'Siap Diambil', 'step_key' => 'ready_for_pickup'];
    $completedStep = collect($rawSteps)->firstWhere('step_key', 'completed') ?? ['id' => null, 'name' => 'Selesai / Sudah Diambil', 'step_key' => 'completed'];
@endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
    <x-card title="Detail Layanan" icon="sparkles" class="lg:col-span-2">
        <div class="space-y-4">
            <div>
                <label for="name" class="form-label">Nama Layanan</label>
                <input id="name" name="name" type="text" value="{{ old('name', $service->name ?? '') }}" required
                       placeholder="Contoh: Cuci Kering Setrika"
                       class="form-input mt-1.5">
                @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="price_per_kg" class="form-label">Harga per Kg (Rp)</label>
                    <input id="price_per_kg" name="price_per_kg" type="number" step="100" min="500"
                           value="{{ old('price_per_kg', isset($service) ? (int) $service->price_per_kg : '') }}" required
                           placeholder="7000"
                           class="form-input mt-1.5 font-semibold tabular-nums">
                    @error('price_per_kg') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="estimated_duration_hours" class="form-label">Estimasi (Jam)</label>
                    <input id="estimated_duration_hours" name="estimated_duration_hours" type="number" min="1" max="720"
                           value="{{ old('estimated_duration_hours', $service->estimated_duration_hours ?? 24) }}" required
                           class="form-input mt-1.5 font-semibold tabular-nums">
                    <p class="mt-1 text-[11px] text-slate-500">24 = 1 hari, 48 = 2 hari, 72 = 3 hari.</p>
                    @error('estimated_duration_hours') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="description" class="form-label">Deskripsi (Opsional)</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="Contoh: Sudah termasuk lipat rapi dan parfum."
                          class="form-input mt-1.5">{{ old('description', $service->description ?? '') }}</textarea>
                @error('description') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700 cursor-pointer pt-1">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1"
                       {{ old('is_active', isset($service) ? ($service->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                <span>Layanan aktif (dapat dipilih saat buat pesanan)</span>
            </label>
        </div>
    </x-card>

    <x-card title="Tahapan Pengerjaan" subtitle="Tahap awal, siap diambil, dan selesai dijaga urutannya secara otomatis" class="lg:col-span-3">
        @error('steps')
            <div class="mb-4"><x-alert type="error" :message="$message" /></div>
        @enderror
        @error('steps.*.name')
            <div class="mb-4"><x-alert type="error" :message="$message" /></div>
        @enderror

        <div id="steps-editor" class="space-y-3">
            {{-- Fixed Start Step: Received --}}
            <div class="step-row flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/90 p-3" data-fixed="true" data-step-key="received">
                <span class="step-number flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">1</span>
                <input type="hidden" data-field="id" value="{{ $receivedStep['id'] ?? '' }}">
                <input type="hidden" data-field="step_key" value="received">
                <input type="text" data-field="name" value="{{ $receivedStep['name'] }}" required class="form-input flex-1 py-2">
                <x-badge variant="slate" class="shrink-0">Tahap Awal</x-badge>
            </div>

            {{-- Dynamic Process Steps Container --}}
            <div id="process-steps-container" class="space-y-2.5">
                @foreach ($processSteps as $pStep)
                    <div class="step-row process-row flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3 shadow-2xs" data-step-key="process">
                        <span class="step-number flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-bold text-sky-700">-</span>
                        <input type="hidden" data-field="id" value="{{ $pStep['id'] ?? '' }}">
                        <input type="hidden" data-field="step_key" value="process">
                        <input type="text" data-field="name" value="{{ $pStep['name'] }}" required
                               placeholder="Nama tahap proses..."
                               class="form-input flex-1 py-2">
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" class="move-up rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer" title="Naik">&uarr;</button>
                            <button type="button" class="move-down rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer" title="Turun">&darr;</button>
                            <button type="button" class="remove-step rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer" title="Hapus">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div>
                <button type="button" id="add-process-step"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-dashed border-sky-300 bg-sky-50/60 px-3.5 py-2 text-xs font-semibold text-sky-700 hover:bg-sky-100/60 cursor-pointer">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    Tambah Tahap Proses
                </button>
            </div>

            {{-- Fixed Ready Step --}}
            <div class="step-row flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3" data-fixed="true" data-step-key="ready_for_pickup">
                <span class="step-number flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-200 text-xs font-bold text-amber-900">-</span>
                <input type="hidden" data-field="id" value="{{ $readyStep['id'] ?? '' }}">
                <input type="hidden" data-field="step_key" value="ready_for_pickup">
                <input type="text" data-field="name" value="{{ $readyStep['name'] }}" required class="form-input flex-1 py-2 border-amber-300">
                <x-badge variant="amber" class="shrink-0">Siap Diambil</x-badge>
            </div>

            {{-- Fixed Completed Step --}}
            <div class="step-row flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3" data-fixed="true" data-step-key="completed">
                <span class="step-number flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-200 text-xs font-bold text-emerald-900">-</span>
                <input type="hidden" data-field="id" value="{{ $completedStep['id'] ?? '' }}">
                <input type="hidden" data-field="step_key" value="completed">
                <input type="text" data-field="name" value="{{ $completedStep['name'] }}" required class="form-input flex-1 py-2 border-emerald-300">
                <x-badge variant="emerald" class="shrink-0">Tahap Akhir</x-badge>
            </div>
        </div>
    </x-card>
</div>

<div class="mt-6 flex items-center justify-end gap-2">
    <a href="{{ route('services.index') }}" class="btn-secondary py-2.5 px-4">Batal</a>
    <button type="submit" class="btn-primary py-2.5 px-5">{{ $submitLabel }}</button>
</div>

<script>
    (function () {
        const editor = document.getElementById('steps-editor');
        const processContainer = document.getElementById('process-steps-container');
        const addBtn = document.getElementById('add-process-step');

        function reindexSteps() {
            const rows = editor.querySelectorAll('.step-row');
            rows.forEach((row, index) => {
                const numEl = row.querySelector('.step-number');
                if (numEl) numEl.textContent = String(index + 1);

                row.querySelectorAll('[data-field]').forEach((input) => {
                    const field = input.getAttribute('data-field');
                    input.setAttribute('name', `steps[${index}][${field}]`);
                });
            });
        }

        function createProcessRow(nameValue = '') {
            const row = document.createElement('div');
            row.className = 'step-row process-row flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3 shadow-2xs';
            row.dataset.stepKey = 'process';
            row.innerHTML = `
                <span class="step-number flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-bold text-sky-700">-</span>
                <input type="hidden" data-field="id" value="">
                <input type="hidden" data-field="step_key" value="process">
                <input type="text" data-field="name" value="" required placeholder="Nama tahap proses..."
                       class="form-input flex-1 py-2">
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" class="move-up rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer" title="Naik">&uarr;</button>
                    <button type="button" class="move-down rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer" title="Turun">&darr;</button>
                    <button type="button" class="remove-step rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer" title="Hapus">&times;</button>
                </div>
            `;
            row.querySelector('[data-field="name"]').value = nameValue;
            return row;
        }

        addBtn?.addEventListener('click', () => {
            const row = createProcessRow();
            processContainer.appendChild(row);
            reindexSteps();
            row.querySelector('[data-field="name"]')?.focus();
        });

        processContainer?.addEventListener('click', (event) => {
            const target = event.target;
            const row = target.closest('.process-row');
            if (!row) return;

            if (target.classList.contains('remove-step')) {
                row.remove();
                reindexSteps();
            } else if (target.classList.contains('move-up') && row.previousElementSibling) {
                processContainer.insertBefore(row, row.previousElementSibling);
                reindexSteps();
            } else if (target.classList.contains('move-down') && row.nextElementSibling) {
                processContainer.insertBefore(row.nextElementSibling, row);
                reindexSteps();
            }
        });

        reindexSteps();
    })();
</script>
