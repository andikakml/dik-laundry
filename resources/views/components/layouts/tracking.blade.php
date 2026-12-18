@props(['title' => 'Tracking Cucian', 'businessName' => 'Dik-Laundry', 'businessAddress' => ''])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — {{ $businessName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#e6eef4] text-[#0e2631] antialiased px-4 py-6">
    <div class="mx-auto max-w-lg space-y-4">
        <header class="cleanpro-hero rounded-[22px] border border-white/90 px-5 py-5 shadow-[0_4px_20px_-8px_rgba(14,38,49,0.12)]">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-base font-bold tracking-tight text-[#0e2631]">{{ $businessName }}</span>
                    <span class="inline-flex items-end gap-0.5" aria-hidden="true">
                        <span class="h-2 w-2 rounded-full bg-white"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-[#0e2631] mb-0.5"></span>
                    </span>
                </div>
                <span class="rounded-full bg-[#111315] px-3 py-1 text-[11px] font-semibold text-white">
                    Track Order
                </span>
            </div>
            <p class="mt-2 text-xs text-[#0e2631]/75">Pantau status pengerjaan cucian Anda secara real-time.</p>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="pt-2 pb-6 text-center text-xs text-[#5b7482]">
            @if ($businessAddress)
                <p class="mb-1">{{ $businessAddress }}</p>
            @endif
            <p>&copy; {{ now()->year }} {{ $businessName }}</p>
        </footer>
    </div>
</body>
</html>
