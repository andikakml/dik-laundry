@props(['title' => 'Dashboard', 'subtitle' => null, 'hidePageHeader' => false])
@php
    $user = auth()->user();
    $isAdmin = $user?->isAdmin() ?? false;
    $businessName = \App\Models\Setting::getValue('business_name', config('app.name', 'Dik-Laundry'));

    $navGroups = $isAdmin
        ? [
            [
                'heading' => 'Utama',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'layout-dashboard',
                        'route' => 'dashboard',
                        'active' => request()->routeIs('dashboard'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Pesanan',
                        'icon' => 'shopping-bag',
                        'route' => 'orders.index',
                        'active' => request()->routeIs('orders.*'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Pelanggan',
                        'icon' => 'users',
                        'route' => 'customers.index',
                        'active' => request()->routeIs('customers.*'),
                        'visible' => true,
                    ],
                ],
            ],
            [
                'heading' => 'Keuangan',
                'items' => [
                    [
                        'label' => 'Pembayaran',
                        'icon' => 'wallet',
                        'route' => 'payments.index',
                        'active' => request()->routeIs('payments.*'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Laporan',
                        'icon' => 'bar-chart-3',
                        'route' => 'reports.index',
                        'active' => request()->routeIs('reports.*'),
                        'visible' => true,
                    ],
                ],
            ],
            [
                'heading' => 'Manajemen',
                'items' => [
                    [
                        'label' => 'Layanan & Harga',
                        'icon' => 'sparkles',
                        'route' => 'services.index',
                        'active' => request()->routeIs('services.*'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Manajemen Staff',
                        'icon' => 'user-cog',
                        'route' => 'staff.index',
                        'active' => request()->routeIs('staff.*'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Pengaturan',
                        'icon' => 'settings',
                        'route' => 'settings.edit',
                        'active' => request()->routeIs('settings.*'),
                        'visible' => true,
                    ],
                ],
            ],
        ]
        : [
            [
                'heading' => 'Kasir & Produksi',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'layout-dashboard',
                        'route' => 'dashboard',
                        'active' => request()->routeIs('dashboard'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Pesanan',
                        'icon' => 'shopping-bag',
                        'route' => 'orders.index',
                        'active' => request()->routeIs('orders.*'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Pelanggan',
                        'icon' => 'users',
                        'route' => 'customers.index',
                        'active' => request()->routeIs('customers.*'),
                        'visible' => true,
                    ],
                    [
                        'label' => 'Setoran Saya',
                        'icon' => 'wallet',
                        'route' => 'payments.index',
                        'active' => request()->routeIs('payments.*'),
                        'visible' => true,
                    ],
                ],
            ],
        ];

    $toasts = [];
    if (session('success')) {
        $toasts[] = ['type' => 'success', 'title' => 'Berhasil', 'message' => session('success')];
    }
    if (session('error')) {
        $toasts[] = ['type' => 'error', 'title' => 'Gagal', 'message' => session('error')];
    }
    if (session('warning')) {
        $toasts[] = ['type' => 'warning', 'title' => 'Perhatian', 'message' => session('warning')];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $businessName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#e6eef4] text-[#0e2631] antialiased">
    <div id="top-progress-bar" aria-hidden="true"></div>
    <div class="flex min-h-screen">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-[#0e2631]/35 backdrop-blur-xs lg:hidden" aria-hidden="true"></div>

        {{-- Fixed Full-Height CleanPro Sidebar --}}
        <aside id="app-sidebar"
               class="fixed inset-y-0 left-0 z-40 flex h-screen w-[248px] shrink-0 -translate-x-full flex-col border-r border-[#d7e4ee] bg-white/95 backdrop-blur-md transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:translate-x-0">
            {{-- Brand Header --}}
            <div class="flex h-16 shrink-0 items-center justify-between px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                    <span class="truncate text-[17px] font-bold tracking-[-0.02em] text-[#0e2631]">{{ $businessName }}</span>
                    <span class="inline-flex items-end gap-0.5 shrink-0" aria-hidden="true">
                        <span class="bubble-float-1 h-2.5 w-2.5 rounded-full bg-[#98b8d1]"></span>
                        <span class="bubble-float-2 h-1.5 w-1.5 rounded-full bg-[#0e2631] mb-1"></span>
                        <span class="bubble-float-3 h-1 w-1 rounded-full bg-[#c5dae9] mb-2"></span>
                    </span>
                </a>
                <button type="button" id="sidebar-close" class="rounded-full p-1.5 text-[#5b7482] hover:bg-[#edf3f8] hover:text-[#0e2631] lg:hidden cursor-pointer" aria-label="Tutup menu">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            {{-- Scrollable Navigation --}}
            <nav class="flex-1 overflow-y-auto px-3.5 py-2 space-y-6" aria-label="Menu Utama">
                @foreach ($navGroups as $group)
                    @php
                        $visibleItems = collect($group['items'])->filter(fn ($i) => $i['visible']);
                    @endphp
                    @if ($visibleItems->isNotEmpty())
                        <div>
                            <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#849ba9]">
                                {{ $group['heading'] }}
                            </p>
                            <div class="space-y-1">
                                @foreach ($visibleItems as $item)
                                    <a href="{{ route($item['route']) }}"
                                       class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] transition-all duration-150 {{ $item['active'] ? 'bg-[#0e2631] font-semibold text-white shadow-[0_6px_16px_-6px_rgba(14,38,49,0.5)]' : 'font-medium text-[#526b79] hover:translate-x-0.5 hover:bg-[#edf3f8] hover:text-[#0e2631]' }}">
                                        <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-[#b5d2e6]' : 'text-[#849ba9] group-hover:text-[#0e2631]' }}" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            {{-- Pinned User Footer --}}
            <div class="shrink-0 border-t border-[#ebf1f6] p-3.5">
                <div class="flex items-center gap-2.5 rounded-2xl bg-[#f3f7fa] p-2.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#111315] text-[11px] font-bold text-white">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-[#0e2631]">{{ $user->name }}</p>
                        <p class="truncate text-[11px] text-[#5b7482]">{{ $user->role->label() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="Keluar"
                                aria-label="Keluar"
                                class="flex h-8 w-8 items-center justify-center rounded-full text-[#5b7482] transition-colors hover:bg-white hover:text-rose-600 cursor-pointer">
                            <x-icon name="log-out" class="w-3.5 h-3.5" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Independent Scrolling Main Workspace --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Slim Mobile Bar (only visible on < lg) --}}
            <div class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-[#d7e4ee] bg-white/90 px-4 backdrop-blur-md lg:hidden">
                <div class="flex items-center gap-2.5">
                    <button type="button" id="sidebar-open"
                            class="rounded-full border border-[#d6e2ec] bg-white p-2 text-[#0e2631] cursor-pointer"
                            aria-label="Buka menu">
                        <x-icon name="menu" class="w-4 h-4" />
                    </button>
                    <span class="text-sm font-bold text-[#0e2631]">{{ $businessName }}</span>
                </div>
                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $isAdmin ? 'bg-[#edf3f8] text-[#0e2631]' : 'bg-[#e2f4ee] text-[#0d6b53]' }}">
                    {{ $isAdmin ? 'Admin' : 'Staff' }}
                </span>
            </div>

            <main class="flex-1 px-4 py-5 sm:px-6 lg:px-9 lg:py-7">
                <div class="animate-page-in mx-auto max-w-6xl space-y-6">
                    {{-- Integrated Page Header (Hidden on Bento Dashboards to prevent redundancy) --}}
                    @if (! $hidePageHeader)
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold text-[#5b7482] ring-1 ring-[#d7e4ee]">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $isAdmin ? 'bg-[#0e2631]' : 'bg-[#0d6b53]' }}"></span>
                                        {{ $isAdmin ? 'Admin' : 'Staff' }}
                                    </span>
                                    <span class="text-[11px] font-medium text-[#6e8694] tabular-nums">
                                        {{ now()->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                                <h1 class="mt-2 truncate text-2xl font-bold tracking-[-0.025em] text-[#0e2631]">{{ $title }}</h1>
                                @if ($subtitle)
                                    <p class="mt-0.5 text-xs text-[#5b7482]">{{ $subtitle }}</p>
                                @endif
                            </div>

                            @isset($headerActions)
                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    {{ $headerActions }}
                                </div>
                            @endisset
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Floating Popup Toast Notifications --}}
    @if ($toasts !== [])
        <div id="app-toast-container"
             class="fixed top-5 right-5 z-50 flex w-[calc(100vw-2.5rem)] max-w-sm flex-col gap-2.5 pointer-events-none"
             aria-live="polite">
            @foreach ($toasts as $toast)
                @php
                    $isSuccess = $toast['type'] === 'success';
                    $isError = $toast['type'] === 'error';
                    $borderClass = $isSuccess
                        ? 'border-[#cfe2ee] bg-white'
                        : ($isError ? 'border-rose-200 bg-white' : 'border-amber-200 bg-white');
                    $iconWrapClass = $isSuccess
                        ? 'bg-[#111315] text-white'
                        : ($isError ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white');
                    $titleClass = $isSuccess
                        ? 'text-[#0e2631]'
                        : ($isError ? 'text-rose-900' : 'text-amber-900');
                @endphp
                <div class="app-toast animate-toast-in pointer-events-auto flex items-start gap-3 rounded-2xl border p-4 shadow-xl shadow-[#0e2631]/10 {{ $borderClass }}"
                     role="alert">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $iconWrapClass }}">
                        <x-icon :name="$isSuccess ? 'check' : 'alert-circle'" class="h-3.5 w-3.5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold {{ $titleClass }}">{{ $toast['title'] }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-[#5b7482]">{{ $toast['message'] }}</p>
                    </div>
                    <button type="button"
                            class="toast-dismiss rounded-full p-1 text-[#8aa0ae] hover:bg-[#edf3f8] hover:text-[#0e2631] cursor-pointer"
                            aria-label="Tutup notifikasi">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                    </button>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Global Custom Popup Confirmation Modal --}}
    <div id="app-confirm-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title">
        <div id="confirm-modal-backdrop" class="animate-backdrop-in fixed inset-0 bg-[#0e2631]/40 backdrop-blur-xs"></div>
        <div class="animate-modal-in relative z-10 w-full max-w-md rounded-[22px] border border-white/90 bg-white p-6 shadow-2xl">
            <div class="flex items-start gap-3.5">
                <div id="confirm-modal-icon-wrap" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#e7f0f7] text-[#0e2631]">
                    <x-icon name="check-circle" class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="confirm-modal-title" class="text-sm font-bold text-[#0e2631]">Konfirmasi Aksi</h3>
                    <p id="confirm-modal-message" class="mt-1 text-xs leading-relaxed text-[#5b7482]">
                        Apakah Anda yakin ingin melanjutkan tindakan ini?
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2">
                <button type="button" id="confirm-modal-cancel" class="btn-secondary px-4 py-2">
                    Batal
                </button>
                <button type="button" id="confirm-modal-ok" class="btn-primary px-4 py-2">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open');
            const closeBtn = document.getElementById('sidebar-close');

            function openSidebar() {
                sidebar?.classList.remove('-translate-x-full');
                backdrop?.classList.remove('hidden');
            }

            function closeSidebar() {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
            }

            openBtn?.addEventListener('click', openSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);

            document.querySelectorAll('.app-toast').forEach((toast) => {
                const dismiss = () => {
                    toast.style.transition = 'opacity 160ms ease, transform 160ms ease';
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-6px)';
                    setTimeout(() => toast.remove(), 170);
                };

                toast.querySelector('.toast-dismiss')?.addEventListener('click', dismiss);
                let timer = setTimeout(dismiss, 2500);
                toast.addEventListener('mouseenter', () => clearTimeout(timer));
                toast.addEventListener('mouseleave', () => {
                    timer = setTimeout(dismiss, 1000);
                });
            });

            const modal = document.getElementById('app-confirm-modal');
            const modalBackdrop = document.getElementById('confirm-modal-backdrop');
            const modalTitle = document.getElementById('confirm-modal-title');
            const modalMessage = document.getElementById('confirm-modal-message');
            const modalIconWrap = document.getElementById('confirm-modal-icon-wrap');
            const modalCancel = document.getElementById('confirm-modal-cancel');
            const modalOk = document.getElementById('confirm-modal-ok');

            let pendingForm = null;

            function closeConfirmModal() {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
                pendingForm = null;
            }

            function openConfirmModal(form) {
                pendingForm = form;
                const title = form.dataset.confirmTitle || 'Konfirmasi';
                const message = form.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan?';
                const okLabel = form.dataset.confirmButton || 'Ya, Lanjutkan';
                const variant = form.dataset.confirmVariant || 'emerald';

                modalTitle.textContent = title;
                modalMessage.textContent = message;
                modalOk.textContent = okLabel;

                if (variant === 'rose') {
                    modalIconWrap.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700';
                    modalOk.className = 'btn-danger px-4 py-2';
                } else if (variant === 'amber') {
                    modalIconWrap.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700';
                    modalOk.className = 'btn-amber px-4 py-2';
                } else {
                    modalIconWrap.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#e7f0f7] text-[#0e2631]';
                    modalOk.className = 'btn-primary px-4 py-2';
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modalOk.focus();
            }

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) return;
                if (!form.dataset.confirmMessage) return;
                if (form.dataset.confirmed === 'true') return;

                event.preventDefault();
                openConfirmModal(form);
            });

            modalCancel?.addEventListener('click', closeConfirmModal);
            modalBackdrop?.addEventListener('click', closeConfirmModal);
            modalOk?.addEventListener('click', () => {
                if (!pendingForm) return;
                const targetForm = pendingForm;
                targetForm.dataset.confirmed = 'true';
                closeConfirmModal();
                targetForm.submit();
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeConfirmModal();
                }
            });

            // Sleek top navigation progress bar
            const progressBar = document.getElementById('top-progress-bar');
            function startProgress() {
                if (!progressBar) return;
                progressBar.style.opacity = '1';
                progressBar.style.width = '72%';
            }
            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[href]');
                if (!link) return;
                if (link.target === '_blank' || link.hasAttribute('download')) return;
                const href = link.getAttribute('href') || '';
                if (href.startsWith('#') || href.startsWith('javascript:')) return;
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                startProgress();
            });
            window.addEventListener('pageshow', () => {
                if (!progressBar) return;
                progressBar.style.opacity = '0';
                progressBar.style.width = '0%';
            });

            // Lightweight sidebar link prefetch on hover/touchstart for snappier navigation
            const prefetched = new Set();
            function prefetchLink(link) {
                const href = link?.getAttribute('href');
                if (!href || prefetched.has(href) || !href.startsWith(window.location.origin)) return;
                prefetched.add(href);
                const el = document.createElement('link');
                el.rel = 'prefetch';
                el.href = href;
                document.head.appendChild(el);
            }
            document.querySelectorAll('#app-sidebar nav a[href]').forEach((link) => {
                link.addEventListener('pointerenter', () => prefetchLink(link), { passive: true });
                link.addEventListener('touchstart', () => prefetchLink(link), { passive: true });
            });
        })();
    </script>
</body>
</html>
