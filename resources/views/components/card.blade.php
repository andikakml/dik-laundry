@props(['title' => null, 'subtitle' => null, 'icon' => null, 'padding' => true])

<div {{ $attributes->merge(['class' => 'surface-card overflow-hidden']) }}>
    @if ($title || isset($headerActions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf3f8] px-5 py-4">
            <div class="flex items-center gap-2.5 min-w-0">
                @if ($icon)
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#edf3f8] text-[#0e2631]">
                        <x-icon :name="$icon" class="h-4 w-4" />
                    </div>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h2 class="text-sm font-bold tracking-tight text-[#0e2631]">{{ $title }}</h2>
                    @endif
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-[#5b7482]">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @isset($headerActions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $headerActions }}
                </div>
            @endisset
        </div>
    @endif
    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</div>
