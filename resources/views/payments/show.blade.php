@extends('layouts.app')
@section('title', $payment->receipt_number)
@section('page_title', 'Payment Receipt '.$payment->receipt_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('payments.index') }}">Vendor Collections</a></li>
    <li class="breadcrumb-item active">{{ $payment->receipt_number }}</li>
@endsection
@section('page_actions')
    @if($payment->receipt)
        <a href="{{ route('receipts.show', $payment->receipt) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i> View Printable Receipt</a>
        <a href="{{ route('receipts.pdf', $payment->receipt) }}" class="btn btn-primary btn-sm"><i class="bi bi-file-pdf me-1"></i> PDF</a>
    @endif
@endsection

@section('content')
<x-erp.card title="Payment Transaction Details">
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">Vendor</dt><dd class="col-sm-9 fw-semibold">{{ $payment->vendor?->vendor_name }}</dd>
        <dt class="col-sm-3 text-muted">Booking Reference</dt><dd class="col-sm-9">{{ $payment->booking?->booking_number ?? 'On Account / Advance' }}</dd>
        <dt class="col-sm-3 text-muted">Type</dt><dd class="col-sm-9"><x-erp.status-badge :status="$payment->transaction_type" /></dd>
        <dt class="col-sm-3 text-muted">Amount</dt><dd class="col-sm-9 fw-bold fs-5">₹{{ number_format((float) $payment->amount, 2) }}</dd>
        <dt class="col-sm-3 text-muted">Date / Mode</dt><dd class="col-sm-9">{{ $payment->payment_date->format('d M Y') }} — {{ strtoupper(str_replace('_', ' ', $payment->payment_mode)) }}</dd>
        <dt class="col-sm-3 text-muted">Reference</dt><dd class="col-sm-9">{{ $payment->transaction_reference ?? '—' }}</dd>
        <dt class="col-sm-3 text-muted">Received By</dt><dd class="col-sm-9">{{ $payment->receivedBy?->name }}</dd>
        <dt class="col-sm-3 text-muted">Notes</dt><dd class="col-sm-9">{{ $payment->notes ?? '—' }}</dd>
    </dl>
</x-erp.card>
@endsection
