document.addEventListener('DOMContentLoaded', () => {
    const COLLAPSE_KEY = 'hims.sidebar.collapsed.v2';
    const LEGACY_KEY = 'hims.sidebar.collapsed';
    const MOBILE_QUERY = '(max-width: 900px)';

    const body = document.body;
    const sidebar = document.getElementById('app-sidebar');
    const scrim = document.getElementById('sidebar-scrim');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const mobileToggle = document.querySelector('[data-mobile-nav-toggle], [data-sidebar-mobile-toggle]');
    const mobileMql = window.matchMedia(MOBILE_QUERY);

    const readCollapsed = () => {
        if (localStorage.getItem(COLLAPSE_KEY) === null && localStorage.getItem(LEGACY_KEY) !== null) {
            const legacy = localStorage.getItem(LEGACY_KEY);
            localStorage.setItem(COLLAPSE_KEY, legacy === '1' ? '1' : '0');
        }

        localStorage.removeItem(LEGACY_KEY);
        return localStorage.getItem(COLLAPSE_KEY) === '1';
    };

    const writeCollapsed = (collapsed) => {
        localStorage.setItem(COLLAPSE_KEY, collapsed ? '1' : '0');
    };

    const closeMobileNav = () => {
        body.classList.remove('nav-open');
        if (scrim) scrim.hidden = true;
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
    };

    const applySidebarState = () => {
        if (!sidebar) return;

        if (mobileMql.matches) {
            body.classList.remove('sidebar-collapsed');
            if (sidebarToggle) {
                sidebarToggle.setAttribute('aria-expanded', 'true');
                sidebarToggle.setAttribute('title', 'Navigation is always expanded in the drawer');
            }
            return;
        }

        const collapsed = readCollapsed();
        body.classList.toggle('sidebar-collapsed', collapsed);
        closeMobileNav();

        if (sidebarToggle) {
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            sidebarToggle.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        }
    };

    applySidebarState();

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            if (mobileMql.matches) return;

            const collapsed = !body.classList.contains('sidebar-collapsed');
            body.classList.toggle('sidebar-collapsed', collapsed);
            writeCollapsed(collapsed);
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            sidebarToggle.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        });
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', () => {
            const open = !body.classList.contains('nav-open');
            body.classList.toggle('nav-open', open);
            if (scrim) scrim.hidden = !open;
            mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    if (scrim) {
        scrim.addEventListener('click', closeMobileNav);
    }

    document.querySelectorAll('.sidebar .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileMql.matches) closeMobileNav();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('nav-open')) {
            closeMobileNav();
        }
    });

    if (typeof mobileMql.addEventListener === 'function') {
        mobileMql.addEventListener('change', applySidebarState);
    } else if (typeof mobileMql.addListener === 'function') {
        mobileMql.addListener(applySidebarState);
    }

    // Shared confirmation dialog: forms/links with data-confirm ask first.
    const confirmDialog = document.createElement('dialog');
    confirmDialog.className = 'modal modal-small';
    confirmDialog.setAttribute('aria-labelledby', 'hims-confirm-title');
    confirmDialog.setAttribute('aria-describedby', 'hims-confirm-message');
    confirmDialog.innerHTML = `
        <div class="modal-body">
            <div class="modal-header">
                <div class="confirm-heading">
                    <span class="confirm-icon" id="hims-confirm-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
                    <h2 id="hims-confirm-title"></h2>
                </div>
            </div>
            <p class="dialog-text" id="hims-confirm-message"></p>
            <div class="modal-actions">
                <button type="button" class="secondary-button" data-confirm-cancel>Cancel</button>
                <button type="button" class="primary-button" data-confirm-ok>Confirm</button>
            </div>
        </div>`;
    document.body.append(confirmDialog);

    const confirmTitle = confirmDialog.querySelector('#hims-confirm-title');
    const confirmMessage = confirmDialog.querySelector('#hims-confirm-message');
    const confirmIcon = confirmDialog.querySelector('#hims-confirm-icon');
    const confirmOk = confirmDialog.querySelector('[data-confirm-ok]');
    const confirmCancel = confirmDialog.querySelector('[data-confirm-cancel]');
    let confirmResolve = null;
    let confirmFocus = null;

    const finishConfirm = (value) => {
        if (!confirmResolve) return;
        const resolve = confirmResolve;
        confirmResolve = null;
        confirmDialog.close();
        if (confirmFocus && typeof confirmFocus.focus === 'function') confirmFocus.focus();
        resolve(value);
    };

    const askConfirm = ({ title, message = '', confirmLabel = 'Confirm', danger = false, focus = null }) => {
        if (confirmResolve) finishConfirm(false);
        confirmFocus = focus || document.activeElement;
        confirmTitle.textContent = title;
        confirmMessage.textContent = message;
        confirmMessage.hidden = message === '';
        confirmOk.textContent = confirmLabel;
        confirmOk.className = danger ? 'danger-button' : 'primary-button';
        confirmIcon.classList.toggle('danger', danger);
        confirmIcon.innerHTML = `<i class="bi ${danger ? 'bi-trash3' : 'bi-box-arrow-left'}"></i>`;
        confirmDialog.showModal();
        confirmCancel.focus();
        return new Promise((resolve) => { confirmResolve = resolve; });
    };

    confirmCancel.addEventListener('click', () => finishConfirm(false));
    confirmOk.addEventListener('click', () => finishConfirm(true));
    confirmDialog.addEventListener('cancel', (event) => { event.preventDefault(); finishConfirm(false); });
    confirmDialog.addEventListener('click', (event) => { if (event.target === confirmDialog) finishConfirm(false); });
    confirmDialog.addEventListener('close', () => finishConfirm(false));

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm]') || event.defaultPrevented) return;
        if (form.dataset.confirmBypass === 'true') {
            delete form.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        const ok = await askConfirm({
            title: form.dataset.confirm,
            message: form.dataset.confirmMessage || '',
            confirmLabel: form.dataset.confirmLabel || 'Confirm',
            danger: form.dataset.confirmDanger === 'true',
            focus: form.querySelector('button[type="submit"], button:not([type])')
        });
        if (!ok) return;

        form.dataset.confirmBypass = 'true';
        form.requestSubmit();
    });

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-confirm]');
        if (!link || event.defaultPrevented || event.button !== 0) return;

        event.preventDefault();
        const ok = await askConfirm({
            title: link.dataset.confirm,
            message: link.dataset.confirmMessage || '',
            confirmLabel: link.dataset.confirmLabel || 'Continue',
            danger: link.dataset.confirmDanger === 'true',
            focus: link
        });
        if (ok) window.location.href = link.href;
    });

});
