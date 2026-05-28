/**
 * HRMO Smart Retirement Management System — Shared JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ─── DataTables initialization ────────────────────────────
    document.querySelectorAll('.datatable').forEach(function (table) {
        $(table).DataTable({
            pageLength: 25,
            responsive: true,
            language: {
                search: 'Quick search:',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                emptyTable: 'No records found.',
            },
            // Disable DataTables search/pagination if server-side pagination is used
            searching: table.dataset.dtSearch !== 'false',
            paging:    table.dataset.dtPaging  !== 'false',
        });
    });

    // ─── Confirmation dialogs ─────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = el.dataset.confirm || 'Are you sure?';
            if (!confirm(msg)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });

    // ─── CSRF token injection for AJAX ───────────────────────
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        const token = csrfToken.getAttribute('content');
        // Intercept fetch
        const originalFetch = window.fetch;
        window.fetch = function (url, options = {}) {
            if (!options.headers) options.headers = {};
            if (typeof options.headers.set === 'function') {
                options.headers.set('X-CSRF-Token', token);
            } else {
                options.headers['X-CSRF-Token'] = token;
            }
            return originalFetch(url, options);
        };
        // Intercept jQuery AJAX
        if (window.jQuery) {
            $.ajaxSetup({ headers: { 'X-CSRF-Token': token } });
        }
    }

    // ─── Client-side form validation ─────────────────────────
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // ─── File upload size/type validation ────────────────────
    const fileInput = document.getElementById('document_file');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const file    = this.files[0];
            const maxSize = 10 * 1024 * 1024; // 10 MB
            const allowed = ['application/pdf', 'image/jpeg', 'image/png'];
            const feedback = document.getElementById('file-feedback');

            if (!file) return;

            if (!allowed.includes(file.type)) {
                feedback && (feedback.textContent = 'Only PDF, JPG, and PNG files are allowed.');
                this.value = '';
                return;
            }
            if (file.size > maxSize) {
                feedback && (feedback.textContent = 'File size must not exceed 10 MB.');
                this.value = '';
                return;
            }
            feedback && (feedback.textContent = '');
        });
    }

    // ─── Auto-dismiss alerts after 5 seconds ─────────────────
    document.querySelectorAll('.alert.alert-success').forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert && bsAlert.close();
        }, 5000);
    });

    // ─── Sidebar toggle for mobile ────────────────────────────
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar       = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

});
