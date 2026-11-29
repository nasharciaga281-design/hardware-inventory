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
});
