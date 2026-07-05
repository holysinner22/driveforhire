/**
 * DriveForHire — Main JavaScript
 */

(function() {
    'use strict';

    // ── Toast Helper ──────────────────────────────────────────────────────────
    window.dfhToast = function(message, type = 'info', duration = 4000) {
        const container = document.querySelector('.toast-container') || createToastContainer();
        const id = 'toast-' + Date.now();
        const icons = { success: 'fa-circle-check', danger: 'fa-circle-xmark', warning: 'fa-triangle-exclamation', info: 'fa-circle-info' };
        const colors = { success: '#059669', danger: '#dc2626', warning: '#d97706', info: '#0284c7' };
        const html = `
            <div id="${id}" class="toast dfh-toast show align-items-center border-0" role="alert" style="border-left:4px solid ${colors[type]||colors.info}!important;">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="fa-solid ${icons[type]||icons.info}" style="color:${colors[type]||colors.info};font-size:16px;"></i>
                        <span>${message}</span>
                    </div>
                    <button type="button" class="btn-close me-2 m-auto" onclick="document.getElementById('${id}').remove()"></button>
                </div>
            </div>`;
        container.insertAdjacentHTML('beforeend', html);
        if (duration > 0) setTimeout(() => { const t = document.getElementById(id); if(t) t.remove(); }, duration);
    };

    function createToastContainer() {
        const el = document.createElement('div');
        el.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        el.style.zIndex = '9999';
        document.body.appendChild(el);
        return el;
    }

    // ── Form helper: show errors ──────────────────────────────────────────────
    window.showFormErrors = function(errors, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        if (!errors || !errors.length) { container.style.display = 'none'; return; }
        container.innerHTML = '<ul class="mb-0 ps-3">' + errors.map(e => `<li>${e}</li>`).join('') + '</ul>';
        container.style.display = 'block';
        container.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    // ── AJAX form submit helper ───────────────────────────────────────────────
    window.dfhSubmit = async function(form, btn, options = {}) {
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + (options.loadingText || 'Processing...');

        try {
            const fd  = new FormData(form);
            const url = form.action || options.url;
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await res.json();

            if (data.success) {
                if (options.onSuccess) options.onSuccess(data);
                else dfhToast(options.successMsg || 'Operation successful!', 'success');
                if (options.redirect) setTimeout(() => { window.location.href = options.redirect; }, 1200);
                if (options.reset) form.reset();
            } else {
                const msg = data.message || (data.errors && data.errors.join('<br>')) || 'An error occurred.';
                if (options.onError) options.onError(data);
                else dfhToast(msg, 'danger');
            }
            return data;
        } catch (e) {
            dfhToast('Network error. Please try again.', 'danger');
            console.error(e);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    };

    // ── Confirm Dialog ────────────────────────────────────────────────────────
    window.dfhConfirm = function(msg) {
        return new Promise(resolve => {
            if (confirm(msg)) resolve(true);
            else resolve(false);
        });
    };

    // ── Copy to clipboard ─────────────────────────────────────────────────────
    window.copyText = function(text, btn) {
        navigator.clipboard?.writeText(text).then(() => {
            const orig = btn?.innerHTML;
            if (btn) { btn.innerHTML = '<i class="fa-solid fa-check"></i>'; setTimeout(() => btn.innerHTML = orig, 1500); }
            dfhToast('Copied to clipboard!', 'success', 2000);
        });
    };

    // ── Number counter animation ──────────────────────────────────────────────
    function animateCounters() {
        document.querySelectorAll('.counter-num[data-target]').forEach(el => {
            const target = parseInt(el.dataset.target || el.textContent);
            if (isNaN(target)) return;
            let current = 0;
            const step   = target / 60;
            const timer  = setInterval(() => {
                current += step;
                if (current >= target) { el.textContent = target.toLocaleString() + '+'; clearInterval(timer); }
                else el.textContent = Math.floor(current).toLocaleString();
            }, 16);
        });
    }

    // ── Scroll-reveal Observer ────────────────────────────────────────────────
    function initReveal() {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    }

    // ── Sticky navbar ─────────────────────────────────────────────────────────
    function initNavbar() {
        const nav = document.getElementById('mainNav');
        if (!nav) return;
        window.addEventListener('scroll', () => {
            nav.classList.toggle('scrolled', window.scrollY > 60);
        });
    }

    // ── Active nav link highlighting ──────────────────────────────────────────
    function initActiveNav() {
        const current = window.location.pathname;
        document.querySelectorAll('.sidebar-link').forEach(link => {
            if (link.getAttribute('href') && current.endsWith(link.getAttribute('href').split('/').pop())) {
                link.classList.add('active');
            }
        });
    }

    // ── Image preview ─────────────────────────────────────────────────────────
    window.previewImage = function(input, previewId) {
        const preview = document.getElementById(previewId);
        if (!preview || !input.files?.[0]) return;
        const reader = new FileReader();
        reader.onload = e => {
            if (preview.tagName === 'IMG') preview.src = e.target.result;
            else preview.style.backgroundImage = `url(${e.target.result})`;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    };

    // ── DataTable sorting ─────────────────────────────────────────────────────
    window.initTableSort = function(tableId) {
        const table = document.getElementById(tableId);
        if (!table) return;
        table.querySelectorAll('thead th[data-sort]').forEach(th => {
            th.style.cursor = 'pointer';
            th.addEventListener('click', function() {
                const col = Array.from(th.parentElement.children).indexOf(th);
                const rows = Array.from(table.querySelectorAll('tbody tr'));
                const asc  = this.dataset.order !== 'asc';
                this.dataset.order = asc ? 'asc' : 'desc';
                rows.sort((a, b) => {
                    const av = a.cells[col]?.textContent.trim() || '';
                    const bv = b.cells[col]?.textContent.trim() || '';
                    return asc ? av.localeCompare(bv, undefined, {numeric:true}) : bv.localeCompare(av, undefined, {numeric:true});
                });
                const tbody = table.querySelector('tbody');
                rows.forEach(r => tbody.appendChild(r));
            });
        });
    };

    // ── Auto-dismiss alerts ───────────────────────────────────────────────────
    function autoDismissAlerts() {
        document.querySelectorAll('.alert-dismissible:not(.alert-persistent)').forEach(alert => {
            setTimeout(() => {
                if (alert.classList.contains('show') || !alert.classList.contains('fade')) {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.4s';
                    setTimeout(() => alert.remove(), 400);
                }
            }, 5000);
        });
    }

    // ── Print page ────────────────────────────────────────────────────────────
    window.printPage = function(printableId) {
        const content = document.getElementById(printableId)?.innerHTML;
        if (!content) { window.print(); return; }
        const win = window.open('', '', 'width=800,height=600');
        win.document.write(`<!DOCTYPE html><html><head><title>Print</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>body{font-family:'Poppins',sans-serif;padding:20px;} @media print{.no-print{display:none!important;}}</style>
            </head><body onload="window.print();window.close();">${content}</body></html>`);
        win.document.close();
    };

    // ── Format currency ───────────────────────────────────────────────────────
    window.formatTZS = function(amount) {
        return 'TZS ' + Number(amount).toLocaleString('en-TZ', { minimumFractionDigits: 0 });
    };

    // ── Real-time search filter ───────────────────────────────────────────────
    window.initSearchFilter = function(inputId, tableId, columns = []) {
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);
        if (!input || !table) return;
        input.addEventListener('input', function() {
            const q = this.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(row => {
                const text = (columns.length
                    ? columns.map(i => row.cells[i]?.textContent || '').join(' ')
                    : row.textContent
                ).toLowerCase();
                row.style.display = text.includes(q) ? '' : 'none';
            });
        });
    };

    // ── Star rating input ─────────────────────────────────────────────────────
    window.initStarRating = function(containerId, inputId) {
        const container = document.getElementById(containerId);
        const input     = document.getElementById(inputId);
        if (!container || !input) return;
        const stars = container.querySelectorAll('[data-value]');
        stars.forEach(star => {
            star.addEventListener('mouseenter', () => highlight(star.dataset.value));
            star.addEventListener('mouseleave', () => highlight(input.value || 0));
            star.addEventListener('click', () => {
                input.value = star.dataset.value;
                highlight(star.dataset.value);
            });
        });
        function highlight(val) {
            stars.forEach(s => { s.style.color = parseInt(s.dataset.value) <= parseInt(val) ? '#d4af37' : '#d1d5db'; });
        }
    };

    // ── Init on DOMContentLoaded ──────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', function() {
        initReveal();
        initNavbar();
        initActiveNav();
        autoDismissAlerts();

        // Counter animation when heroes come into view
        const heroSection = document.querySelector('.hero-section');
        if (heroSection) {
            const heroObserver = new IntersectionObserver(entries => {
                if (entries[0].isIntersecting) { animateCounters(); heroObserver.disconnect(); }
            });
            heroObserver.observe(heroSection);
        }

        // Bootstrap tooltips
        const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        tooltipEls.forEach(el => new bootstrap.Tooltip(el));

        // Bootstrap popovers
        document.querySelectorAll('[data-bs-toggle="popover"]').forEach(el => new bootstrap.Popover(el));
    });

})();
