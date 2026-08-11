<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #111; margin: 40px; font-size: 14px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #111; padding-bottom: 16px; }
        .meta { display: flex; justify-content: space-between; gap: 40px; margin: 24px 0; }
        table { width: 100%; border-collapse: collapse; margin: 24px 0; }
        th { text-align: left; font-size: 12px; text-transform: uppercase; color: #555; border-bottom: 1px solid #ccc; padding: 8px; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .totals { margin-left: auto; width: 280px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .grand { font-weight: 700; border-top: 1px solid #111; margin-top: 4px; padding-top: 8px; }
        .footer { margin-top: 40px; font-size: 12px; color: #555; border-top: 1px solid #ccc; padding-top: 12px; }
        .print { margin-bottom: 24px; }
        @media print { .print { display: none; } }
    </style>
</head>
<body>
    <div class="print"><button onclick="window.print()">Print / Save PDF</button> &nbsp;<a href="javascript:history.back()">Back</a></div>

    <div class="header">
        <div>
            <h1 style="margin:0">INVOICE</h1>
            <div style="color:#555;margin-top:4px">{{ config('app.name') }}</div>
        </div>
        <div style="text-align:right">
            <div><strong>{{ $order->order_number }}</strong></div>
            <div>{{ $order->created_at->format('M d, Y') }}</div>
            <div>Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}</div>
        </div>
    </div>

    <div class="meta">
        <div>
            <div style="font-size:12px;color:#555">BILLED TO</div>
            @php $b = $order->billing_address; @endphp
            <div style="margin-top:4px">
                {{ $b['first_name'] ?? '' }} {{ $b['last_name'] ?? '' }}<br>
                {{ $b['address_line_1'] ?? '' }} {{ $b['address_line_2'] ?? '' }}<br>
                {{ $b['city'] ?? '' }}, {{ $b['state'] ?? '' }} {{ $b['postal_code'] ?? '' }}<br>
                {{ $b['country'] ?? '' }}
            </div>
        </div>
        @if ($order->shipping_address)
            @php $s = $order->shipping_address; @endphp
            <div>
                <div style="font-size:12px;color:#555">SHIP TO</div>
                <div style="margin-top:4px">
                    {{ $s['receiver_name'] ?? '' }}<br>
                    {{ $s['address'] ?? '' }}<br>
                    {{ $s['city'] ?? '' }} {{ $s['postal_code'] ?? '' }}<br>
                    {{ $s['country'] ?? '' }}
                </div>
            </div>
        @endif
        <div>
            <div style="font-size:12px;color:#555">PAYMENT</div>
            <div style="margin-top:4px">
                {{ strtoupper($order->payment_method) }}<br>
                {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product</th><th>SKU</th><th style="text-align:right">Qty</th>
                <th style="text-align:right">Unit</th><th style="text-align:right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->sku ?? '—' }}</td>
                    <td style="text-align:right">{{ $item->quantity }}</td>
                    <td style="text-align:right">${{ number_format($item->price, 2) }}</td>
                    <td style="text-align:right">${{ number_format($item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span>${{ number_format($order->subtotal, 2) }}</span></div>
        @if ($order->discount > 0)
            <div><span>Discount</span><span>−${{ number_format($order->discount, 2) }}</span></div>
        @endif
        <div><span>Shipping</span><span>{{ $order->shipping_fee > 0 ? '$' . number_format($order->shipping_fee, 2) : 'Free' }}</span></div>
        @if ($order->tax > 0)
            <div><span>Tax</span><span>${{ number_format($order->tax, 2) }}</span></div>
        @endif
        <div class="grand"><span>Total</span><span>${{ number_format($order->total, 2) }}</span></div>
    </div>

    <div class="footer">Thank you for your order. Questions? Contact us at {{ config('mail.from.address') ?: 'support@example.com' }}.</div>
</body>
</html>
