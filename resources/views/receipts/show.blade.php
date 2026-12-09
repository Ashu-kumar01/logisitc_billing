@extends('layouts.app')
@section('title', $receipt->receipt_number)
@section('page_title', ucwords(str_replace('_', ' ', $receipt->receipt_type)).' — '.$receipt->receipt_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('receipts.index') }}">Receipts</a></li>
    <li class="breadcrumb-item active">{{ $receipt->receipt_number }}</li>
@endsection
@section('page_actions')
    <button type="button" onclick="window.print()" class="btn btn-light border btn-sm"><i class="bi bi-printer me-1"></i> Print</button>
    <a href="{{ route('receipts.pdf', $receipt) }}" class="btn btn-primary btn-sm"><i class="bi bi-file-pdf me-1"></i> Download PDF</a>
    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-success btn-sm"><i class="bi bi-whatsapp me-1"></i> Share on WhatsApp</a>
@endsection

@section('content')
<div class="erp-card p-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h2 class="h4 fw-bold text-primary mb-1">{{ $company['company_name'] }}</h2>
            <div class="small text-muted">{{ $company['company_address'] }}</div>
            <div class="small text-muted">Phone: {{ $company['company_phone'] }} @if($company['company_email']) | Email: {{ $company['company_email'] }} @endif</div>
            @if(!empty($company['company_gstin']))
                <div class="small fw-semibold">GSTIN: {{ $company['company_gstin'] }}</div>
            @endif
        </div>
        <div class="text-end">
            <div class="badge bg-primary fs-6 mb-1">{{ strtoupper(str_replace('_', ' ', $receipt->receipt_type)) }}</div>
            <div class="fw-bold">No: {{ $receipt->receipt_number }}</div>
            <div class="small text-muted">Date: {{ $receipt->issued_at?->format('d M Y, h:i A') }}</div>
            @if($receipt->reprint_count > 0)
                <div class="small text-warning-emphasis fw-semibold">Reprint #{{ $receipt->reprint_count }}</div>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4 small">
        <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 h-100">
                <div class="text-muted fw-bold text-uppercase mb-1">Vendor / Consignor</div>
                <div class="fw-bold fs-6">{{ $receipt->vendor?->vendor_name }}</div>
                <div>Mobile: {{ $receipt->booking?->vendor_mobile ?? $receipt->vendor?->mobile }}</div>
                <div>{{ $receipt->vendor?->full_address }}</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 h-100">
                <div class="text-muted fw-bold text-uppercase mb-1">Booking &amp; Pickup Summary</div>
                @if($receipt->booking)
                    <div><strong>Booking Number:</strong> {{ $receipt->booking->booking_number }}</div>
                    <div><strong>Booking Date:</strong> {{ $receipt->booking->booking_date->format('d M Y') }}</div>
                    <div><strong>Pickup Location:</strong> {{ $receipt->booking->pickupCity?->name }} — {{ $receipt->booking->pickup_address }}</div>
                @elseif($receipt->bookingPayment)
                    <div><strong>Payment Receipt:</strong> {{ $receipt->bookingPayment->receipt_number }}</div>
                    <div><strong>Payment Mode:</strong> {{ strtoupper(str_replace('_', ' ', $receipt->bookingPayment->payment_mode)) }}</div>
                    <div><strong>Reference:</strong> {{ $receipt->bookingPayment->transaction_reference ?? '—' }}</div>
                @endif
            </div>
        </div>
    </div>

    @if($receipt->booking)
        @foreach($receipt->booking->destinations as $idx => $dest)
            <div class="mb-3">
                <div class="fw-bold small bg-light px-3 py-2 border rounded-top">
                    Destination #{{ $idx + 1 }}: {{ $dest->destinationCity?->name }} — Receiver: {{ $dest->receiver_name }} ({{ $dest->receiver_mobile }}) — {{ $dest->destination_address }}
                </div>
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-end">Quantity</th>
                            <th>Rate Type</th>
                            <th class="text-end">Rate (₹)</th>
                            <th class="text-end">Charges (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dest->items as $item)
                            <tr>
                                <td>{{ $item->product?->product_name }} <span class="text-muted small">({{ $item->unit?->short_code }})</span></td>
                                <td class="text-end tabular-nums">{{ number_format((float) $item->quantity, 2) }}</td>
                                <td class="small">{{ str_replace('_', ' ', $item->vendor_rate_type) }}</td>
                                <td class="text-end tabular-nums">₹{{ number_format((float) $item->vendor_rate_amount, 2) }}</td>
                                <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $item->vendor_charge, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        <div class="row justify-content-end mt-3">
            <div class="col-md-5">
                <table class="table table-sm table-borderless">
                    <tr><td class="text-muted">Freight Charges</td><td class="text-end tabular-nums">₹{{ number_format((float) $receipt->booking->subtotal_vendor_charges, 2) }}</td></tr>
                    @if(bccomp((string) $receipt->booking->extra_charges, '0', 2) > 0)
                        <tr><td class="text-muted">Extra Charges</td><td class="text-end tabular-nums">₹{{ number_format((float) $receipt->booking->extra_charges, 2) }}</td></tr>
                    @endif
                    @if(bccomp((string) $receipt->booking->tax_amount, '0', 2) > 0)
                        <tr><td class="text-muted">Tax / GST</td><td class="text-end tabular-nums">₹{{ number_format((float) $receipt->booking->tax_amount, 2) }}</td></tr>
                    @endif
                    <tr class="border-top fw-bold fs-6"><td>Total Charges</td><td class="text-end tabular-nums">₹{{ number_format((float) $receipt->booking->total_vendor_amount, 2) }}</td></tr>
                    <tr><td class="text-muted">Amount Received</td><td class="text-end tabular-nums text-success">₹{{ number_format((float) $receipt->booking->paid_amount, 2) }}</td></tr>
                    <tr class="border-top fw-bold"><td>Balance Amount</td><td class="text-end tabular-nums text-danger">₹{{ number_format((float) $receipt->booking->balance_amount, 2) }}</td></tr>
                </table>
            </div>
        </div>
    @elseif($receipt->bookingPayment)
        <div class="p-3 border rounded-3 mb-3">
            <div class="d-flex justify-content-between fs-5 fw-bold">
                <span>Amount {{ $receipt->bookingPayment->transaction_type === 'refund' ? 'Refunded' : 'Received' }}</span>
                <span>₹{{ number_format((float) $receipt->bookingPayment->amount, 2) }}</span>
            </div>
            <div class="small text-muted mt-1">Notes: {{ $receipt->bookingPayment->notes ?? '—' }}</div>
        </div>
    @endif

    <div class="row mt-4 pt-3 border-top small">
        <div class="col-md-8">
            <div class="fw-bold mb-1">Terms &amp; Conditions:</div>
            <div class="text-muted">{{ $company['booking_terms'] }}</div>
            <div class="mt-2 text-muted">Shareable Link: <a href="{{ $shareUrl }}" target="_blank">{{ $shareUrl }}</a></div>
        </div>
        <div class="col-md-4 text-end d-flex flex-column justify-content-end">
            <div class="mt-4 pt-3 border-top fw-semibold">{{ $company['authorized_signatory'] }}</div>
            <div class="text-muted">For {{ $company['company_name'] }}</div>
        </div>
    </div>
</div>
@endsection
