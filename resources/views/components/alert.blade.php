@props(['type' => 'info', 'message' => null])

@php
    [$styles, $iconBg] = match ($type) {
        'success' => ['bg-emerald-50/90 border-emerald-200/90 text-emerald-900', 'bg-emerald-500/15 text-emerald-600'],
        'error' => ['bg-rose-50/90 border-rose-200/90 text-rose-900', 'bg-rose-500/15 text-rose-600'],
        'warning' => ['bg-amber-50/90 border-amber-200/90 text-amber-900', 'bg-amber-500/15 text-amber-600'],
        default => ['bg-sky-50/90 border-sky-200/90 text-sky-900', 'bg-sky-500/15 text-sky-600'],
    };
@endphp

@if ($message || !$slot->isEmpty())
    <div {{ $attributes->merge(['class' => "flex items-center gap-3 rounded-2xl border px-4 py-3 text-sm shadow-2xs {$styles}"]) }} role="alert">
        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}">
            <x-icon :name="$type === 'success' ? 'check-circle' : 'alert-circle'" class="w-4 h-4" />
        </div>
        <div class="flex-1 font-medium leading-snug">{{ $message ?? $slot }}</div>
        <button type="button" onclick="this.closest('[role=alert]').remove()"
                class="rounded-lg p-1 opacity-60 transition-opacity hover:opacity-100 cursor-pointer"
                aria-label="Tutup notifikasi">
            <x-icon name="x" class="w-4 h-4" />
        </button>
    </div>
@endif
