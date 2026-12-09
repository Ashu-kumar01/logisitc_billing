<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 18px; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 10px; margin-bottom: 14px; }
        .row-table { width: 100%; border-collapse: collapse; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 12px; }
        .items-table th { background: #e2e8f0; text-align: left; padding: 6px; font-size: 10px; border: 1px solid #cbd5e1; }
        .items-table td { padding: 6px; border: 1px solid #cbd5e1; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #64748b; }
        .badge { display: inline-block; background: #2563eb; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 10px; }
        .footer { margin-top: 24px; border-top: 1px solid #cbd5e1; padding-top: 10px; font-size: 9.5px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="row-table">
            <tr>
                <td style="width:65%;">
                    <div style="font-size:16px;font-weight:bold;color:#1d4ed8;">{{ $company['company_name'] }}</div>
                    <div class="muted">{{ $company['company_address'] }}</div>
                    <div class="muted">Phone: {{ $company['company_phone'] }} {{ $company['company_email'] ? '| '.$company['company_email'] : '' }}</div>
                    @if(!empty($company['company_gstin']))
                        <div class="bold">GSTIN: {{ $company['company_gstin'] }}</div>
                    @endif
                </td>
                <td class="text-right" style="vertical-align:top;">
                    <div class="badge">{{ strtoupper(str_replace('_', ' ', $receipt->receipt_type)) }}</div>
                    <div class="bold" style="margin-top:6px;">Receipt No: {{ $receipt->receipt_number }}</div>
                    <div class="muted">Date: {{ $receipt->issued_at?->format('d M Y, H:i') }}</div>
                    @if($receipt->reprint_count > 1)
                        <div style="color:#b45309;font-weight:bold;">REPRINT #{{ $receipt->reprint_count }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="row-table" style="margin-bottom:14px;">
        <tr>
            <td class="box" style="width:48%; vertical-align:top;">
                <div class="bold muted" style="font-size:9px;text-transform:uppercase;">Vendor / Consignor</div>
                <div class="bold">{{ $receipt->vendor?->vendor_name }}</div>
                <div>Mobile: {{ $receipt->booking?->vendor_mobile ?? $receipt->vendor?->mobile }}</div>
                <div>{{ $receipt->vendor?->full_address }}</div>
            </td>
            <td style="width:4%;"></td>
            <td class="box" style="width:48%; vertical-align:top;">
                <div class="bold muted" style="font-size:9px;text-transform:uppercase;">Booking Details</div>
                @if($receipt->booking)
                    <div><span class="bold">Booking #:</span> {{ $receipt->booking->booking_number }}</div>
                    <div><span class="bold">Booking Date:</span> {{ $receipt->booking->booking_date->format('d M Y') }}</div>
                    <div><span class="bold">Pickup:</span> {{ $receipt->booking->pickupCity?->name }} — {{ $receipt->booking->pickup_address }}</div>
                @elseif($receipt->bookingPayment)
                    <div><span class="bold">Payment Mode:</span> {{ strtoupper($receipt->bookingPayment->payment_mode) }}</div>
                    <div><span class="bold">Ref:</span> {{ $receipt->bookingPayment->transaction_reference ?? '—' }}</div>
                @endif
            </td>
        </tr>
    </table>

    @if($receipt->booking)
        @foreach($receipt->booking->destinations as $idx => $dest)
            <div class="bold" style="background:#f1f5f9;padding:5px 8px;border:1px solid #cbd5e1;border-bottom:none;">
                Destination #{{ $idx + 1 }}: {{ $dest->destinationCity?->name }} | Receiver: {{ $dest->receiver_name }} ({{ $dest->receiver_mobile }}) | {{ $dest->destination_address }}
            </div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-right">Qty</th>
                        <th>Rate Type</th>
                        <th class="text-right">Rate (&#8377;)</th>
                        <th class="text-right">Total (&#8377;)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dest->items as $item)
                        <tr>
                            <td>{{ $item->product?->product_name }} ({{ $item->unit?->short_code }})</td>
                            <td class="text-right">{{ number_format((float) $item->quantity, 2) }}</td>
                            <td>{{ str_replace('_', ' ', $item->vendor_rate_type) }}</td>
                            <td class="text-right">&#8377;{{ number_format((float) $item->vendor_rate_amount, 2) }}</td>
                            <td class="text-right bold">&#8377;{{ number_format((float) $item->vendor_charge, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <table class="row-table" style="margin-top:8px;">
            <tr>
                <td style="width:55%;"></td>
                <td style="width:45%;">
                    <table class="items-table">
                        <tr><td>Freight Subtotal</td><td class="text-right">&#8377;{{ number_format((float) $receipt->booking->subtotal_vendor_charges, 2) }}</td></tr>
                        @if(bccomp((string) $receipt->booking->extra_charges, '0', 2) > 0)
                            <tr><td>Extra Charges</td><td class="text-right">&#8377;{{ number_format((float) $receipt->booking->extra_charges, 2) }}</td></tr>
                        @endif
                        @if(bccomp((string) $receipt->booking->tax_amount, '0', 2) > 0)
                            <tr><td>Tax / GST</td><td class="text-right">&#8377;{{ number_format((float) $receipt->booking->tax_amount, 2) }}</td></tr>
                        @endif
                        <tr class="bold"><td>Total Charges</td><td class="text-right">&#8377;{{ number_format((float) $receipt->booking->total_vendor_amount, 2) }}</td></tr>
                        <tr><td>Amount Received</td><td class="text-right">&#8377;{{ number_format((float) $receipt->booking->paid_amount, 2) }}</td></tr>
                        <tr class="bold"><td>Balance Due</td><td class="text-right">&#8377;{{ number_format((float) $receipt->booking->balance_amount, 2) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    @elseif($receipt->bookingPayment)
        <div class="box" style="margin:12px 0;">
            <span class="bold">Amount {{ $receipt->bookingPayment->transaction_type === 'refund' ? 'Refunded' : 'Received' }}:</span>
            &#8377;{{ number_format((float) $receipt->bookingPayment->amount, 2) }}
        </div>
    @endif

    <div class="footer">
        <table class="row-table">
            <tr>
                <td style="width:65%; vertical-align:top;">
                    <div class="bold">Terms &amp; Conditions:</div>
                    <div class="muted">{{ $company['booking_terms'] }}</div>
                </td>
                <td style="width:35%; text-align:right; vertical-align:bottom;">
                    <div style="margin-top:26px;border-top:1px solid #94a3b8;padding-top:4px;" class="bold">
                        {{ $company['authorized_signatory'] }}
                    </div>
                    <div class="muted">{{ $company['company_name'] }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
