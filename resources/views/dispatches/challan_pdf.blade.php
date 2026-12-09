<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Dispatch Challan {{ $dispatch->dispatch_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 18px; }
        table { width: 100%; border-collapse: collapse; }
        .hdr { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .items th, .items td { border: 1px solid #cbd5e1; padding: 6px; }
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
                    <div style="font-size:15px;font-weight:bold;">{{ $company['company_name'] }}</div>
                    <div>{{ $company['company_address'] }}</div>
                    <div>Phone: {{ $company['company_phone'] }}</div>
                </td>
                <td class="text-right">
                    <div style="font-size:14px;font-weight:bold;">DISPATCH CHALLAN</div>
                    <div class="bold">{{ $dispatch->dispatch_number }}</div>
                    <div>Date: {{ $dispatch->dispatch_date->format('d M Y') }}</div>
                </td>
            </tr>
        </table>
    </div>
    <table style="margin-bottom:12px;">
        <tr>
            <td style="width:50%;vertical-align:top;">
                <div><span class="bold">Booking #:</span> {{ $dispatch->booking?->booking_number }}</div>
                <div><span class="bold">Vendor:</span> {{ $dispatch->booking?->vendor?->vendor_name }}</div>
                <div><span class="bold">Origin:</span> {{ $dispatch->booking?->pickupCity?->name }}</div>
                <div><span class="bold">Destination:</span> {{ $dispatch->destination?->destinationCity?->name }} — {{ $dispatch->destination?->destination_address }}</div>
                <div><span class="bold">Receiver:</span> {{ $dispatch->destination?->receiver_name }} ({{ $dispatch->destination?->receiver_mobile }})</div>
            </td>
            <td style="width:50%;vertical-align:top;">
                <div><span class="bold">Transporter:</span> {{ $dispatch->transporter?->transporter_name }}</div>
                <div><span class="bold">Vehicle:</span> {{ $dispatch->vehicle?->vehicle_number ?? '—' }}</div>
                <div><span class="bold">Driver:</span> {{ $dispatch->driver_name ?? '—' }} ({{ $dispatch->driver_mobile ?? '—' }})</div>
                <div><span class="bold">LR / Bilty #:</span> {{ $dispatch->lr_number ?? '—' }}</div>
                <div><span class="bold">E-Way Bill:</span> {{ $dispatch->eway_bill_number ?? '—' }}</div>
            </td>
        </tr>
    </table>
    <table class="items">
        <thead>
            <tr><th>Product</th><th>Unit</th><th class="text-right">Dispatched Quantity</th></tr>
        </thead>
        <tbody>
            @foreach($dispatch->items as $item)
                <tr>
                    <td>{{ $item->bookingItem?->product?->product_name }}</td>
                    <td>{{ $item->bookingItem?->unit?->short_code }}</td>
                    <td class="text-right bold">{{ number_format((float) $item->dispatched_quantity, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
