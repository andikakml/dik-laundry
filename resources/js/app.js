import * as Turbo from '@hotwired/turbo';

// Turbo Drive configuration: instant SPA-like navigation without full page reloads
Turbo.config.drive.progressBarDelay = 120;

// Clear Turbo snapshot cache on logout or before caching sensitive pages
document.addEventListener('turbo:before-cache', () => {
    // Remove transient toasts and close mobile sidebar/confirm modal before snapshot caching
    document.querySelectorAll('.app-toast').forEach((el) => el.remove());

    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    sidebar?.classList.add('-translate-x-full');
    backdrop?.classList.add('hidden');

    const modal = document.getElementById('app-confirm-modal');
    modal?.classList.add('hidden');
    modal?.classList.remove('flex');
});

// Global delegated state for confirmation modal (registered once)
let pendingForm = null;

function closeConfirmModal() {
    const modal = document.getElementById('app-confirm-modal');
    modal?.classList.add('hidden');
    modal?.classList.remove('flex');
    pendingForm = null;
}

function openConfirmModal(form) {
    const modal = document.getElementById('app-confirm-modal');
    const modalTitle = document.getElementById('confirm-modal-title');
    const modalMessage = document.getElementById('confirm-modal-message');
    const modalIconWrap = document.getElementById('confirm-modal-icon-wrap');
    const modalOk = document.getElementById('confirm-modal-ok');

    if (!modal || !modalTitle || !modalMessage || !modalIconWrap || !modalOk) {
        return;
    }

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

// Intercept forms requiring custom confirmation (registered once)
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (!form.dataset.confirmMessage) return;
    if (form.dataset.confirmed === 'true') return;

    event.preventDefault();
    openConfirmModal(form);
});

document.addEventListener('keydown', (event) => {
    const modal = document.getElementById('app-confirm-modal');
    if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
        closeConfirmModal();
    }
});

// Initialize per-visit DOM bindings (runs on initial load and every Turbo Drive navigation)
function initPageUI() {
    // 1. Mobile sidebar drawer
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

    // 2. Floating toast auto-dismiss (2.5s)
    document.querySelectorAll('.app-toast').forEach((toast) => {
        if (toast.dataset.toastBound === 'true') return;
        toast.dataset.toastBound = 'true';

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

    // 3. Global confirmation modal buttons
    const modalCancel = document.getElementById('confirm-modal-cancel');
    const modalBackdrop = document.getElementById('confirm-modal-backdrop');
    const modalOk = document.getElementById('confirm-modal-ok');

    modalCancel?.addEventListener('click', closeConfirmModal);
    modalBackdrop?.addEventListener('click', closeConfirmModal);
    modalOk?.addEventListener('click', () => {
        if (!pendingForm) return;
        const targetForm = pendingForm;
        targetForm.dataset.confirmed = 'true';
        closeConfirmModal();

        if (typeof targetForm.requestSubmit === 'function') {
            targetForm.requestSubmit();
        } else {
            targetForm.submit();
        }
    });
}

document.addEventListener('turbo:load', initPageUI);
