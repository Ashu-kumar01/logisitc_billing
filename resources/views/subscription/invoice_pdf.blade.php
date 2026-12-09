<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Subscription Invoice {{ $payment->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
        table { width: 100%; border-collapse: collapse; }
        .hdr { border-bottom: 2px solid #2563eb; padding-bottom: 10px; margin-bottom: 15px; }
        .items th, .items td { border: 1px solid #cbd5e1; padding: 7px; }
        .items th { background: #e2e8f0; text-align: left; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="hdr">
        <table>
            <tr>
                <td>
                    <div style="font-size:16px;font-weight:bold;color:#1d4ed8;">Logistics &amp; Transport SaaS ERP</div>
                    <div>Subscription Billing &amp; Licensing</div>
                </td>
                <td class="text-right">
                    <div style="font-size:14px;font-weight:bold;">SUBSCRIPTION INVOICE</div>
                    <div class="bold">{{ $payment->invoice_number }}</div>
                    <div>Date: {{ ($payment->paid_at ?? $payment->created_at)?->format('d M Y') }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div style="margin-bottom:14px;">
        <div class="bold">Billed To:</div>
        <div>{{ $payment->company->name }} ({{ $payment->company->company_code }})</div>
        <div>{{ $payment->company->email }} | {{ $payment->company->mobile }}</div>
        @if($payment->company->gst_number)<div>GSTIN: {{ $payment->company->gst_number }}</div>@endif
    </div>
    <table class="items">
        <thead><tr><th>Plan / Description</th><th>Gateway Order</th><th>Payment ID</th><th class="text-right">Amount (&#8377;)</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $payment->plan->name }} ({{ $payment->plan->validity_label }})</td>
                <td>{{ $payment->gateway_order_id }}</td>
                <td>{{ $payment->gateway_payment_id ?? '—' }}</td>
                <td class="text-right">&#8377;{{ number_format((float) $payment->subtotal, 2) }}</td>
            </tr>
            @if(bccomp((string) $payment->discount_amount, '0', 2) > 0)
            <tr>
                <td colspan="3">Offer / Coupon Discount {{ $payment->offer ? '('.$payment->offer->name.')' : '' }}</td>
                <td class="text-right">- &#8377;{{ number_format((float) $payment->discount_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="bold">
                <td colspan="3">Total Paid ({{ strtoupper($payment->status) }})</td>
                <td class="text-right">&#8377;{{ number_format((float) $payment->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
