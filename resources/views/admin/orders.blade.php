<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | {{ config('brand.name') }}</title>
    @include('admin._brand-head')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --brand-orange: {{ config('brand.colors.primary') }};
            --brand-orange-dark: {{ config('brand.colors.secondary') }};
            --ink: #172033;
            --muted: #667085;
            --line: #e8edf3;
            --page: #f6f8fb;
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

        .navbar-brand {
            color: white !important;
            font-size: 1.02rem;
            font-weight: 700;
        }

        .logout-btn {
            padding: 8px 13px;
            border: 1px solid rgba(255, 255, 255, 0.7);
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

        .page-container {
            max-width: 1160px;
            padding: 44px 20px 64px;
        }

        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h1 {
            margin: 0 0 8px;
            color: var(--ink);
            font-size: clamp(1.75rem, 3vw, 2.2rem);
            font-weight: 750;
            letter-spacing: -0.04em;
        }

        .page-heading p {
            margin: 0;
            color: var(--muted);
        }

        .back-btn {
            border-radius: 9px;
            font-weight: 600;
            padding: 9px 13px;
        }

        .order-card {
            margin-bottom: 20px;
            padding: 24px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(16, 24, 40, 0.045);
        }

        .filter-card {
            padding: 22px 24px;
        }

        .form-label {
            color: #344054;
            font-size: 0.88rem;
        }

        .form-select,
        .form-control {
            min-height: 44px;
            border-color: #d7dee8;
            border-radius: 9px;
        }

        .form-select:focus,
        .form-control:focus {
            border-color: #fb923c;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.14);
        }

        .filter-submit,
        .update-status-btn {
            min-height: 44px;
            border: 1px solid var(--brand-orange);
            border-radius: 9px;
            background: var(--brand-orange);
            color: #fff;
            font-weight: 700;
            transition: background-color 160ms ease, border-color 160ms ease;
        }

        .filter-submit:hover,
        .update-status-btn:hover {
            border-color: var(--brand-orange-dark);
            background: var(--brand-orange-dark);
            color: #fff;
        }

        .reset-btn {
            min-height: 44px;
            border-radius: 9px;
        }

        .order-heading {
            gap: 16px;
            padding-bottom: 17px;
            border-bottom: 1px solid var(--line);
        }

        .order-heading h2 {
            margin-bottom: 5px;
            color: var(--ink);
            font-size: 1.15rem;
            font-weight: 750;
        }

        .order-heading small {
            color: var(--muted);
        }

        .status-badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.045em;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff7ed;
            color: #c2410c;
        }

        .status-pending_payment_verification {
            background: #fff7ed;
            color: #9a3412;
        }

        .status-confirmed {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .status-preparing {
            background: #fefce8;
            color: #a16207;
        }

        .status-out_for_delivery {
            background: #f0fdfa;
            color: #0f766e;
        }

        .status-delivered,
        .status-completed {
            background: #ecfdf5;
            color: #166534;
        }

        .status-cancelled {
            background: #fef2f2;
            color: #b91c1c;
        }

        .order-details > div {
            margin-bottom: 8px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #f8fafc;
            color: #344054;
        }

        .order-details strong,
        .order-delivery strong {
            color: var(--ink);
        }

        .order-delivery {
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            color: #475467;
            line-height: 1.6;
        }

        .prep-time {
            border-color: #fed7aa;
            border-radius: 10px;
            background: #fff7ed;
            color: #9a3412;
        }

        .order-status-form {
            padding: 17px;
            border-radius: 12px;
            background: #f8fafc;
        }

        .order-items-table {
            margin: 18px 0 0;
            border-color: var(--line);
            vertical-align: middle;
        }

        .order-items-table thead th {
            padding: 12px 14px;
            border-bottom: 1px solid #fed7aa;
            background: #fff7ed;
            color: #344054;
            font-size: 0.78rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .order-items-table tbody td {
            padding: 12px 14px;
            color: #475467;
        }

        .print-header {
            display: none;
        }

        .print-button {
            border: 1px solid var(--brand-orange);
            border-radius: 9px;
            background: var(--brand-orange);
            color: white;
            font-weight: 700;
            padding: 9px 13px;
        }

        .print-button:hover {
            background: var(--brand-orange-dark);
            color: white;
        }

        .print-size-select {
            min-height: 40px;
            padding: 7px 10px;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: white;
            color: var(--ink);
        }

        .invoice-gst {
            width: min(100%, 420px);
            margin: 14px 0 0 auto;
            border-collapse: collapse;
        }

        .invoice-gst th,
        .invoice-gst td {
            padding: 6px 8px;
            border-bottom: 1px solid var(--line);
            text-align: right;
        }

        .invoice-gst th:first-child,
        .invoice-gst td:first-child {
            text-align: left;
        }

        @media print {
            .admin-navbar,
            .page-heading,
            .filter-card,
            .order-status-form,
            .print-button,
            .print-size-select,
            .back-btn {
                display: none !important;
            }

            body {
                background: white;
            }

            body[data-print-size="thermal"] {
                page: thermal;
                width: 74mm;
                margin: 0 auto;
                font-size: 10px;
            }

            @page {
                size: A4;
                margin: 12mm;
            }

            @page thermal {
                size: 80mm auto;
                margin: 3mm;
            }

            .page-container {
                max-width: none;
                padding: 0;
            }

            .print-header {
                display: flex;
                align-items: center;
                gap: 16px;
                margin-bottom: 18px;
                padding-bottom: 12px;
                border-bottom: 2px solid {{ config('brand.colors.primary') }};
            }

            .print-header img {
                width: 84px;
                height: 84px;
                object-fit: contain;
            }

            .print-header h1 {
                margin: 0;
                color: {{ config('brand.colors.primary') }};
                font-size: 22px;
            }

            .print-header p {
                margin: 3px 0 0;
                color: #333;
            }

            .order-card {
                break-inside: auto;
                box-shadow: none;
                page-break-inside: auto;
                padding: 14px 0;
            }

            .order-card.filter-card {
                display: none !important;
            }

            .order-heading,
            .order-details,
            .order-delivery,
            .order-items-table {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            body[data-print-size="thermal"] .print-header {
                display: block;
                margin-bottom: 12px;
                text-align: center;
            }

            body[data-print-size="thermal"] .print-header img {
                display: none;
            }

            body[data-print-size="thermal"] .print-header h1 {
                font-size: 16px;
            }

            body[data-print-size="thermal"] .order-card {
                border: 0;
                border-bottom: 1px dashed #777;
                border-radius: 0;
                margin: 0;
            }

            body[data-print-size="thermal"] .order-details > div {
                padding: 4px;
                background: white;
            }

            body[data-print-size="thermal"] .table-responsive {
                overflow: visible;
            }

            body[data-print-size="thermal"] .order-items-table th,
            body[data-print-size="thermal"] .order-items-table td {
                padding: 5px 3px;
                font-size: 9px;
                white-space: normal;
            }

            body[data-print-size="thermal"] .invoice-gst {
                width: 100%;
            }

            body[data-print-size="thermal"] .status-badge {
                border: 1px solid #777;
                background: white;
                color: #111;
            }
        }

        @media (max-width: 767.98px) {
            .page-container {
                padding: 34px 16px 48px;
            }

            .order-card {
                padding: 18px;
            }

            .filter-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

    <header class="print-header">
        <img
            src="{{ asset(config('brand.assets.logo')) }}"
            srcset="{{ asset('/images/msp-logo-480.webp') }} 480w, {{ asset('/images/msp-logo-960.webp') }} 960w"
            sizes="84px"
            alt="{{ config('brand.name') }} logo"
            onerror="this.onerror=null;this.src='{{ asset(config('brand.assets.logo')) }}';this.removeAttribute('srcset');"
        >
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

    <nav class="navbar navbar-expand-lg admin-navbar">
        <div class="container">
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">{{ config('brand.name') }} Admin</a>
            <form method="POST" action="{{ route('admin.logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="logout-btn" style="background:none; border:1px solid white; cursor:pointer;">
                    Logout
                </button>
            </form>
        </div>
    </nav>

    <div class="container page-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 page-heading">
            <div>
                <h1>Customer Orders</h1>
                <p class="text-muted mb-0">Manage incoming customer orders.</p>
            </div>
            <div class="d-flex gap-2">
                <select id="print-size" class="print-size-select" aria-label="Invoice paper size">
                    <option value="a4">A4 invoice</option>
                    <option value="thermal">80 mm thermal</option>
                </select>
                <button type="button" class="print-button" onclick="printOrders()">Print / Invoice</button>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-dark back-btn">Back to Dashboard</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="order-card filter-card mb-4">
            <form method="GET" action="{{ route('admin.orders') }}" class="row g-3 align-items-end filter-form">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Filter by status</label>
                    <select name="status" class="form-select">
                        <option value="">All Orders</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="preparing" {{ request('status') === 'preparing' ? 'selected' : '' }}>Preparing</option>
                        <option value="out_for_delivery" {{ request('status') === 'out_for_delivery' ? 'selected' : '' }}>Out for delivery</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed (legacy)</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed (legacy)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Order sort</label>
                    <select name="sort" class="form-select">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn filter-submit w-100">Apply filters</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('admin.orders') }}" class="btn btn-outline-secondary reset-btn w-100">Reset</a>
                </div>
            </form>
        </div>

        @if($orders->isEmpty())
            <div class="order-card text-center text-muted py-5">
                No orders available yet.
            </div>
        @else
            @foreach($orders as $order)
                <div class="order-card">
                    <div class="order-heading d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <div>
                            <h2>Order #{{ $order->id }}</h2>
                            <small class="text-muted">Placed on {{ $order->created_at->format('d M Y, h:i A') }}</small>
                        </div>
                        <span class="status-badge {{ 'status-' . strtolower($order->status) }}">
                            {{ $order->status_label }}
                        </span>
                    </div>

                    @if($order->preparation_time)
                        <div class="alert prep-time mb-3">
                            <strong>Preparation Time:</strong> {{ $order->preparation_time }} minutes
                        </div>
                    @endif

                    <div class="row order-details mb-3">
                        <div class="col-md-4">
                            <strong>Customer:</strong> {{ $order->customer_name }}
                        </div>
                        <div class="col-md-4">
                            <strong>Phone:</strong> {{ $order->phone ?? 'N/A' }}
                        </div>
                        <div class="col-md-4">
                            <strong>Total:</strong> Rs. {{ number_format($order->total, 2) }}
                        </div>
                    </div>

                    @if($order->payment_mode === 'upi')
                        <div class="order-delivery mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <strong>UPI - {{ $order->payment_status === 'verified' ? 'Verified' : 'Awaiting Verification' }}</strong>
                                <span>Delivery fee: Rs. {{ number_format($order->delivery_fee, 2) }}</span>
                            </div>
                            <div class="mt-2">
                                <strong>Customer UTR:</strong> {{ $order->utr ?: 'Not submitted' }}
                            </div>
                            @if($order->payment_claimed_at)
                                <div><strong>Customer marked paid:</strong> {{ $order->payment_claimed_at->format('d M Y, h:i A') }}</div>
                            @endif
                            @if($order->payment_verified_at)
                                <div><strong>Verified:</strong> {{ $order->payment_verified_at->format('d M Y, h:i A') }}
                                    @if($order->paymentVerifiedBy)
                                        by {{ $order->paymentVerifiedBy->name }} (admin #{{ $order->payment_verified_by_admin_id }})
                                    @endif
                                </div>
                            @endif
                            @if($order->payment_status !== 'verified' && $order->status !== 'cancelled')
                                <div class="alert alert-warning mt-3 mb-2">
                                    Check the merchant's bank or UPI transaction records and match the exact amount before confirming. A customer-submitted UTR alone is not proof of payment.
                                </div>
                                <form method="POST" action="{{ route('admin.orders.upi.verify', $order) }}" class="mt-2">
                                    @csrf
                                    <button type="submit" class="btn update-status-btn">Verify &amp; Confirm Payment</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="order-delivery mb-3">
                        <strong>Delivery Address:</strong><br>
                        {{ $order->delivery_address }}
                    </div>

                    @if($order->notes)
                        <div class="mb-3">
                            <strong>Notes:</strong> {{ $order->notes }}
                        </div>
                    @endif

                    @if($order->payment_mode !== 'upi' || $order->payment_status === 'verified')
                    <div class="mb-3">
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="row g-2 align-items-end order-status-form">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Update Status</label>
                                <select name="status" class="form-select">
                                    <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="preparing" {{ $order->status === 'preparing' ? 'selected' : '' }}>Preparing</option>
                                    <option value="out_for_delivery" {{ $order->status === 'out_for_delivery' ? 'selected' : '' }}>Out for delivery</option>
                                    <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    <option value="confirmed" {{ $order->status === 'confirmed' ? 'selected' : '' }}>Confirmed (legacy)</option>
                                    <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>Completed (legacy)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Prep Time (mins)</label>
                                <input type="number" name="preparation_time" min="1" max="180" value="{{ $order->preparation_time ?? '' }}" class="form-control" placeholder="e.g. 25">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn update-status-btn w-100">Save status</button>
                            </div>
                        </form>
                    </div>
                    @endif

                    <div class="table-responsive">
                    <table class="table order-items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>GST</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        {{ $item->menu->name ?? 'Deleted item' }}
                                        @if($item->customizations)
                                            <small class="d-block text-muted">
                                                @if(!empty($item->customizations['variant']['name']))
                                                    {{ $item->customizations['variant']['name'] }}
                                                @endif
                                                @foreach($item->customizations['add_ons'] ?? [] as $addon)
                                                    {{ $addon['name'] }}@if(!$loop->last), @endif
                                                @endforeach
                                                @foreach($item->customizations['customizations'] ?? [] as $choice)
                                                    {{ $choice['name'] }}: {{ $choice['option']['name'] }}
                                                @endforeach
                                            </small>
                                        @endif
                                        @if($item->special_instructions)
                                            <small class="d-block text-muted">Note: {{ $item->special_instructions }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>Rs. {{ number_format($item->price, 2) }}</td>
                                    <td>
                                        @if($item->gst_applicable ?? $item->menu?->gst_applicable)
                                            {{ number_format((float) ($item->gst_rate ?? $item->menu?->gst_rate ?? 0), 2) }}%
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>Rs. {{ number_format($item->total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    @if(!empty($gstBreakdowns[$order->id]))
                        <table class="invoice-gst">
                            <thead>
                                <tr>
                                    <th>GST included</th>
                                    <th>Taxable value</th>
                                    <th>Tax amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($gstBreakdowns[$order->id] as $tax)
                                    <tr>
                                        <td>{{ number_format($tax['rate'], 2) }}%</td>
                                        <td>Rs. {{ number_format($tax['taxable_amount'], 2) }}</td>
                                        <td>Rs. {{ number_format($tax['tax_amount'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    @if($brandSettings->invoice_footer_note)
                        <p class="invoice-footer-note mt-3">{{ $brandSettings->invoice_footer_note }}</p>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

    <script>
        function printOrders() {
            document.body.dataset.printSize = document.getElementById('print-size').value;
            window.print();
            window.setTimeout(() => {
                delete document.body.dataset.printSize;
            }, 1000);
        }
    </script>
</body>

</html>
