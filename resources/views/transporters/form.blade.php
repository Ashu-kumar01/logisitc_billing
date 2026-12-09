@extends('layouts.app')
@section('title', isset($transporter) ? 'Edit Transporter' : 'Add Transporter')
@section('page_title', isset($transporter) ? 'Edit Transporter: '.$transporter->transporter_name : 'Add New Transporter')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('transporters.index') }}">Transporters</a></li>
    <li class="breadcrumb-item active">{{ isset($transporter) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($transporter); @endphp
<x-erp.card title="Transporter Profile">
    <form method="POST" action="{{ $isEdit ? route('transporters.update', $transporter) : route('transporters.store') }}" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div class="row">
            <div class="col-md-3"><x-erp.form-input name="transporter_code" label="Transporter ID" :value="$isEdit ? $transporter->transporter_code : $nextCode" required /></div>
            <div class="col-md-5"><x-erp.form-input name="transporter_name" label="Transporter Name" :value="$transporter->transporter_name ?? ''" required /></div>
            <div class="col-md-4"><x-erp.form-input name="company_name" label="Company Name" :value="$transporter->company_name ?? ''" /></div>
            <div class="col-md-3"><x-erp.form-input name="mobile" label="Mobile" :value="$transporter->mobile ?? ''" required /></div>
            <div class="col-md-3"><x-erp.form-input name="alternate_mobile" label="Alternate Mobile" :value="$transporter->alternate_mobile ?? ''" /></div>
            <div class="col-md-3"><x-erp.form-input name="email" label="Email" type="email" :value="$transporter->email ?? ''" /></div>
            <div class="col-md-3"><x-erp.form-input name="gst_number" label="GST Number" :value="$transporter->gst_number ?? ''" /></div>
            <div class="col-md-3">
                <x-erp.form-select name="city_id" label="Base City">
                    @foreach($cities as $c)
                        <option value="{{ $c->id }}" @selected(old('city_id', $transporter->city_id ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-3"><x-erp.form-input name="opening_balance" label="Opening Balance (₹)" type="number" step="0.01" :value="$transporter->opening_balance ?? '0.00'" /></div>
            <div class="col-md-3">
                <x-erp.form-select name="opening_balance_type" label="Opening Type" required :placeholder="null">
                    <option value="credit" @selected(old('opening_balance_type', $transporter->opening_balance_type ?? 'credit') === 'credit')>Credit (Payable)</option>
                    <option value="debit" @selected(old('opening_balance_type', $transporter->opening_balance_type ?? '') === 'debit')>Debit (Advance)</option>
                </x-erp.form-select>
            </div>
            <div class="col-md-3"><x-erp.form-input name="payment_terms" label="Payment Terms" :value="$transporter->payment_terms ?? 'On Delivery'" required /></div>
            <div class="col-md-9">
                <div class="mb-3">
                    <label for="address" class="form-label fw-semibold small">Address</label>
                    <textarea id="address" name="address" rows="2" class="form-control">{{ old('address', $transporter->address ?? '') }}</textarea>
                </div>
            </div>
            <div class="col-md-3">
                <x-erp.form-select name="status" label="Status" required :placeholder="null">
                    <option value="active" @selected(old('status', $transporter->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $transporter->status ?? '') === 'inactive')>Inactive</option>
                </x-erp.form-select>
            </div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Transporter' : 'Create Transporter' }}</x-erp.button>
            <a href="{{ route('transporters.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
