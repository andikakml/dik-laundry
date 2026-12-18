@props(['variant' => 'slate', 'dot' => true])

@php
    [$classes, $dotColor] = match ($variant) {
        'emerald', 'success' => ['bg-[#e2f4ee] text-[#0d6b53] ring-[#0d6b53]/15', 'bg-[#0d6b53]'],
        'rose', 'danger' => ['bg-[#fae5e5] text-[#9f2332] ring-[#9f2332]/15', 'bg-[#c93446]'],
        'amber', 'warning' => ['bg-[#fbf0da] text-[#8a5200] ring-[#8a5200]/15', 'bg-[#d97706]'],
        'sky', 'info' => ['bg-[#e4eff7] text-[#0e2631] ring-[#0e2631]/12', 'bg-[#3f7ea6]'],
        'indigo', 'primary' => ['bg-[#e8ebf8] text-[#28357a] ring-[#28357a]/15', 'bg-[#4658b3]'],
        default => ['bg-[#edf2f6] text-[#455c6a] ring-[#455c6a]/15', 'bg-[#6e8694]'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {$classes}"]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dotColor }}"></span>
    @endif
    {{ $slot }}
</span>
