<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | {{ config('brand.name') }}</title>
    @include('admin._brand-head')

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        :root {
            color-scheme: light;
            --brand-orange: var(--accent);
            --brand-orange-dark: var(--accent-hover);
            --ink: var(--text-primary);
            --muted: var(--text-secondary);
            --line: var(--border);
            --surface: var(--bg-surface);
            --page: var(--bg-app);
        }

        body {
            min-height: 100vh;
            background: var(--page);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .admin-navbar {
            min-height: 72px;
            background: var(--brand-orange);
            box-shadow: 0 3px 14px rgba(124, 45, 18, 0.14);
        }

        .navbar-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .navbar-brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            margin: 0;
            color: white !important;
            font-size: 1.05rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .brand-mark {
            display: inline-grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.16);
        }

        .brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .orders-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            font-size: 0.92rem;
            font-weight: 600;
            text-decoration: none;
            transition: opacity 160ms ease;
        }

        .orders-nav-link:hover {
            color: white;
            opacity: 0.82;
        }

        .orders-nav-link svg {
            width: 18px;
            height: 18px;
        }

        .logout-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 13px;
            border: 1px solid rgba(255, 255, 255, 0.62);
            border-radius: 9px;
            background: transparent;
            color: white;
            font-size: 0.9rem;
            font-weight: 600;
            transition: background-color 160ms ease, color 160ms ease;
        }

        .logout-btn:hover {
            background: white;
            color: var(--brand-orange-dark);
        }

        .logout-btn:focus-visible,
        .orders-nav-link:focus-visible,
        .navbar-brand:focus-visible {
            outline: 3px solid white;
            outline-offset: 3px;
        }

        .feature-action:focus-visible {
            outline: 3px solid var(--brand-orange);
            outline-offset: 3px;
        }

        .logout-btn svg {
            width: 16px;
            height: 16px;
        }

        .dashboard-container {
            max-width: 1160px;
            padding: 52px 20px 72px;
        }

        .dashboard-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 36px;
        }

        .dashboard-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 12px;
            color: var(--brand-orange-dark);
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.12em;
        }

        .eyebrow-mark {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--brand-orange);
            box-shadow: 0 0 0 4px var(--theme-primary-soft);
        }

        .dashboard-heading h1 {
            margin: 0 0 9px;
            color: var(--ink);
            font-size: clamp(1.8rem, 3vw, 2.35rem);
            font-weight: 750;
            letter-spacing: -0.045em;
        }

        .dashboard-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 1rem;
        }

        .orders-shortcut {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            gap: 9px;
            padding: 11px 15px;
            border: 1px solid var(--theme-border);
            border-radius: 10px;
            background: var(--theme-primary-soft);
            color: var(--theme-primary);
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 160ms ease, border-color 160ms ease;
        }

        .orders-shortcut:hover {
            border-color: var(--theme-border);
            background: var(--theme-surface-2);
            color: var(--theme-primary-hover);
        }

        .orders-shortcut svg {
            width: 17px;
            height: 17px;
        }

        .section-heading {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 17px;
        }

        .section-heading h2 {
            margin: 0;
            color: var(--ink);
            font-size: 1.05rem;
            font-weight: 750;
            letter-spacing: -0.015em;
        }

        .section-heading span {
            color: var(--muted);
            font-size: 0.88rem;
        }

        .feature-card {
            display: flex;
            height: 100%;
            min-height: 276px;
            flex-direction: column;
            padding: 26px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--surface);
            box-shadow: 0 5px 18px rgba(16, 24, 40, 0.045);
            transition: transform 180ms ease, border-color 180ms ease, box-shadow 180ms ease;
        }

        .feature-card:hover {
            transform: translateY(-4px);
            border-color: var(--theme-border);
            box-shadow: 0 14px 28px rgba(16, 24, 40, 0.09);
        }

        .feature-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 25px;
        }

        .feature-icon {
            display: inline-grid;
            width: 54px;
            height: 54px;
            place-items: center;
            border: 1px solid var(--theme-border);
            border-radius: 15px;
            background: var(--theme-primary-soft);
            color: var(--theme-primary);
        }

        .feature-icon svg {
            width: 26px;
            height: 26px;
        }

        .kitchen-feature-icon {
            color: var(--theme-primary);
        }

        .feature-label {
            padding: 6px 9px;
            border-radius: 999px;
            background: var(--theme-surface-2);
            color: var(--text-secondary);
            font-size: 0.67rem;
            font-weight: 800;
            letter-spacing: 0.08em;
        }

        .feature-badges {
            display: grid;
            justify-items: end;
            gap: 7px;
        }

        .kitchen-order-count {
            min-width: 62px;
            padding: 6px 10px;
            border: 1px solid var(--theme-border);
            border-radius: 999px;
            background: var(--theme-primary-soft);
            color: var(--theme-primary);
            font-size: 0.75rem;
            font-weight: 850;
            text-align: center;
            white-space: nowrap;
        }

        .feature-card h3 {
            margin: 0 0 8px;
            color: var(--ink);
            font-size: 1.18rem;
            font-weight: 750;
            letter-spacing: -0.02em;
        }

        .feature-card p {
            max-width: 31ch;
            margin: 0;
            color: var(--muted);
            font-size: 0.93rem;
            line-height: 1.65;
        }

        .feature-action {
            display: inline-flex;
            align-items: center;
            align-self: flex-start;
            gap: 9px;
            margin-top: auto;
            padding: 10px 13px;
            border-radius: 9px;
            background: var(--brand-orange);
            color: white;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .feature-action:hover {
            transform: translateY(-1px);
            background: var(--brand-orange-dark);
            color: white;
        }

        .kitchen-feature-action {
            background: var(--accent);
        }

        .feature-action.kitchen-feature-action:hover {
            background: var(--accent-hover);
        }

        .feature-action svg {
            width: 16px;
            height: 16px;
            transition: transform 160ms ease;
        }

        .feature-action:hover svg {
            transform: translateX(2px);
        }

        @media (max-width: 767.98px) {
            .dashboard-container {
                padding-top: 38px;
            }

            .dashboard-heading {
                align-items: flex-start;
                flex-direction: column;
                margin-bottom: 30px;
            }

            .feature-card {
                min-height: 250px;
            }
        }

        @media (max-width: 575.98px) {
            .admin-navbar {
                min-height: 64px;
            }

            .navbar-container {
                gap: 10px;
            }

            .navbar-brand {
                gap: 8px;
                font-size: 0.94rem;
            }

            .brand-mark {
                width: 34px;
                height: 34px;
                border-radius: 10px;
            }

            .navbar-actions {
                gap: 12px;
            }

            .orders-nav-link {
                font-size: 0.84rem;
            }

            .logout-btn {
                padding: 7px 10px;
                font-size: 0.84rem;
            }

            .dashboard-container {
                padding: 34px 16px 48px;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 5px;
            }

            .feature-card {
                min-height: 238px;
                padding: 23px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    @include('admin._sidebar')

    <main class="admin-main container dashboard-container">
        <header class="dashboard-heading">
            <div>
                <div class="dashboard-eyebrow">
                    <span class="eyebrow-mark" aria-hidden="true"></span>
                    RESTAURANT MANAGEMENT
                </div>
                <h1>Welcome back, {{ $adminName }}</h1>
                <p>Manage your menu, categories, and kitchen operations from one place.</p>
            </div>

            <a href="{{ route('admin.kitchen') }}" class="orders-shortcut">
                Open kitchen dashboard
            </a>
        </header>

        <section aria-labelledby="management-heading">
            <div class="section-heading">
                <h2 id="management-heading">Management</h2>
                <span>Choose an area to get started</span>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-xl-4">
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <span class="feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 7h7l2 2h9v10H3z" />
                                    <path d="M3 7V5h7l2 2" />
                                </svg>
                            </span>
                            <span class="feature-label">CATALOG</span>
                        </div>
                        <h3>Categories</h3>
                        <p>Organize your menu with clear food categories. Add, update, or remove categories.</p>
                        <a href="{{ route('admin.categories') }}" class="feature-action">
                            Manage categories
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </a>
                    </article>
                </div>

                <div class="col-md-6 col-xl-4">
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <span class="feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 3v7m4-7v7M6 3v18m12-18v18m0-18c2 2 3 5 3 8h-3" />
                                </svg>
                            </span>
                            <span class="feature-label">CATALOG</span>
                        </div>
                        <h3>Menu items</h3>
                        <p>Keep your restaurant menu up to date with item details, prices, and availability.</p>
                        <a href="{{ route('admin.menu') }}" class="feature-action">
                            Manage menu
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </a>
                    </article>
                </div>

                <div class="col-md-6 col-xl-4">
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <span class="feature-icon kitchen-feature-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 13h12v7H6z" />
                                    <path d="M6 13a4 4 0 0 1-.2-8 5.1 5.1 0 0 1 8.7-1.6A4.4 4.4 0 1 1 18 13" />
                                    <path d="M9 16v1m3-1v1m3-1v1" />
                                </svg>
                            </span>
                            <span class="feature-badges">
                                <span class="feature-label">OPERATIONS</span>
                                <span class="kitchen-order-count" id="kitchen-new-order-count" role="status" aria-live="polite">0 new</span>
                            </span>
                        </div>
                        <h3>Kitchen &amp; Counter</h3>
                        <p>Track live kitchen prep, counter orders, and fulfillment status updates in one place.</p>
                        <a href="{{ route('admin.kitchen') }}" class="feature-action kitchen-feature-action">
                            Open kitchen
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </a>
                    </article>
                </div>
            </div>
        </section>
    </main>
    <script>
        (() => {
            const countBadge = document.getElementById('kitchen-new-order-count');
            const source = new EventSource(@json(route('admin.kitchen.orders.stream', ['count_only' => 1])), { withCredentials: true });

            source.addEventListener('orders.snapshot', (event) => {
                try {
                    const snapshot = JSON.parse(event.data);
                    const count = Number(snapshot.new_order_count);
                    if (!Number.isSafeInteger(count) || count < 0) {
                        throw new Error('Invalid new order count in live snapshot.');
                    }
                    countBadge.textContent = `${count} new`;
                    countBadge.removeAttribute('aria-label');
                } catch (error) {
                    countBadge.textContent = 'Count unavailable';
                    countBadge.setAttribute('aria-label', error.message || 'Live order count unavailable');
                }
            });

            source.onopen = () => {
                countBadge.removeAttribute('aria-label');
            };

            source.onerror = () => {
                countBadge.setAttribute('aria-label', 'Live order count reconnecting');
            };
        })();
    </script>
</body>

</html>
