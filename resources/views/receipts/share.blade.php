<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $receipt->receipt_number }} — {{ $company['company_name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light py-4">
<div class="container" style="max-width:860px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
            <i class="bi bi-shield-check me-1"></i> Verified Shareable Receipt
        </span>
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i> Print</button>
    </div>

    <div class="erp-card p-4">
        <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h1 class="h4 fw-bold text-primary mb-1">{{ $company['company_name'] }}</h1>
                <div class="small text-muted">{{ $company['company_address'] }}</div>
                <div class="small text-muted">{{ $company['company_phone'] }}</div>
            </div>
            <div class="text-end">
                <div class="badge bg-primary mb-1">{{ strtoupper(str_replace('_', ' ', $receipt->receipt_type)) }}</div>
                <div class="fw-bold">{{ $receipt->receipt_number }}</div>
                <div class="small text-muted">{{ $receipt->issued_at?->format('d M Y') }}</div>
            </div>
        </div>

        <div class="small mb-3">
            <strong>Vendor:</strong> {{ $receipt->vendor?->vendor_name }} ({{ $receipt->booking?->vendor_mobile ?? $receipt->vendor?->mobile }})
        </div>

        @if($receipt->booking)
            @foreach($receipt->booking->destinations as $dest)
                <div class="mb-3">
                    <div class="fw-semibold small mb-1">To {{ $dest->destinationCity?->name }} — {{ $dest->receiver_name }} ({{ $dest->receiver_mobile }})</div>
                    <table class="table table-bordered table-sm small mb-0">
                        <thead><tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Charge</th></tr></thead>
                        <tbody>
                            @foreach($dest->items as $item)
                                <tr>
                                    <td>{{ $item->product?->product_name }}</td>
                                    <td class="text-end">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_code }}</td>
                                    <td class="text-end">₹{{ number_format((float) $item->vendor_rate_amount, 2) }}</td>
                                    <td class="text-end fw-semibold">₹{{ number_format((float) $item->vendor_charge, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <div class="text-end small">
                <div><strong>Total:</strong> ₹{{ number_format((float) $receipt->booking->total_vendor_amount, 2) }}</div>
                <div><strong>Paid:</strong> ₹{{ number_format((float) $receipt->booking->paid_amount, 2) }}</div>
                <div class="text-danger fw-bold">Balance: ₹{{ number_format((float) $receipt->booking->balance_amount, 2) }}</div>
            </div>
        @endif
    </div>
</div>
</body>
</html>
