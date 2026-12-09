import './bootstrap';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    // Auto-show Bootstrap toasts
    document.querySelectorAll('.toast').forEach((el) => {
        const toast = new bootstrap.Toast(el, { delay: 4500 });
        toast.show();
    });

    // Mobile sidebar toggle
    const sidebar = document.getElementById('erpSidebar');
    const backdrop = document.getElementById('erpSidebarBackdrop');
    const toggleBtn = document.getElementById('erpSidebarToggle');

    if (toggleBtn && sidebar && backdrop) {
        const toggle = () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        };
        toggleBtn.addEventListener('click', toggle);
        backdrop.addEventListener('click', toggle);
    }

    // Loading state on submit buttons
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]:not([data-no-loading])');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.dataset.originalHtml = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Processing...';
            }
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
