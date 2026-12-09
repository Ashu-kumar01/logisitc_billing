@extends('layouts.app')
@section('title', 'Transporter Bill '.$expense->dispatch?->dispatch_number)
@section('page_title', 'Transporter Bill — '.$expense->dispatch?->dispatch_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('transporter-expenses.index') }}">Transporter Billing</a></li>
    <li class="breadcrumb-item active">{{ $expense->dispatch?->dispatch_number }}</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-6">
        <x-erp.card title="Adjust Transporter Freight &amp; Extra Charges">
            <form method="POST" action="{{ route('transporter-expenses.update', $expense) }}" data-loading>
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-6"><x-erp.form-input name="transport_amount" label="Transport Freight (₹)" type="number" step="0.01" :value="$expense->transport_amount" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="loading_charges" label="Loading Charges (₹)" type="number" step="0.01" :value="$expense->loading_charges" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="unloading_charges" label="Unloading Charges (₹)" type="number" step="0.01" :value="$expense->unloading_charges" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="additional_charges" label="Additional Charges (₹)" type="number" step="0.01" :value="$expense->additional_charges" required /></div>
                    <div class="col-12"><x-erp.form-input name="remarks" label="Remarks" :value="$expense->remarks" /></div>
                </div>
                <div class="p-2 bg-light rounded mb-3 small d-flex justify-content-between">
                    <span>Total Payable: <strong>₹{{ number_format((float) $expense->total_amount, 2) }}</strong></span>
                    <span class="text-danger">Pending Balance: <strong>₹{{ number_format((float) $expense->balance_amount, 2) }}</strong></span>
                </div>
                <x-erp.button variant="primary" icon="bi-save">Update Charges</x-erp.button>
            </form>
        </x-erp.card>
    </div>

    <div class="col-lg-6">
        @if(bccomp((string) $expense->balance_amount, '0', 2) > 0)
        <x-erp.card title="Record Payment to {{ $expense->transporter?->transporter_name }}">
            <form method="POST" action="{{ route('transporter-expenses.pay', $expense) }}" data-loading>
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                <div class="row">
                    <div class="col-md-6"><x-erp.form-input name="amount" label="Payment Amount (₹)" type="number" step="0.01" :value="$expense->balance_amount" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="payment_date" label="Payment Date" type="date" :value="now()->toDateString()" required /></div>
                    <div class="col-md-6">
                        <x-erp.form-select name="payment_mode" label="Payment Mode" required :placeholder="null">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI</option>
                            <option value="cash">Cash</option>
                            <option value="cheque">Cheque</option>
                            <option value="other">Other</option>
                        </x-erp.form-select>
                    </div>
                    <div class="col-md-6"><x-erp.form-input name="transaction_reference" label="Transaction Ref" /></div>
                    <div class="col-12"><x-erp.form-input name="notes" label="Notes" /></div>
                </div>
                <x-erp.button variant="success" icon="bi-cash">Record Transporter Payment</x-erp.button>
            </form>
        </x-erp.card>
        @endif

        <x-erp.card title="Payment History">
            @if($expense->payments->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr><th>Voucher #</th><th>Date</th><th>Mode</th><th class="text-end">Amount</th></tr>
                    </x-slot:head>
                    @foreach($expense->payments as $p)
                        <tr>
                            <td class="fw-semibold">{{ $p->voucher_number }}</td>
                            <td class="small">{{ $p->payment_date->format('d M Y') }}</td>
                            <td class="small text-uppercase">{{ str_replace('_', ' ', $p->payment_mode) }}</td>
                            <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $p->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </x-erp.table>
            @else
                <p class="small text-muted mb-0">No payments recorded for this dispatch yet.</p>
            @endif
        </x-erp.card>
    </div>
</div>
@endsection
