@extends('layouts.app')
@section('title', 'Record Vendor Payment')
@section('page_title', 'Record Vendor Collection / Advance / Refund')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('payments.index') }}">Vendor Collections</a></li>
    <li class="breadcrumb-item active">Record</li>
@endsection

@section('content')
<x-erp.card title="Payment Entry">
    <form method="POST" action="{{ route('payments.store') }}" data-loading>
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
        <div class="row">
            <div class="col-md-4">
                <x-erp.form-select name="vendor_id" id="pay_vendor_id" label="Vendor" required>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" @selected(old('vendor_id', $selectedVendorId) == $v->id)>{{ $v->vendor_name }} ({{ $v->vendor_code }})</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="booking_id" id="pay_booking_id" label="Booking Reference (Optional for Advance)" placeholder="On Account / Advance">
                    @foreach($bookings as $b)
                        <option value="{{ $b->id }}" @selected(old('booking_id', $selectedBookingId) == $b->id)>
                            {{ $b->booking_number }} (Bal: ₹{{ number_format((float) $b->balance_amount, 2) }})
                        </option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="transaction_type" label="Transaction Type" required :placeholder="null">
                    <option value="collection">Collection</option>
                    <option value="advance">Advance Payment</option>
                    <option value="refund">Refund to Vendor</option>
                    <option value="adjustment">Adjustment</option>
                </x-erp.form-select>
            </div>
            <div class="col-md-3"><x-erp.form-input name="amount" label="Amount (₹)" type="number" step="0.01" required /></div>
            <div class="col-md-3"><x-erp.form-input name="payment_date" label="Payment Date" type="date" :value="now()->toDateString()" required /></div>
            <div class="col-md-3">
                <x-erp.form-select name="payment_mode" label="Payment Mode" required :placeholder="null">
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cheque">Cheque</option>
                    <option value="other">Other</option>
                </x-erp.form-select>
            </div>
            <div class="col-md-3"><x-erp.form-input name="transaction_reference" label="Transaction Reference" /></div>
            <div class="col-12">
                <div class="mb-3">
                    <label for="notes" class="form-label small fw-semibold">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Save Payment</x-erp.button>
            <a href="{{ route('payments.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
