<script>
    (function () {
        /** @typedef {'light'|'dark'|'warm'|'emerald'} AdminTheme */
        /** @type {AdminTheme[]} */
        var themes = ['light', 'dark', 'warm', 'emerald'];

        try {
            var savedTheme = localStorage.getItem('msp-admin-theme');
            if (savedTheme === 'forest') {
                savedTheme = 'emerald';
            }
            var theme = themes.indexOf(savedTheme) >= 0 ? savedTheme : 'light';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.classList.add('msp-admin-theme-ready');
        } catch (error) {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    }());
</script>

<style>
    :root,
    html[data-theme="light"] {
        color-scheme: light;
        --bg-app: #f8f6f4;
        --bg-surface: #ffffff;
        --bg-sidebar: #a90c20;
        --text-primary: #111827;
        --text-secondary: #4b5563;
        --text-muted: #6b7280;
        --accent: #a90c20;
        --accent-hover: #8b091a;
        --border: #e5e7eb;
        --theme-page: var(--bg-app);
        --theme-surface: var(--bg-surface);
        --theme-surface-2: #fff7f5;
        --theme-sidebar: var(--bg-sidebar);
        --theme-sidebar-text: #ffffff;
        --theme-sidebar-hover: rgba(255, 255, 255, 0.16);
        --theme-primary: var(--accent);
        --theme-primary-hover: var(--accent-hover);
        --theme-primary-soft: #fff1f3;
        --theme-button-bg: var(--accent);
        --theme-accent: #d48b32;
        --theme-badge-text: var(--text-primary);
        --theme-text: var(--text-primary);
        --theme-secondary: var(--text-secondary);
        --theme-muted: var(--text-muted);
        --theme-border: var(--border);
        --theme-table-header: #faf5f3;
        --theme-accent-text: #ffffff;
        --theme-success: #166534;
        --theme-success-bg: #ecfdf3;
        --theme-warning: #92400e;
        --theme-warning-bg: #fffbeb;
        --theme-danger: #b42318;
        --theme-danger-bg: #fff1f0;
        --theme-shadow: 0 8px 24px rgba(34, 34, 34, 0.08);
    }

    html[data-theme="dark"] {
        color-scheme: dark;
        --bg-app: #0f141c;
        --bg-surface: #18202c;
        --bg-sidebar: #131923;
        --text-primary: #f8fafc;
        --text-secondary: #cbd5e1;
        --text-muted: #94a3b8;
        --accent: #e11d48;
        --accent-hover: #be123c;
        --border: #2b3648;
        --theme-page: var(--bg-app);
        --theme-surface: var(--bg-surface);
        --theme-surface-2: #202b3b;
        --theme-sidebar: var(--bg-sidebar);
        --theme-sidebar-text: #f8fafc;
        --theme-sidebar-hover: rgba(244, 63, 94, 0.18);
        --theme-primary: var(--accent);
        --theme-primary-hover: var(--accent-hover);
        --theme-primary-soft: #3b1d27;
        --theme-button-bg: var(--accent-hover);
        --theme-accent: #fb7185;
        --theme-badge-text: var(--text-primary);
        --theme-text: var(--text-primary);
        --theme-secondary: var(--text-secondary);
        --theme-muted: var(--text-muted);
        --theme-border: var(--border);
        --theme-table-header: #202b3b;
        --theme-accent-text: #ffffff;
        --theme-success: #86efac;
        --theme-success-bg: #173729;
        --theme-warning: #fcd34d;
        --theme-warning-bg: #45391f;
        --theme-danger: #fca5a5;
        --theme-danger-bg: #4a2328;
        --theme-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
    }

    html[data-theme="warm"] {
        color-scheme: light;
        --bg-app: #fbf6ef;
        --bg-surface: #fffdf9;
        --bg-sidebar: #5c1d16;
        --text-primary: #1f1614;
        --text-secondary: #57453f;
        --text-muted: #7c665f;
        --accent: #b43b2a;
        --accent-hover: #922d1f;
        --border: #eadbc8;
        --theme-page: var(--bg-app);
        --theme-surface: var(--bg-surface);
        --theme-surface-2: #f5eadb;
        --theme-sidebar: var(--bg-sidebar);
        --theme-sidebar-text: #fffaf0;
        --theme-sidebar-hover: rgba(255, 250, 240, 0.16);
        --theme-primary: var(--accent);
        --theme-primary-hover: var(--accent-hover);
        --theme-primary-soft: #f7e3d6;
        --theme-button-bg: var(--accent);
        --theme-accent: #c27a3a;
        --theme-badge-text: var(--text-primary);
        --theme-text: var(--text-primary);
        --theme-secondary: var(--text-secondary);
        --theme-muted: var(--text-muted);
        --theme-border: var(--border);
        --theme-table-header: #f3e8d9;
        --theme-accent-text: #ffffff;
        --theme-success: #315d3a;
        --theme-success-bg: #edf5e8;
        --theme-warning: #805514;
        --theme-warning-bg: #fff5d6;
        --theme-danger: #9e3528;
        --theme-danger-bg: #fdeae5;
        --theme-shadow: 0 8px 24px rgba(74, 52, 38, 0.10);
    }

    html[data-theme="emerald"] {
        color-scheme: dark;
        --bg-app: #0d1b17;
        --bg-surface: #152923;
        --bg-sidebar: #0a1512;
        --text-primary: #ecfdf5;
        --text-secondary: #bbf7d0;
        --text-muted: #86efac;
        --accent: #10b981;
        --accent-hover: #059669;
        --border: #234238;
        --theme-page: var(--bg-app);
        --theme-surface: var(--bg-surface);
        --theme-surface-2: #1c362e;
        --theme-sidebar: var(--bg-sidebar);
        --theme-sidebar-text: #edfdf5;
        --theme-sidebar-hover: rgba(110, 231, 183, 0.16);
        --theme-primary: var(--accent);
        --theme-primary-hover: var(--accent-hover);
        --theme-primary-soft: #1b4034;
        --theme-button-bg: var(--accent);
        --theme-accent: #78c8a5;
        --theme-badge-text: var(--text-primary);
        --theme-text: var(--text-primary);
        --theme-secondary: var(--text-secondary);
        --theme-muted: var(--text-muted);
        --theme-border: var(--border);
        --theme-table-header: #1c362e;
        --theme-accent-text: #001f17;
        --theme-success: #86efac;
        --theme-success-bg: #173729;
        --theme-warning: #fcd34d;
        --theme-warning-bg: #45391f;
        --theme-danger: #fca5a5;
        --theme-danger-bg: #4a2328;
        --theme-shadow: 0 12px 30px rgba(0, 0, 0, 0.26);
    }

    body {
        background: var(--theme-page) !important;
        color: var(--theme-text) !important;
    }

    h1, h2, h3, h4, h5, h6,
    .dashboard-eyebrow,
    .section-heading,
    .section-heading h2,
    .feature-card h3,
    .feature-card p,
    .feature-label,
    .feature-icon,
    .orders-shortcut,
    .orders-shortcut:hover {
        color: var(--theme-text) !important;
    }

    .dashboard-eyebrow,
    .section-heading h2,
    .feature-card h3,
    .page-title,
    .qr-heading h1,
    .settings-card h1 {
        color: var(--text-primary) !important;
    }

    .section-heading span,
    .feature-card p,
    .dashboard-heading p,
    .feature-label {
        color: var(--text-secondary) !important;
    }

    .admin-navbar {
        background: var(--theme-sidebar) !important;
    }

    .admin-navbar .navbar-brand,
    .admin-navbar .orders-nav-link {
        color: var(--theme-sidebar-text) !important;
    }

    .dashboard-eyebrow,
    .feature-icon,
    .kitchen-feature-icon {
        border-color: var(--theme-border) !important;
        background: var(--theme-primary-soft) !important;
        color: var(--theme-primary) !important;
    }

    .dashboard-eyebrow,
    .feature-label,
    .kitchen-order-count,
    .orders-shortcut {
        border-color: var(--theme-border) !important;
        background: var(--theme-primary-soft) !important;
        color: var(--theme-badge-text) !important;
    }

    .feature-card {
        background: var(--theme-surface) !important;
        color: var(--theme-text) !important;
    }

    .feature-icon {
        box-shadow: inset 0 0 0 1px var(--theme-border);
    }

    .feature-action,
    .feature-action:hover,
    .orders-shortcut:hover,
    .admin-navbar .logout-btn:hover {
        background: var(--theme-primary-hover) !important;
        color: var(--theme-accent-text) !important;
    }

    .feature-action {
        background: var(--theme-button-bg) !important;
        color: var(--theme-accent-text) !important;
    }

    .admin-sidebar {
        background: var(--theme-sidebar) !important;
        color: var(--theme-sidebar-text) !important;
    }

    .admin-sidebar-link,
    .admin-sidebar-link:hover,
    .admin-sidebar-link:focus-visible,
    .admin-sidebar-logout {
        color: var(--theme-sidebar-text) !important;
    }

    .admin-sidebar-link:hover,
    .admin-sidebar-link:focus-visible {
        background: var(--theme-sidebar-hover) !important;
    }

    .admin-sidebar-tagline,
    .admin-sidebar-announcement,
    .qr-muted,
    .page-heading p,
    .settings-card p,
    .dashboard-heading p,
    .text-muted,
    .footer-text {
        color: var(--theme-muted) !important;
    }

    .settings-card,
    .qr-card,
    .qr-preview-frame,
    .menu-card,
    .login-card,
    .category-card,
    .feature-card,
    .order-card,
    .stock-drawer,
    .order-management-tools,
    .connection-state,
    .alert-tool,
    .filter-input {
        border-color: var(--theme-border) !important;
        background: var(--theme-surface) !important;
        color: var(--theme-text) !important;
        box-shadow: var(--theme-shadow) !important;
    }

    .form-control,
    .form-select,
    input,
    textarea,
    select {
        border-color: var(--theme-border) !important;
        background: var(--theme-surface) !important;
        color: var(--theme-text) !important;
    }

    .menu-table,
    .category-table,
    .order-items-table,
    .table {
        --bs-table-bg: var(--theme-surface);
        --bs-table-color: var(--theme-text);
        border-color: var(--theme-border) !important;
        color: var(--theme-text) !important;
    }

    .menu-table thead th,
    .category-table thead th,
    .order-items-table th,
    .table thead th {
        border-color: var(--theme-border) !important;
        background: var(--theme-table-header) !important;
        color: var(--theme-text) !important;
    }

    .menu-table td,
    .category-table td,
    .table td,
    .table tbody th {
        border-color: var(--theme-border) !important;
        color: var(--theme-muted) !important;
    }

    .menu-row:hover,
    .category-row:hover,
    .table-hover tbody tr:hover {
        background: var(--theme-surface-2) !important;
        color: var(--theme-text) !important;
    }

    .status-pill,
    .tab-count,
    .badge,
    .stock-toggle,
    .save-button,
    .login-btn,
    .qr-primary-button,
    .add-btn,
    .tool-button.primary,
    .order-action:not(.danger):not(.secondary) {
        border-color: var(--theme-primary) !important;
        background: var(--theme-button-bg) !important;
        color: var(--theme-accent-text) !important;
    }

    .status-pill[data-status="preparing"],
    .badge-warning,
    .status-badge-warning {
        background: var(--theme-warning-bg) !important;
        color: var(--theme-warning) !important;
    }

    .status-pill[data-status="delivered"],
    .status-pill[data-status="completed"],
    .badge-success,
    .status-badge-success {
        background: var(--theme-success-bg) !important;
        color: var(--theme-success) !important;
    }

    .status-pill[data-status="cancelled"],
    .badge-danger,
    .status-badge-danger {
        background: var(--theme-danger-bg) !important;
        color: var(--theme-danger) !important;
    }

    .order-note,
    .delivery-address,
    .payment-details,
    .payment-warning,
    .item-note,
    .stock-row,
    .alert-success {
        border-color: var(--theme-border) !important;
        background: var(--theme-surface-2) !important;
        color: var(--theme-text) !important;
    }

    .msp-theme-switcher {
        position: relative;
        width: 100%;
        margin-top: 14px;
    }

    .msp-theme-button {
        display: flex;
        width: 100%;
        min-height: 44px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 12px;
        border: 1px solid currentColor;
        border-radius: 9px;
        background: transparent;
        color: inherit;
        font-weight: 750;
        cursor: pointer;
    }

    .msp-theme-button:focus-visible,
    .msp-theme-option:focus-visible {
        outline: 3px solid var(--theme-accent);
        outline-offset: 2px;
    }

    .msp-theme-menu {
        position: absolute;
        z-index: 1000;
        right: 0;
        bottom: calc(100% + 8px);
        width: 240px;
        padding: 6px;
        border: 1px solid var(--theme-border);
        border-radius: 12px;
        background: var(--theme-surface);
        box-shadow: var(--theme-shadow);
        color: var(--theme-text);
    }

    .msp-theme-menu[hidden] {
        display: none;
    }

    .msp-theme-option {
        display: flex;
        width: 100%;
        align-items: center;
        gap: 10px;
        padding: 9px 10px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: var(--theme-text);
        font-weight: 700;
        text-align: left;
        cursor: pointer;
    }

    .msp-theme-option:hover,
    .msp-theme-option[aria-checked="true"] {
        background: var(--theme-primary-soft);
    }

    .msp-theme-swatch {
        display: inline-flex;
        width: 36px;
        height: 22px;
        overflow: hidden;
        border: 1px solid var(--theme-border);
        border-radius: 6px;
    }

    .msp-theme-swatch span {
        flex: 1;
    }

    .msp-theme-fixed {
        position: fixed;
        z-index: 1100;
        right: 18px;
        bottom: 18px;
        width: 190px;
        margin: 0;
    }

    .msp-theme-fixed .msp-theme-button {
        background: var(--theme-surface);
        color: var(--theme-text);
        box-shadow: var(--theme-shadow);
    }

    @media (max-width: 900px) {
        .msp-theme-fixed {
            right: 12px;
            bottom: 12px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        /** @typedef {'light'|'dark'|'warm'|'emerald'} AdminTheme */
        /** @type {Record<AdminTheme, {label: string, icon: string, colors: string[]}>} */
        var themeOptions = {
            light: { label: 'Light', icon: '☀', colors: ['#a90c20', '#fffaf8', '#172033'] },
            dark: { label: 'Dark', icon: '◐', colors: ['#111827', '#e11d48', '#f8fafc'] },
            warm: { label: 'Warm', icon: '☕', colors: ['#5c1d16', '#b43b2a', '#fffdf9'] },
            emerald: { label: 'Emerald', icon: '◆', colors: ['#0d1b17', '#10b981', '#ecfdf5'] }
        };

        var currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        var switcher = document.createElement('div');
        switcher.className = 'msp-theme-switcher';
        switcher.setAttribute('data-admin-theme-switcher', 'true');

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'msp-theme-button';
        button.setAttribute('aria-label', 'Choose admin color theme');
        button.setAttribute('aria-haspopup', 'menu');
        button.setAttribute('aria-expanded', 'false');

        var menu = document.createElement('div');
        menu.className = 'msp-theme-menu';
        menu.setAttribute('role', 'menu');
        menu.hidden = true;

        function renderButton() {
            var option = themeOptions[currentTheme];
            button.innerHTML =
                '<span><span aria-hidden="true">' + option.icon + '</span> ' + option.label + ' theme</span>' +
                '<span aria-hidden="true">⌄</span>';
        }

        Object.keys(themeOptions).forEach(function (theme) {
            var option = themeOptions[theme];
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'msp-theme-option';
            item.setAttribute('role', 'menuitemradio');
            item.setAttribute('aria-checked', String(theme === currentTheme));
            item.dataset.theme = theme;
            item.innerHTML =
                '<span class="msp-theme-swatch" aria-hidden="true">' +
                    option.colors.map(function (color) { return '<span style="background:' + color + '"></span>'; }).join('') +
                '</span><span>' + option.label + '</span>';
            item.addEventListener('click', function () {
                currentTheme = theme;
                document.documentElement.setAttribute('data-theme', currentTheme);
                try {
                    localStorage.setItem('msp-admin-theme', currentTheme);
                } catch (error) {}
                menu.querySelectorAll('.msp-theme-option').forEach(function (candidate) {
                    candidate.setAttribute('aria-checked', String(candidate.dataset.theme === currentTheme));
                });
                renderButton();
                menu.hidden = true;
                button.setAttribute('aria-expanded', 'false');
                button.focus();
            });
            menu.appendChild(item);
        });

        button.addEventListener('click', function () {
            menu.hidden = !menu.hidden;
            button.setAttribute('aria-expanded', String(!menu.hidden));
        });

        document.addEventListener('click', function (event) {
            if (!switcher.contains(event.target)) {
                menu.hidden = true;
                button.setAttribute('aria-expanded', 'false');
            }
        });

        switcher.appendChild(button);
        switcher.appendChild(menu);
        renderButton();

        var sidebar = document.querySelector('.admin-sidebar');
        var logoutForm = document.querySelector('.admin-sidebar form');
        if (sidebar && logoutForm) {
            logoutForm.parentNode.insertBefore(switcher, logoutForm);
        } else {
            switcher.classList.add('msp-theme-fixed');
            var kitchenHeader = document.querySelector('.kitchen-header .header-actions');
            if (kitchenHeader) {
                switcher.classList.remove('msp-theme-fixed');
                kitchenHeader.appendChild(switcher);
                switcher.style.width = '190px';
            } else {
                document.body.appendChild(switcher);
            }
        }
    });
</script>
