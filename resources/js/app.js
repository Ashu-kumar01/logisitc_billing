import './bootstrap';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

Chart.defaults.font.family = "'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif";
Chart.defaults.color = '#475569';

window.bootstrap = bootstrap;
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    // Auto-show Bootstrap toasts
    document.querySelectorAll('.toast').forEach((el) => {
        const toast = new bootstrap.Toast(el, { delay: 4500 });
        toast.show();
    });

    // Mobile sidebar toggle (topbar button, bottom nav Menu button, close button & backdrop)
    const sidebar = document.getElementById('erpSidebar');
    const backdrop = document.getElementById('erpSidebarBackdrop');
    const toggleBtn = document.getElementById('erpSidebarToggle');
    const closeBtn = document.getElementById('erpSidebarClose');
    const mobileMenuBtn = document.getElementById('erpMobileMenuBtn');

    if (sidebar && backdrop) {
        const setOpen = (open) => {
            sidebar.classList.toggle('show', open);
            backdrop.classList.toggle('show', open);
            document.body.style.overflow = open ? 'hidden' : '';
        };

        if (toggleBtn) toggleBtn.addEventListener('click', () => setOpen(!sidebar.classList.contains('show')));
        if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', () => setOpen(true));
        if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
        backdrop.addEventListener('click', () => setOpen(false));

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('show')) {
                setOpen(false);
            }
        });
    }

    // Loading state on submit buttons (respect prevented submits and native/wizard validation)
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const btn = e.submitter || form.querySelector('button[type="submit"]:not([data-no-loading])');
            setTimeout(() => {
                if (e.defaultPrevented) return;
                if (btn && !btn.hasAttribute('data-no-loading') && !btn.disabled) {
                    btn.disabled = true;
                    btn.dataset.originalHtml = btn.innerHTML;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Processing...';
                }
            }, 0);
        });
    });

    // Confirmation dialog for destructive / critical actions
    const confirmModalEl = document.getElementById('erpConfirmModal');
    if (confirmModalEl) {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const msgEl = document.getElementById('erpConfirmMessage');
        const confirmBtn = document.getElementById('erpConfirmActionBtn');
        let pendingForm = null;

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                pendingForm = form;
                msgEl.textContent = form.dataset.confirm;
                confirmModal.show();
            }
        });

        confirmBtn.addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                confirmModal.hide();
                pendingForm.submit();
            }
        });
    }
});
