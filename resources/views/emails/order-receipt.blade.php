<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order confirmation #{{ $order->id }}</title>
</head>
<body style="margin:0;padding:24px;background:#f6f8fb;color:#172033;font-family:Arial,sans-serif">
    <main style="max-width:640px;margin:0 auto;padding:24px;background:#fff;border:1px solid #e8edf3">
        <header style="padding-bottom:16px;border-bottom:2px solid #B7102E">
            <h1 style="margin:0;color:#B7102E;font-size:22px">{{ $brandName }}</h1>
            @if($brandPhone)<p style="margin:8px 0 0">Phone: {{ $brandPhone }}</p>@endif
            @if($brandEmail)<p style="margin:4px 0 0">Email: {{ $brandEmail }}</p>@endif
            @if($gstin)<p style="margin:4px 0 0">GSTIN: {{ $gstin }}</p>@endif
        </header>

        <h2 style="margin:20px 0 8px">Order #{{ $order->id }} confirmed</h2>
        <p style="margin:0 0 16px">Thank you, {{ $order->customer_name }}. Your order has been received.</p>
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th style="padding:8px;text-align:left;border-bottom:1px solid #e8edf3">Item</th>
                    <th style="padding:8px;text-align:right;border-bottom:1px solid #e8edf3">Qty</th>
                    <th style="padding:8px;text-align:right;border-bottom:1px solid #e8edf3">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td style="padding:8px;border-bottom:1px solid #e8edf3">{{ $item->menu->name ?? 'Deleted item' }}</td>
                        <td style="padding:8px;text-align:right;border-bottom:1px solid #e8edf3">{{ $item->quantity }}</td>
                        <td style="padding:8px;text-align:right;border-bottom:1px solid #e8edf3">₹{{ number_format($item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($order->delivery_fee > 0)
            <p style="margin:12px 0 0;text-align:right">
                Delivery fee: ₹{{ number_format($order->delivery_fee, 2) }}
            </p>
        @endif
        @foreach($gstBreakdown as $tax)
            <p style="margin:8px 0 0;text-align:right">
                GST included @ {{ number_format($tax['rate'], 2) }}%:
                ₹{{ number_format($tax['tax_amount'], 2) }}
            </p>
        @endforeach
        @if($order->payment_mode === 'cash_on_delivery')
            <p style="margin:16px 0 0;padding:12px;border:2px solid #15803d;background:#f0fdf4;color:#14532d;text-align:right;font-size:18px;font-weight:bold">
                Cash to Collect: ₹{{ number_format($order->total, 2) }}
            </p>
        @endif
        <p style="margin:16px 0 0;text-align:right;font-size:18px;font-weight:bold">
            Total: ₹{{ number_format($order->total, 2) }}
        </p>
        @if($invoiceFooterNote)
            <p style="margin:20px 0 0;color:#667085">{{ $invoiceFooterNote }}</p>
        @endif
    </main>
</body>
</html>
