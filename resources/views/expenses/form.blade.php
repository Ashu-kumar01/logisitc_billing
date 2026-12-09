@extends('layouts.app')
@section('title', isset($expense) ? 'Edit Expense' : 'Record Expense')
@section('page_title', isset($expense) ? 'Edit Expense '.$expense->expense_number : 'Record Operational Expense')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    <li class="breadcrumb-item active">{{ isset($expense) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($expense); @endphp
<x-erp.card title="Expense Details">
    <form method="POST" action="{{ $isEdit ? route('expenses.update', $expense) : route('expenses.store') }}" enctype="multipart/form-data" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div class="row">
            <div class="col-md-4">
                <x-erp.form-select name="expense_category_id" label="Category" required>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('expense_category_id', $expense->expense_category_id ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="expense_date" label="Expense Date" type="date" :value="$isEdit ? $expense->expense_date->format('Y-m-d') : now()->toDateString()" required /></div>
            <div class="col-md-4"><x-erp.form-input name="amount" label="Amount (₹)" type="number" step="0.01" :value="$expense->amount ?? ''" required /></div>
            <div class="col-md-4">
                <x-erp.form-select name="booking_id" label="Allocate to Booking (Optional)" placeholder="General Overhead">
                    @foreach($bookings as $b)
                        <option value="{{ $b->id }}" @selected(old('booking_id', $expense->booking_id ?? '') == $b->id)>{{ $b->booking_number }} — {{ $b->vendor?->vendor_name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="dispatch_id" label="Allocate to Dispatch (Optional)" placeholder="None">
                    @foreach($dispatches as $d)
                        <option value="{{ $d->id }}" @selected(old('dispatch_id', $expense->dispatch_id ?? '') == $d->id)>{{ $d->dispatch_number }} ({{ $d->booking?->booking_number }})</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="payment_mode" label="Payment Mode" required :placeholder="null">
                    @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'bank_transfer' => 'Bank Transfer', 'cheque' => 'Cheque', 'other' => 'Other'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(old('payment_mode', $expense->payment_mode ?? 'cash') === $k)>{{ $lbl }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-6"><x-erp.form-input name="reference_number" label="Reference / Voucher #" :value="$expense->reference_number ?? ''" /></div>
            @if(!$isEdit)
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="attachment" class="form-label fw-semibold small mb-1">Attachment (Bill/Receipt)</label>
                    <input type="file" id="attachment" name="attachment" class="form-control">
                </div>
            </div>
            @endif
            <div class="col-12">
                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold small mb-1">Description</label>
                    <textarea id="description" name="description" rows="2" class="form-control">{{ old('description', $expense->description ?? '') }}</textarea>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Expense' : 'Save Expense' }}</x-erp.button>
            <a href="{{ route('expenses.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
