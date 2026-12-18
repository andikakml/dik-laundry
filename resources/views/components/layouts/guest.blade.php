@php
    $businessName = \App\Models\Setting::getValue('business_name', config('app.name', 'Dik-Laundry'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ $businessName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#d8e5ee] text-[#0e2631] antialiased flex items-center justify-center p-3 sm:p-6">
    <div class="animate-page-in w-full max-w-5xl rounded-[28px] border border-white/90 bg-white/80 p-2.5 shadow-[0_24px_60px_-24px_rgba(14,38,49,0.22)] backdrop-blur-sm">
        <div class="grid grid-cols-1 gap-2.5 lg:grid-cols-12">
            {{-- Left CleanPro Airy Mist-Blue Editorial Panel --}}
            <div class="cleanpro-hero relative hidden lg:col-span-6 lg:flex flex-col justify-between overflow-hidden rounded-[22px] p-9">
                {{-- Top Brand --}}
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-bold tracking-tight text-[#0e2631]">{{ $businessName }}</span>
                        <span class="inline-flex items-end gap-0.5" aria-hidden="true">
                            <span class="bubble-float-1 h-2.5 w-2.5 rounded-full bg-white/90"></span>
                            <span class="bubble-float-2 h-1.5 w-1.5 rounded-full bg-[#0e2631] mb-1"></span>
                            <span class="bubble-float-3 h-1 w-1 rounded-full bg-white/80 mb-2"></span>
                        </span>
                    </div>
                    <span class="rounded-full bg-white/75 px-3 py-1 text-[11px] font-semibold text-[#0e2631] backdrop-blur-xs">
                        Laundry POS
                    </span>
                </div>

                {{-- Center Soft Floating Process Cards --}}
                <div class="my-10 space-y-3">
                    <p class="max-w-xs text-sm font-medium leading-relaxed text-[#0e2631]/75">
                        Cara mudah menjaga operasional laundry tetap rapi, cepat, dan terpantau.
                    </p>

                    <div class="mt-5 grid grid-cols-2 gap-3 pt-2">
                        <div class="stagger-2 rounded-2xl bg-white/80 p-4 backdrop-blur-xs shadow-[0_4px_16px_-6px_rgba(14,38,49,0.1)] transition-transform duration-200 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-semibold text-[#5b7482]">Tracking</span>
                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#111315] text-white">
                                    <x-icon name="check" class="w-3 h-3" />
                                </span>
                            </div>
                            <p class="mt-2 text-xs font-bold text-[#0e2631]">Status Real-Time</p>
                            <p class="mt-0.5 text-[11px] text-[#5b7482]">Link nota otomatis ke WhatsApp</p>
                        </div>

                        <div class="stagger-3 rounded-2xl bg-[#f9e7e7]/90 p-4 backdrop-blur-xs shadow-[0_4px_16px_-6px_rgba(14,38,49,0.08)] transition-transform duration-200 hover:-translate-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-semibold text-[#6b4d52]">Keuangan</span>
                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#111315] text-white">
                                    <x-icon name="check" class="w-3 h-3" />
                                </span>
                            </div>
                            <p class="mt-2 text-xs font-bold text-[#0e2631]">Arus Kas &amp; Piutang</p>
                            <p class="mt-0.5 text-[11px] text-[#6b4d52]">Tunai, QRIS &amp; Transfer</p>
                        </div>
                    </div>
                </div>

                {{-- Bottom CleanPro Two-Tone Editorial Headline --}}
                <div>
                    <h2 class="text-4xl font-bold leading-[1.08] tracking-[-0.03em] text-[#0e2631]">
                        Merawat <span class="text-[#5b7482]">Pakaian</span><br>
                        <span class="text-[#5b7482]">dengan</span> Cara Modern
                    </h2>
                </div>
            </div>

            {{-- Right Crisp White Login Panel --}}
            <div class="flex flex-col justify-center rounded-[22px] bg-white p-7 sm:p-10 lg:col-span-6">
                <div class="mx-auto w-full max-w-sm">
                    <div class="mb-7 flex items-center gap-2 lg:hidden">
                        <span class="text-lg font-bold tracking-tight text-[#0e2631]">{{ $businessName }}</span>
                        <span class="inline-flex items-end gap-0.5" aria-hidden="true">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#98b8d1]"></span>
                            <span class="h-1.5 w-1.5 rounded-full bg-[#0e2631] mb-1"></span>
                        </span>
                    </div>

                    <div class="mb-6">
                        <h1 class="text-2xl font-bold tracking-tight text-[#0e2631]">Masuk ke Akun</h1>
                        <p class="mt-1 text-xs text-[#5b7482]">Silakan login sebagai Admin atau Staff operasional.</p>
                    </div>

                    {{ $slot }}

                    <p class="mt-8 text-center text-[11px] text-[#8aa0ae]">
                        &copy; {{ now()->year }} {{ $businessName }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
