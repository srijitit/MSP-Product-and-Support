<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kitchen &amp; Counter | {{ config('brand.name') }}</title>
    @include('admin._brand-head')
    <style>
        :root {
            color-scheme: light;
            --brand: {{ config('brand.colors.primary') }};
            --brand-dark: {{ config('brand.colors.secondary') }};
            --ink: #172033;
            --muted: #667085;
            --line: #e4e9f0;
            --page: #f3f6fa;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background: var(--page);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        button,
        input {
            font: inherit;
        }

        .kitchen-header {
            display: flex;
            min-height: 76px;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px clamp(16px, 3vw, 40px);
            background: var(--brand);
            color: white;
        }

        .brand-lockup,
        .header-actions,
        .connection-state,
        .kitchen-title,
        .order-top,
        .order-footer {
            display: flex;
            align-items: center;
        }

        .brand-lockup {
            min-width: 0;
            gap: 12px;
        }

        .brand-lockup img {
            width: 48px;
            height: 48px;
            border: 1px solid rgba(255, 255, 255, .6);
            border-radius: 12px;
            background: white;
            object-fit: contain;
        }

        .brand-lockup strong,
        .brand-lockup small {
            display: block;
        }

        .brand-lockup strong {
            font-size: 1rem;
        }

        .brand-lockup small {
            margin-top: 3px;
            color: rgba(255, 255, 255, .82);
            font-size: .82rem;
        }

        .header-actions {
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 10px;
        }

        .header-button {
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            padding: 9px 15px;
            border: 1px solid rgba(255, 255, 255, .72);
            border-radius: 10px;
            background: transparent;
            color: white;
            font-weight: 750;
            text-decoration: none;
            cursor: pointer;
        }

        .header-button:hover,
        .header-button:focus-visible {
            background: white;
            color: var(--brand-dark);
        }

        .header-button:focus-visible,
        .kitchen-tab:focus-visible,
        .order-action:focus-visible,
        .prep-time:focus-visible {
            outline: 3px solid #111827;
            outline-offset: 3px;
        }

        .kitchen-shell {
            width: min(100%, 1720px);
            margin: 0 auto;
            padding: clamp(16px, 2.5vw, 36px);
        }

        .kitchen-title {
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 22px;
        }

        .kitchen-title h1 {
            margin: 0 0 5px;
            font-size: clamp(1.7rem, 3vw, 2.5rem);
            letter-spacing: -.04em;
        }

        .kitchen-title p {
            margin: 0;
            color: var(--muted);
        }

        .connection-state {
            min-height: 44px;
            flex: 0 0 auto;
            gap: 9px;
            padding: 8px 13px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: white;
            color: #475467;
            font-size: .9rem;
            font-weight: 700;
        }

        .connection-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #d97706;
        }

        .connection-state[data-state="live"] .connection-dot {
            background: #16a34a;
        }

        .connection-state[data-state="error"] .connection-dot {
            background: #dc2626;
        }

        .alert-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }

        .alert-tool {
            min-height: 50px;
            padding: 10px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            background: white;
            color: var(--ink);
            font-weight: 800;
            cursor: pointer;
        }

        .alert-tool.primary {
            border-color: var(--brand);
            background: var(--brand);
            color: white;
        }

        .alert-tool:hover:not(:disabled) {
            filter: brightness(.95);
        }

        .alert-tool:disabled {
            cursor: not-allowed;
            opacity: .48;
        }

        .alert-note {
            align-self: center;
            color: var(--muted);
            font-size: .88rem;
        }

        .order-management-tools {
            display: grid;
            gap: 12px;
            margin-bottom: 18px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: white;
        }

        .order-filters,
        .report-tools {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 10px;
        }

        .filter-field {
            display: grid;
            min-width: 150px;
            flex: 1 1 160px;
            gap: 5px;
            color: #344054;
            font-size: .82rem;
            font-weight: 750;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .filter-field.search-field {
            flex-basis: 280px;
        }

        .filter-input {
            width: 100%;
            min-height: 48px;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: white;
            color: var(--ink);
            font-weight: 500;
        }

        .filter-input:focus-visible,
        .tool-button:focus-visible,
        .pagination-button:focus-visible,
        .status-control:focus-visible {
            outline: 3px solid #9e1b22;
            outline-offset: 2px;
        }

        .tool-button,
        .pagination-button {
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            padding: 9px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: white;
            color: var(--ink);
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }

        .tool-button.primary {
            border-color: #a90c20;
            background: #a90c20;
            color: white;
        }

        .tool-button:hover:not(:disabled),
        .pagination-button:hover:not(:disabled) {
            filter: brightness(.95);
        }

        .tool-button:disabled,
        .pagination-button:disabled {
            cursor: not-allowed;
            opacity: .5;
        }

        .result-summary {
            align-self: center;
            color: var(--muted);
            font-size: .9rem;
            font-weight: 700;
        }

        .feedback {
            display: none;
            margin: 0 0 16px;
            padding: 13px 15px;
            border: 1px solid #fecaca;
            border-radius: 10px;
            background: #fef2f2;
            color: #991b1b;
            font-weight: 650;
        }

        .feedback[data-visible="true"] {
            display: block;
        }

        .kitchen-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 5px 3px 12px;
            scrollbar-width: thin;
        }

        .kitchen-tab {
            display: inline-flex;
            min-height: 56px;
            flex: 0 0 auto;
            align-items: center;
            gap: 10px;
            padding: 10px 17px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: white;
            color: #344054;
            font-weight: 800;
            cursor: pointer;
        }

        .kitchen-tab[aria-selected="true"] {
            border-color: var(--brand);
            background: var(--brand);
            color: white;
        }

        .tab-count {
            display: inline-grid;
            min-width: 28px;
            min-height: 28px;
            place-items: center;
            padding: 2px 6px;
            border-radius: 999px;
            background: rgba(15, 23, 42, .08);
            font-size: .85rem;
        }

        .kitchen-tab[aria-selected="true"] .tab-count {
            background: rgba(255, 255, 255, .2);
        }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 360px), 1fr));
            align-items: start;
            gap: 16px;
            padding-top: 8px;
        }

        .order-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: white;
            box-shadow: 0 5px 18px rgba(16, 24, 40, .05);
        }

        .order-top {
            justify-content: space-between;
            gap: 12px;
            padding: 17px 18px;
            border-bottom: 1px solid var(--line);
        }

        .order-number {
            font-size: 1.18rem;
            font-weight: 900;
        }

        .order-time {
            margin-top: 4px;
            color: var(--muted);
            font-size: .88rem;
        }

        .status-pill {
            max-width: 48%;
            padding: 7px 10px;
            border-radius: 999px;
            background: #fff7ed;
            color: #9a3412;
            font-size: .75rem;
            font-weight: 850;
            text-align: center;
            text-transform: uppercase;
        }

        .status-pill[data-status="preparing"] {
            background: #fefce8;
            color: #854d0e;
        }

        .status-pill[data-status="out_for_delivery"] {
            background: #ecfeff;
            color: #155e75;
        }

        .status-pill[data-status="completed"],
        .status-pill[data-status="delivered"] {
            background: #ecfdf5;
            color: #166534;
        }

        .status-pill[data-status="cancelled"] {
            background: #fef2f2;
            color: #991b1b;
        }

        .order-body {
            padding: 16px 18px 18px;
        }

        .order-meta {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 8px 14px;
            margin-bottom: 14px;
            color: #475467;
        }

        .order-meta strong,
        .order-total {
            color: var(--ink);
        }

        .order-total {
            font-size: 1.05rem;
            font-weight: 900;
        }

        .item-list {
            display: grid;
            gap: 10px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .item-row {
            padding: 11px 12px;
            border-radius: 10px;
            background: #f8fafc;
        }

        .item-name {
            font-size: 1rem;
            font-weight: 800;
        }

        .item-quantity {
            float: right;
            font-weight: 900;
        }

        .item-note,
        .order-note,
        .delivery-address,
        .customer-contact,
        .payment-details,
        .item-price,
        .gst-breakdown {
            margin-top: 7px;
            color: #475467;
            font-size: .9rem;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .order-note,
        .delivery-address,
        .payment-details,
        .payment-warning {
            margin-top: 12px;
            padding: 11px 12px;
            border-radius: 10px;
            background: #f1f5f9;
        }

        .customer-contact a {
            color: #9e1b22;
            font-weight: 700;
        }

        .payment-warning {
            background: #fff7ed;
            color: #9a3412;
            font-weight: 750;
        }

        .order-footer {
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 15px;
        }

        .status-form {
            display: flex;
            flex: 1 1 100%;
            flex-wrap: wrap;
            gap: 8px;
        }

        .status-control {
            min-width: 180px;
            min-height: 50px;
            flex: 1 1 180px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: white;
        }

        .order-tax-table {
            width: 100%;
            margin-top: 12px;
            border-collapse: collapse;
            font-size: .86rem;
        }

        .order-tax-table th,
        .order-tax-table td {
            padding: 7px 8px;
            border-bottom: 1px solid var(--line);
            text-align: right;
        }

        .order-tax-table th:first-child,
        .order-tax-table td:first-child {
            text-align: left;
        }

        .prep-time {
            width: 104px;
            min-height: 50px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }

        .order-action {
            min-height: 50px;
            flex: 1 1 132px;
            padding: 9px 13px;
            border: 0;
            border-radius: 10px;
            background: var(--brand);
            color: white;
            font-weight: 850;
            cursor: pointer;
        }

        .order-action.secondary {
            border: 1px solid #cbd5e1;
            background: white;
            color: #344054;
        }

        .order-action.danger {
            border: 1px solid #fecaca;
            background: #fff;
            color: #b91c1c;
        }

        .order-action:disabled {
            cursor: wait;
            opacity: .6;
        }

        .empty-state {
            grid-column: 1 / -1;
            padding: clamp(28px, 6vw, 72px) 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 16px;
            background: rgba(255, 255, 255, .72);
            color: var(--muted);
            font-size: 1.05rem;
            text-align: center;
        }

        .pagination-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 18px;
        }

        .print-header {
            display: none;
        }

        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body[data-print-size="thermal"] {
                width: 74mm;
                margin: 0 auto;
                font-size: 10px;
            }

            @page thermal {
                size: 80mm auto;
                margin: 3mm;
            }

            body[data-print-size="thermal"] {
                page: thermal;
            }

            .kitchen-header,
            .kitchen-title,
            .alert-tools,
            .order-management-tools,
            .kitchen-tabs,
            .feedback,
            .pagination-controls,
            .order-footer,
            .payment-warning,
            .connection-state {
                display: none !important;
            }

            .kitchen-shell {
                width: 100%;
                padding: 0;
            }

            .orders-grid {
                display: block;
            }

            .order-card {
                margin: 0 0 12px;
                break-inside: avoid;
                box-shadow: none;
            }

            .print-header {
                display: flex;
                align-items: center;
                gap: 14px;
                margin-bottom: 18px;
                padding-bottom: 12px;
                border-bottom: 2px solid var(--brand);
            }

            .print-header img {
                width: 70px;
                height: 70px;
                object-fit: contain;
            }

            .print-header h1,
            .print-header p {
                margin: 0 0 3px;
            }

            .order-items-table {
                width: 100%;
                border-collapse: collapse;
            }

            .order-items-table th,
            .order-items-table td {
                padding: 5px;
                border-bottom: 1px solid #cbd5e1;
                text-align: left;
            }

            body[data-print-size="thermal"] .print-header {
                display: block;
                text-align: center;
            }

            body[data-print-size="thermal"] .print-header img {
                display: none;
            }

            body[data-print-size="thermal"] .order-card {
                border: 0;
                border-bottom: 1px dashed #777;
                border-radius: 0;
            }
        }

        @media (max-width: 680px) {
            .kitchen-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .header-actions {
                width: 100%;
                justify-content: stretch;
            }

            .header-button {
                flex: 1;
            }

            .kitchen-title {
                align-items: flex-start;
                flex-direction: column;
            }

            .connection-state {
                align-self: flex-start;
            }
        }

        @media (orientation: landscape) and (min-width: 900px) {
            .kitchen-shell {
                padding-top: 22px;
            }

            .orders-grid {
                grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>
    <header class="print-header">
        <img src="{{ asset(config('brand.assets.logo')) }}" alt="">
        <div>
            <h1>{{ config('brand.name') }}</h1>
            @if($brandSettings->display_phone)
                <p>Phone: {{ $brandSettings->display_phone }}</p>
            @endif
            @if($brandSettings->support_email)
                <p>Email: {{ $brandSettings->support_email }}</p>
            @endif
            @if($brandSettings->business_gstin)
                <p>GSTIN: {{ $brandSettings->business_gstin }}</p>
            @endif
        </div>
    </header>

    <header class="kitchen-header">
        <div class="brand-lockup">
            <img src="{{ asset(config('brand.assets.logo')) }}" alt="">
            <span>
                <strong>{{ config('brand.name') }} Kitchen</strong>
                <small>Signed in as {{ $adminName }}</small>
            </span>
        </div>
        <div class="header-actions">
            @if(session('admin_role') === 'owner')
                <a class="header-button" href="{{ route('admin.dashboard') }}">Owner dashboard</a>
            @endif
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="header-button" type="submit">Log out</button>
            </form>
        </div>
    </header>

    <main class="kitchen-shell">
        <section class="kitchen-title" aria-labelledby="kitchen-heading">
            <div>
                <h1 id="kitchen-heading">Kitchen &amp; Counter</h1>
                <p>Incoming orders update automatically. Keep this dashboard open during service.</p>
            </div>
            <div class="connection-state" id="connection-state" data-state="connecting" role="status" aria-live="polite">
                <span class="connection-dot" aria-hidden="true"></span>
                <span id="connection-label">Connecting to live orders…</span>
            </div>
        </section>

        <section class="alert-tools" aria-label="Order sound alert controls">
            <button type="button" class="alert-tool primary" id="sound-toggle" aria-pressed="false">
                Enable sound alerts
            </button>
            <button type="button" class="alert-tool" id="silence-alert" disabled>
                Acknowledge / silence
            </button>
            <span class="alert-note">Tap Enable once, then keep the tablet volume up for continuous new-order alerts.</span>
        </section>

        <section class="order-management-tools" aria-label="Order search, filters, and reporting">
            <form class="order-filters" id="order-filters">
                <label class="filter-field search-field">
                    Search orders
                    <input class="filter-input" id="order-search" type="search" maxlength="100" placeholder="Order ID, customer, phone, address, item">
                </label>
                <label class="filter-field">
                    Status
                    <select class="filter-input" id="status-filter">
                        <option value="">All statuses in selected tab</option>
                        @foreach($statusLabels as $status => $label)
                            <option value="{{ $status }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="filter-field">
                    Sort
                    <select class="filter-input" id="sort-filter">
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                    </select>
                </label>
                <label class="filter-field">
                    Per page
                    <select class="filter-input" id="page-size-filter">
                        <option value="10">10</option>
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </label>
                <button type="button" class="tool-button" id="reset-filters">Reset filters</button>
            </form>
            <div class="report-tools">
                <label class="filter-field" style="flex: 0 1 180px;">
                    Invoice paper
                    <select class="filter-input" id="print-size">
                        <option value="a4">A4</option>
                        <option value="thermal">80 mm thermal</option>
                    </select>
                </label>
                <button type="button" class="tool-button primary" id="print-orders">Print visible orders</button>
                <a class="tool-button" id="export-orders" href="{{ $exportUrl }}">Export CSV</a>
                <span class="result-summary" id="result-summary" aria-live="polite">Loading orders…</span>
            </div>
        </section>

        <div class="feedback" id="feedback" role="alert" data-visible="false"></div>

        <div class="kitchen-tabs" role="tablist" aria-label="Order status">
            <button type="button" class="kitchen-tab" id="tab-new" role="tab" aria-selected="true" aria-controls="orders-panel" data-tab="new">
                New Orders <span class="tab-count" data-count="new">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-preparing" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="preparing">
                Preparing <span class="tab-count" data-count="preparing">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-delivery" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="delivery">
                Out for Delivery <span class="tab-count" data-count="delivery">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-completed" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="completed">
                Completed / Cancelled <span class="tab-count" data-count="completed">0</span>
            </button>
            <button type="button" class="kitchen-tab" id="tab-all" role="tab" aria-selected="false" aria-controls="orders-panel" data-tab="all">
                All Orders <span class="tab-count" data-count="all">0</span>
            </button>
        </div>

        <section class="orders-grid" id="orders-panel" role="tabpanel" aria-labelledby="tab-new" aria-live="polite">
            <div class="empty-state">Loading orders…</div>
        </section>
        <nav class="pagination-controls" aria-label="Order pages">
            <button type="button" class="pagination-button" id="previous-page" disabled>Previous</button>
            <span class="result-summary" id="page-summary" aria-live="polite">Page 1 of 1</span>
            <button type="button" class="pagination-button" id="next-page" disabled>Next</button>
        </nav>
    </main>

    <script>
        (() => {
            const streamUrl = @json($streamUrl);
            const exportUrl = @json($exportUrl);
            const statusUrlTemplate = @json($statusUrl);
            const paymentVerifyUrlTemplate = @json($paymentVerifyUrl);
            const statusLabels = @json($statusLabels);
            const invoiceDetails = @json($invoiceDetails);
            const canVerifyPayments = @json($canVerifyPayments);
            const initialFilters = @json($initialFilters);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const panel = document.getElementById('orders-panel');
            const connection = document.getElementById('connection-state');
            const connectionLabel = document.getElementById('connection-label');
            const feedback = document.getElementById('feedback');
            const soundToggle = document.getElementById('sound-toggle');
            const silenceButton = document.getElementById('silence-alert');
            const tabs = Array.from(document.querySelectorAll('.kitchen-tab'));
            const searchInput = document.getElementById('order-search');
            const statusFilter = document.getElementById('status-filter');
            const sortFilter = document.getElementById('sort-filter');
            const pageSizeFilter = document.getElementById('page-size-filter');
            const resultSummary = document.getElementById('result-summary');
            const pageSummary = document.getElementById('page-summary');
            const previousButton = document.getElementById('previous-page');
            const nextButton = document.getElementById('next-page');
            const exportLink = document.getElementById('export-orders');
            const statusesByTab = {
                new: ['pending', 'pending_payment_verification', 'confirmed'],
                preparing: ['preparing'],
                delivery: ['out_for_delivery'],
                completed: ['delivered', 'completed', 'cancelled'],
                all: Object.keys(statusLabels),
            };
            const filters = {
                tab: initialFilters.tab,
                status: initialFilters.status,
                search: initialFilters.search,
                sort: initialFilters.sort,
                page: Number(initialFilters.page),
                per_page: Number(initialFilters.per_page),
            };

            let currentSnapshot = {
                orders: [],
                counts: {},
                new_order_count: 0,
                new_order_ids: [],
                pagination: { current_page: 1, last_page: 1, per_page: 20, total: 0 },
            };
            let audioContext = null;
            let soundEnabled = false;
            let alertTimer = null;
            let eventSource = null;
            let searchTimer = null;
            let hasReceivedSnapshot = false;
            const knownOrderIds = new Set();
            const alertingOrderIds = new Set();

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                })[character]);
            }

            function setFeedback(message) {
                feedback.textContent = message;
                feedback.dataset.visible = 'true';
            }

            function clearFeedback() {
                feedback.textContent = '';
                feedback.dataset.visible = 'false';
            }

            function formatTime(value) {
                if (!value) {
                    return 'Not recorded';
                }

                const date = new Date(value);
                return Number.isNaN(date.getTime())
                    ? 'Not recorded'
                    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
            }

            function formatMoney(value) {
                return `₹${Number(value || 0).toFixed(2)}`;
            }

            function formatCustomizations(value) {
                if (!value || typeof value !== 'object') {
                    return '';
                }

                const values = [];
                if (value.variant && value.variant.name) {
                    values.push(value.variant.name_bn
                        ? `${value.variant.name} / ${value.variant.name_bn}`
                        : value.variant.name);
                }
                (Array.isArray(value.add_ons) ? value.add_ons : []).forEach((addon) => {
                    if (addon && addon.name) {
                        values.push(addon.name_bn ? `${addon.name} / ${addon.name_bn}` : addon.name);
                    }
                });
                (Array.isArray(value.customizations) ? value.customizations : []).forEach((choice) => {
                    if (!choice) {
                        return;
                    }
                    const selected = choice.option && choice.option.name;
                    const label = choice.name || choice.label;
                    values.push([label, selected].filter(Boolean).join(': '));
                });

                return values.join(' · ');
            }

            function renderItem(item) {
                const customizations = formatCustomizations(item.customizations);
                return `
                    <li class="item-row">
                        <span class="item-name">${escapeHtml(item.name)}</span>
                        ${item.name_bn ? `<span class="item-name-bengali" lang="bn">${escapeHtml(item.name_bn)}</span>` : ''}
                        <span class="item-quantity">× ${escapeHtml(item.quantity)}</span>
                        ${customizations ? `<div class="item-note">${escapeHtml(customizations)}</div>` : ''}
                        ${item.special_instructions ? `<div class="item-note"><strong>Special instructions:</strong> ${escapeHtml(item.special_instructions)}</div>` : ''}
                        <div class="item-price">
                            Unit ${formatMoney(item.price)} · Line ${formatMoney(item.total)}
                            ${item.gst_applicable ? ` · GST ${escapeHtml(item.gst_rate)}%` : ''}
                        </div>
                    </li>
                `;
            }

            function renderStatusOptions(order) {
                return Object.entries(statusLabels).map(([status, label]) => {
                    const isUnsupportedTransition = status === 'pending_payment_verification';
                    const isBlocked = order.payment_mode === 'upi'
                        && order.payment_status !== 'verified'
                        && status !== 'cancelled';
                    const disabled = isUnsupportedTransition || isBlocked;
                    return `<option value="${escapeHtml(status)}" ${order.status === status ? 'selected' : ''} ${disabled ? 'disabled' : ''}>${escapeHtml(label)}</option>`;
                }).join('');
            }

            function renderActions(order) {
                const paymentBlocked = order.payment_mode === 'upi' && order.payment_status !== 'verified';
                const terminal = ['completed', 'delivered', 'cancelled'].includes(order.status);
                const buttons = [];

                if (!terminal && !paymentBlocked) {
                    const nextStatus = {
                        pending: 'preparing',
                        confirmed: 'preparing',
                        preparing: 'out_for_delivery',
                        out_for_delivery: 'completed',
                    }[order.status];
                    if (nextStatus) {
                        const actionLabels = {
                            preparing: 'Accept & start prep',
                            out_for_delivery: 'Mark out for delivery',
                            completed: 'Complete order',
                        };
                        buttons.push(`<button type="button" class="order-action" data-action-status="${nextStatus}">${actionLabels[nextStatus]}</button>`);
                    }
                }

                if (!terminal) {
                    buttons.push('<button type="button" class="order-action danger" data-action-status="cancelled">Cancel order</button>');
                }

                const paymentWarning = paymentBlocked
                    ? '<div class="payment-warning">Verify the UPI payment before starting preparation.</div>'
                    : '';
                const verificationButton = canVerifyPayments && paymentBlocked && order.status !== 'cancelled'
                    ? '<button type="button" class="order-action" data-verify-payment>Verify &amp; confirm payment</button>'
                    : '';
                const statusForm = !paymentBlocked ? `
                    <form class="status-form" data-status-form>
                        <label class="sr-only" for="status-${escapeHtml(order.id)}">Update order status</label>
                        <select class="status-control" id="status-${escapeHtml(order.id)}" name="status">${renderStatusOptions(order)}</select>
                        <button type="submit" class="order-action secondary">Save status</button>
                    </form>
                ` : '';

                return `
                    ${paymentWarning}
                    <div class="order-footer">
                        ${!terminal && !paymentBlocked ? `<input class="prep-time" type="number" min="1" max="180" inputmode="numeric" aria-label="Preparation time in minutes" placeholder="Prep mins" value="${escapeHtml(order.preparation_time || '')}">` : ''}
                        ${buttons.join('')}
                        ${verificationButton}
                        ${statusForm}
                    </div>
                `;
            }

            function renderPayment(order) {
                const modeLabel = order.payment_mode === 'upi' ? 'UPI' : 'Cash / pay on delivery';
                const paymentStatus = order.payment_mode === 'upi'
                    ? (order.payment_status === 'verified' ? 'Verified' : 'Awaiting verification')
                    : 'Not required';
                const paymentDetails = [
                    `<div><strong>Payment:</strong> ${escapeHtml(modeLabel)} — ${escapeHtml(paymentStatus)}</div>`,
                    order.delivery_fee > 0 ? `<div><strong>Delivery fee:</strong> ${formatMoney(order.delivery_fee)}</div>` : '',
                    order.utr ? `<div><strong>Customer UTR:</strong> ${escapeHtml(order.utr)}</div>` : '',
                    order.payment_claimed_at ? `<div><strong>Customer marked paid:</strong> ${escapeHtml(formatTime(order.payment_claimed_at))}</div>` : '',
                    order.payment_verified_at ? `<div><strong>Verified:</strong> ${escapeHtml(formatTime(order.payment_verified_at))}${order.payment_verified_by ? ` by ${escapeHtml(order.payment_verified_by)}` : ''}</div>` : '',
                ].filter(Boolean);

                return `<div class="payment-details">${paymentDetails.join('')}</div>`;
            }

            function renderTaxBreakdown(order) {
                const taxes = Array.isArray(order.gst_breakdown) ? order.gst_breakdown : [];
                if (!taxes.length) {
                    return '';
                }

                return `
                    <table class="order-tax-table">
                        <thead><tr><th>GST included</th><th>Taxable value</th><th>Tax amount</th></tr></thead>
                        <tbody>${taxes.map((tax) => `
                            <tr>
                                <td>${escapeHtml(tax.rate)}%</td>
                                <td>${formatMoney(tax.taxable_amount)}</td>
                                <td>${formatMoney(tax.tax_amount)}</td>
                            </tr>
                        `).join('')}</tbody>
                    </table>
                `;
            }

            function renderOrder(order) {
                const status = order.status_label || statusLabels[order.status] || String(order.status).replaceAll('_', ' ');
                const items = Array.isArray(order.items) ? order.items : [];
                return `
                    <article class="order-card" data-order-id="${escapeHtml(order.id)}">
                        <div class="order-top">
                            <div>
                                <div class="order-number">Order #${escapeHtml(order.id)}</div>
                                <div class="order-time">Placed ${escapeHtml(formatTime(order.created_at))}</div>
                            </div>
                            <span class="status-pill" data-status="${escapeHtml(order.status)}">${escapeHtml(status)}</span>
                        </div>
                        <div class="order-body">
                            <div class="order-meta">
                                <span><strong>${escapeHtml(order.customer_name || 'Customer')}</strong></span>
                                <span class="order-total">${formatMoney(order.total)}</span>
                            </div>
                            <div class="customer-contact">
                                ${order.phone ? `<div><strong>Phone:</strong> <a href="tel:${escapeHtml(order.phone)}">${escapeHtml(order.phone)}</a></div>` : '<div><strong>Phone:</strong> Not provided</div>'}
                                ${order.customer_email ? `<div><strong>Email:</strong> <a href="mailto:${escapeHtml(order.customer_email)}">${escapeHtml(order.customer_email)}</a></div>` : ''}
                            </div>
                            ${renderPayment(order)}
                            <div class="delivery-address"><strong>Delivery / fulfilment address:</strong><br>${escapeHtml(order.delivery_address || 'Not provided')}</div>
                            ${order.notes ? `<div class="order-note"><strong>Customer notes:</strong> ${escapeHtml(order.notes)}</div>` : ''}
                            <ul class="item-list">${items.length ? items.map(renderItem).join('') : '<li class="item-row">No item details available.</li>'}</ul>
                            ${renderTaxBreakdown(order)}
                            ${order.preparation_time ? `<div class="item-note"><strong>Preparation:</strong> ${escapeHtml(order.preparation_time)} minutes</div>` : ''}
                            ${invoiceDetails.footer ? `<div class="item-note invoice-footer-note">${escapeHtml(invoiceDetails.footer)}</div>` : ''}
                            ${renderActions(order)}
                        </div>
                    </article>
                `;
            }

            function statusCount(statuses) {
                return statuses.reduce((count, status) => count + Number(currentSnapshot.counts[status] || 0), 0);
            }

            function updateExportUrl() {
                const url = new URL(exportUrl, window.location.origin);
                Object.entries(filters).forEach(([key, value]) => {
                    if (key !== 'page' && key !== 'per_page' && value !== '') {
                        url.searchParams.set(key, value);
                    }
                });
                exportLink.href = url.toString();
            }

            function render() {
                Object.keys(statusesByTab).forEach((tab) => {
                    const badge = document.querySelector(`[data-count="${tab}"]`);
                    badge.textContent = statusCount(statusesByTab[tab]);
                });

                const visibleOrders = currentSnapshot.orders;
                panel.setAttribute('aria-labelledby', `tab-${filters.tab}`);
                panel.innerHTML = visibleOrders.length
                    ? visibleOrders.map(renderOrder).join('')
                    : `<div class="empty-state">${filters.search || filters.status ? 'No orders match these filters.' : 'No orders in this stage.'}</div>`;

                const pagination = currentSnapshot.pagination;
                resultSummary.textContent = `${pagination.total} matching order${pagination.total === 1 ? '' : 's'}`;
                pageSummary.textContent = `Page ${pagination.current_page} of ${pagination.last_page}`;
                previousButton.disabled = pagination.current_page <= 1;
                nextButton.disabled = pagination.current_page >= pagination.last_page;
                updateExportUrl();
            }

            function playAlertTone() {
                if (!soundEnabled || !audioContext || audioContext.state !== 'running') {
                    return;
                }

                [880, 660].forEach((frequency, index) => {
                    const startAt = audioContext.currentTime + index * 0.28;
                    const oscillator = audioContext.createOscillator();
                    const gain = audioContext.createGain();
                    oscillator.type = 'square';
                    oscillator.frequency.value = frequency;
                    gain.gain.setValueAtTime(0.0001, startAt);
                    gain.gain.exponentialRampToValueAtTime(0.8, startAt + 0.025);
                    gain.gain.exponentialRampToValueAtTime(0.0001, startAt + 0.23);
                    oscillator.connect(gain);
                    gain.connect(audioContext.destination);
                    oscillator.start(startAt);
                    oscillator.stop(startAt + 0.24);
                });
            }

            function syncAlert() {
                const shouldAlert = soundEnabled && alertingOrderIds.size > 0;
                silenceButton.disabled = alertingOrderIds.size === 0;

                if (shouldAlert && !alertTimer) {
                    playAlertTone();
                    alertTimer = window.setInterval(playAlertTone, 1500);
                } else if (!shouldAlert && alertTimer) {
                    window.clearInterval(alertTimer);
                    alertTimer = null;
                }
            }

            function updateSnapshot(snapshot) {
                if (!snapshot || !Array.isArray(snapshot.orders)) {
                    throw new Error('Invalid live order snapshot.');
                }

                currentSnapshot = snapshot;
                if (snapshot.pagination.current_page > snapshot.pagination.last_page) {
                    filters.page = snapshot.pagination.last_page;
                    connectToOrders();
                    return;
                }
                const activeNewIds = new Set((snapshot.new_order_ids || []).map(String));
                activeNewIds.forEach((id) => {
                    if (!hasReceivedSnapshot || !knownOrderIds.has(id)) {
                        alertingOrderIds.add(id);
                    }
                    knownOrderIds.add(id);
                });
                Array.from(alertingOrderIds).forEach((id) => {
                    if (!activeNewIds.has(id)) {
                        alertingOrderIds.delete(id);
                    }
                });

                hasReceivedSnapshot = true;
                connection.dataset.state = 'live';
                connectionLabel.textContent = 'Live order updates';
                render();
                syncAlert();
            }

            function makeStreamUrl() {
                const url = new URL(streamUrl, window.location.origin);
                Object.entries(filters).forEach(([key, value]) => {
                    if (value !== '') {
                        url.searchParams.set(key, value);
                    }
                });
                return url.toString();
            }

            function connectToOrders() {
                if (eventSource) {
                    eventSource.close();
                }

                eventSource = new EventSource(makeStreamUrl(), { withCredentials: true });
                eventSource.addEventListener('orders.snapshot', (event) => {
                    try {
                        updateSnapshot(JSON.parse(event.data));
                        clearFeedback();
                    } catch (error) {
                        connection.dataset.state = 'error';
                        connectionLabel.textContent = 'Could not read live orders';
                        setFeedback(`Live order data could not be read: ${error.message || error}`);
                    }
                });
                eventSource.onopen = () => {
                    connection.dataset.state = 'live';
                    connectionLabel.textContent = 'Live order updates';
                };
                eventSource.onerror = () => {
                    connection.dataset.state = 'connecting';
                    connectionLabel.textContent = 'Reconnecting to live orders…';
                };
            }

            async function postOrderAction(url, payload) {
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'The order action could not be completed.');
                }
                return result;
            }

            async function changeStatus(orderId, status, button) {
                button.disabled = true;
                clearFeedback();
                const card = button.closest('.order-card');
                const prepTime = card.querySelector('.prep-time');
                const payload = { status };
                if (prepTime && prepTime.value) {
                    payload.preparation_time = Number(prepTime.value);
                }

                try {
                    const result = await postOrderAction(
                        statusUrlTemplate.replace('__ORDER__', encodeURIComponent(orderId)),
                        payload
                    );
                    currentSnapshot.orders = currentSnapshot.orders.map((order) => String(order.id) === String(orderId)
                        ? { ...order, status: result.status, status_label: statusLabels[result.status], preparation_time: result.preparation_time }
                        : order);
                    alertingOrderIds.delete(String(orderId));
                    render();
                    syncAlert();
                    connectToOrders();
                } catch (error) {
                    setFeedback(error.message || 'The order status could not be updated. Check the connection and try again.');
                    button.disabled = false;
                }
            }

            async function verifyPayment(orderId, button) {
                button.disabled = true;
                clearFeedback();

                try {
                    await postOrderAction(paymentVerifyUrlTemplate.replace('__ORDER__', encodeURIComponent(orderId)), {});
                    alertingOrderIds.delete(String(orderId));
                    connectToOrders();
                } catch (error) {
                    setFeedback(error.message || 'Payment verification failed. Check the connection and try again.');
                    button.disabled = false;
                }
            }

            function updateFilters(reconnect = true) {
                filters.status = statusFilter.value;
                filters.sort = sortFilter.value;
                filters.per_page = Number(pageSizeFilter.value);
                filters.search = searchInput.value.trim();
                filters.page = 1;
                if (reconnect) {
                    connectToOrders();
                }
                updateExportUrl();
            }

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    filters.tab = tab.dataset.tab;
                    filters.page = 1;
                    statusFilter.value = '';
                    filters.status = '';
                    tabs.forEach((candidate) => {
                        candidate.setAttribute('aria-selected', String(candidate === tab));
                    });
                    connectToOrders();
                });
            });

            statusFilter.addEventListener('change', () => updateFilters());
            sortFilter.addEventListener('change', () => updateFilters());
            pageSizeFilter.addEventListener('change', () => updateFilters());
            searchInput.addEventListener('input', () => {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(() => updateFilters(), 300);
            });

            document.getElementById('reset-filters').addEventListener('click', () => {
                searchInput.value = '';
                statusFilter.value = '';
                sortFilter.value = 'newest';
                pageSizeFilter.value = '20';
                updateFilters();
            });

            previousButton.addEventListener('click', () => {
                filters.page = Math.max(1, currentSnapshot.pagination.current_page - 1);
                connectToOrders();
            });
            nextButton.addEventListener('click', () => {
                filters.page = currentSnapshot.pagination.current_page + 1;
                connectToOrders();
            });

            panel.addEventListener('click', (event) => {
                const button = event.target.closest('[data-action-status], [data-verify-payment]');
                if (!button) {
                    return;
                }

                const orderId = button.closest('.order-card').dataset.orderId;
                if (button.hasAttribute('data-verify-payment')) {
                    verifyPayment(orderId, button);
                } else {
                    changeStatus(orderId, button.dataset.actionStatus, button);
                }
            });

            panel.addEventListener('submit', (event) => {
                const form = event.target.closest('[data-status-form]');
                if (!form) {
                    return;
                }
                event.preventDefault();
                const card = form.closest('.order-card');
                const button = form.querySelector('[type="submit"]');
                changeStatus(card.dataset.orderId, form.elements.status.value, button);
            });

            document.getElementById('print-orders').addEventListener('click', () => {
                document.body.dataset.printSize = document.getElementById('print-size').value;
                window.print();
                window.setTimeout(() => delete document.body.dataset.printSize, 1000);
            });

            soundToggle.addEventListener('click', async () => {
                if (!soundEnabled) {
                    try {
                        audioContext = audioContext || new window.AudioContext();
                        await audioContext.resume();
                        soundEnabled = true;
                        soundToggle.textContent = 'Sound alerts enabled';
                        soundToggle.setAttribute('aria-pressed', 'true');
                        syncAlert();
                    } catch (error) {
                        setFeedback(`Sound could not be enabled: ${error.message || error}`);
                    }
                    return;
                }

                soundEnabled = false;
                soundToggle.textContent = 'Enable sound alerts';
                soundToggle.setAttribute('aria-pressed', 'false');
                syncAlert();
            });

            silenceButton.addEventListener('click', () => {
                alertingOrderIds.clear();
                syncAlert();
            });

            tabs.forEach((tab) => {
                tab.setAttribute('aria-selected', String(tab.dataset.tab === filters.tab));
            });
            searchInput.value = filters.search;
            statusFilter.value = filters.status;
            sortFilter.value = filters.sort;
            pageSizeFilter.value = String(filters.per_page);
            connectToOrders();
        })();
    </script>
</body>

</html>
