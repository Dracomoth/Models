/**
 * BasePHP - Core Application UI Interactions
 * 
 * Handles:
 * - Off-canvas sidebar open, close, and keyboard accessibility
 * - Sidebar grouped screens collapsible accordions
 * - Header user avatar circle popover / dropdown menu
 */

document.addEventListener('DOMContentLoaded', () => {
    // -------------------------------------------------------------------------
    // 1. Sidebar Toggle & Off-Canvas Management
    // -------------------------------------------------------------------------
    const sidebar = document.getElementById('app-sidebar');
    const sidebarToggleBtn = document.getElementById('btn-sidebar-toggle');
    const sidebarCloseBtn = document.getElementById('btn-sidebar-close');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');

    function openSidebar() {
        if (!sidebar) return;
        sidebar.classList.add('is-open');
        if (sidebarBackdrop) sidebarBackdrop.classList.add('is-open');
        document.body.classList.add('sidebar-active');
        if (sidebarToggleBtn) sidebarToggleBtn.setAttribute('aria-expanded', 'true');
    }

    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('is-open');
        if (sidebarBackdrop) sidebarBackdrop.classList.remove('is-open');
        document.body.classList.remove('sidebar-active');
        if (sidebarToggleBtn) sidebarToggleBtn.setAttribute('aria-expanded', 'false');
    }

    if (sidebarToggleBtn) {
        sidebarToggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (sidebar && sidebar.classList.contains('is-open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            closeSidebar();
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => {
            closeSidebar();
        });
    }

    // -------------------------------------------------------------------------
    // 2. Sidebar Group Accordion Toggle
    // -------------------------------------------------------------------------
    const groupHeaders = document.querySelectorAll('.nav-group-header');
    groupHeaders.forEach(header => {
        header.addEventListener('click', (e) => {
            e.preventDefault();
            const group = header.closest('.nav-group');
            if (!group) return;
            const isOpen = group.classList.toggle('is-open');
            header.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    // -------------------------------------------------------------------------
    // 3. Header User Avatar Menu Dropdown
    // -------------------------------------------------------------------------
    const userMenuWrapper = document.getElementById('user-menu-wrapper');
    const userAvatarBtn = document.getElementById('btn-user-avatar');

    function closeUserMenu() {
        if (!userMenuWrapper) return;
        userMenuWrapper.classList.remove('is-open');
        if (userAvatarBtn) userAvatarBtn.setAttribute('aria-expanded', 'false');
    }

    if (userAvatarBtn && userMenuWrapper) {
        userAvatarBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = userMenuWrapper.classList.toggle('is-open');
            userAvatarBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!userMenuWrapper.contains(e.target)) {
                closeUserMenu();
            }
        });
    }

    // -------------------------------------------------------------------------
    // 4. Global Keyboard Accessibility (Escape key)
    // -------------------------------------------------------------------------
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' || e.key === 'Esc') {
            closeSidebar();
            closeUserMenu();
            document.querySelectorAll('.studio-modal-backdrop.is-open').forEach(m => {
                m.classList.remove('is-open');
                m.setAttribute('aria-hidden', 'true');
            });
        }
    });

    // -------------------------------------------------------------------------
    // 5. Generic AJAX Handler for Split CRUD Layouts (Grid + Form)
    // -------------------------------------------------------------------------
    const splitLayout = document.querySelector('.crud-split-layout');
    if (splitLayout) {
        let activeController = null;
        let filterDebounce = null;

        async function ajaxCrudRequest(url, opts = {}) {
            const {
                method = 'GET',
                body = null,
                swapForm = false,
                swapGrid = false,
            } = opts;

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            const gridCard = document.querySelector('.grid-card');
            const formCard = document.querySelector('.crud-form-card');
            if (swapGrid && gridCard) gridCard.style.opacity = '0.65';
            if (swapForm && formCard) formCard.style.opacity = '0.65';

            try {
                // Capture current grid query params (filters, sort, page, per_page) before POST
                const prePostParams = new URLSearchParams(window.location.search);
                prePostParams.delete('action');
                prePostParams.delete('id');
                const savedGridQuery = prePostParams.toString();

                const fetchOpts = {
                    method,
                    credentials: 'same-origin',
                    signal: activeController.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                };
                if (body) {
                    fetchOpts.body = body;
                }

                const response = await fetch(url, fetchOpts);
                if (response.redirected && response.url.includes('/login')) {
                    window.location.href = response.url;
                    return;
                }

                const html = await response.text();
                let doc = new DOMParser().parseFromString(html, 'text/html');

                // Update alerts above .crud-split-layout
                const pageContent = document.querySelector('main.page-content');
                const currentSplit = document.querySelector('.crud-split-layout');
                if (pageContent && currentSplit) {
                    pageContent.querySelectorAll(':scope > .alert').forEach(el => el.remove());
                    const newAlerts = doc.querySelectorAll('main.page-content > .alert');
                    newAlerts.forEach(alertEl => {
                        pageContent.insertBefore(document.importNode(alertEl, true), currentSplit);
                    });
                }

                // On successful POST redirect, re-fetch grid using preserved filters/sort/page
                let finalUrl = response.url || url;
                let gridDoc = doc;
                if (method === 'POST' && response.redirected && savedGridQuery !== '') {
                    const redirUrl = new URL(response.url, window.location.origin);
                    const mergedParams = new URLSearchParams(savedGridQuery);
                    if (redirUrl.searchParams.has('action')) {
                        mergedParams.set('action', redirUrl.searchParams.get('action'));
                    }
                    if (redirUrl.searchParams.has('id')) {
                        mergedParams.set('id', redirUrl.searchParams.get('id'));
                    }
                    finalUrl = redirUrl.pathname + '?' + mergedParams.toString();

                    if (swapGrid) {
                        const gridRes = await fetch(finalUrl, {
                            credentials: 'same-origin',
                            signal: activeController.signal,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        const gridHtml = await gridRes.text();
                        gridDoc = new DOMParser().parseFromString(gridHtml, 'text/html');
                    }
                }

                if (swapGrid) {
                    const curTableWrap = document.querySelector('.grid-card .table-responsive');
                    const newTableWrap = gridDoc.querySelector('.grid-card .table-responsive');
                    if (curTableWrap && newTableWrap) {
                        curTableWrap.replaceWith(document.importNode(newTableWrap, true));
                    }

                    const curPagBar = document.querySelector('.grid-card .crud-pagination-bar');
                    const newPagBar = gridDoc.querySelector('.grid-card .crud-pagination-bar');
                    if (curPagBar && newPagBar) {
                        curPagBar.replaceWith(document.importNode(newPagBar, true));
                    }
                }

                if (swapForm) {
                    const curForm = document.querySelector('.crud-form-card');
                    const newForm = doc.querySelector('.crud-form-card');
                    if (curForm && newForm) {
                        curForm.replaceWith(document.importNode(newForm, true));
                        if (typeof window.initCrudPageBindings === 'function') {
                            window.initCrudPageBindings();
                        }
                    }
                }

                if (finalUrl && window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', finalUrl);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('AJAX CRUD error:', err);
                }
            } finally {
                const g = document.querySelector('.grid-card');
                const f = document.querySelector('.crud-form-card');
                if (g) g.style.opacity = '';
                if (f) f.style.opacity = '';
            }
        }

        function buildGetUrl(form) {
            const action = form.getAttribute('action') || window.location.pathname;
            const params = new URLSearchParams();
            const fd = new FormData(form);
            for (const [k, v] of fd.entries()) {
                const val = String(v).trim();
                if (val === '' && (k === 'search' || k === 'image_number')) continue;
                if ((k === 'base_model_id' || k === 'model_type_id' || k === 'style_id' || k === 'model_id') && val === '0') continue;
                if (k === 'favorite' && val === '') continue;
                params.set(k, val);
            }
            const qs = params.toString();
            return qs ? `${action}?${qs}` : action;
        }

        // Delegated clicks for sortable headers, rows, pagination buttons, and + New
        splitLayout.addEventListener('click', (e) => {
            const target = e.target.closest('[data-href]');
            if (!target) return;
            if (target.disabled) return;

            e.preventDefault();
            const url = target.getAttribute('data-href');
            if (!url) return;

            if (target.matches('tr.crud-row-clickable')) {
                document.querySelectorAll('#models-tbody tr, .grid-card tbody tr').forEach(r => r.classList.remove('is-selected'));
                target.classList.add('is-selected');
                ajaxCrudRequest(url, { swapForm: true, swapGrid: false });
            } else if (target.closest('.crud-form-card')) {
                document.querySelectorAll('.grid-card tbody tr').forEach(r => r.classList.remove('is-selected'));
                ajaxCrudRequest(url, { swapForm: true, swapGrid: false });
            } else {
                ajaxCrudRequest(url, { swapForm: false, swapGrid: true });
            }
        });

        // Debounced filter input (never swaps toolbar so focus & cursor stay intact)
        splitLayout.addEventListener('input', (e) => {
            if (e.target && (e.target.id === 'grid-filter-name' || e.target.dataset.ajaxFilter === 'true')) {
                const form = e.target.closest('form');
                if (!form) return;
                clearTimeout(filterDebounce);
                filterDebounce = setTimeout(() => {
                    ajaxCrudRequest(buildGetUrl(form), { swapForm: false, swapGrid: true });
                }, 320);
            }
        });

        // Auto-submit dropdowns in toolbar
        splitLayout.addEventListener('change', (e) => {
            const sel = e.target.closest('select[data-auto-submit="true"]');
            if (!sel) return;
            const form = sel.closest('form');
            if (!form) return;
            ajaxCrudRequest(buildGetUrl(form), { swapForm: false, swapGrid: true });
        });

        // Form submissions (GET filter/jump + POST create/update/delete)
        splitLayout.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const form = e.target.closest('form');
            if (!form) return;

            e.preventDefault();
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') {
                ajaxCrudRequest(buildGetUrl(form), { swapForm: false, swapGrid: true });
            } else {
                const action = form.getAttribute('action') || window.location.pathname;
                ajaxCrudRequest(action, {
                    method: 'POST',
                    body: new FormData(form),
                    swapForm: true,
                    swapGrid: true,
                });
            }
        });
    }
});
