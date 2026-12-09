@extends('layouts.app')
@section('title', isset($vendor) ? 'Edit Vendor' : 'Add Vendor')
@section('page_title', isset($vendor) ? 'Edit Vendor: '.$vendor->vendor_name : 'Add New Vendor')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('vendors.index') }}">Vendors</a></li>
    <li class="breadcrumb-item active">{{ isset($vendor) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($vendor); @endphp
<x-erp.card title="Vendor Profile & Billing Details">
    <form method="POST" action="{{ $isEdit ? route('vendors.update', $vendor) : route('vendors.store') }}" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="row">
            <div class="col-md-3"><x-erp.form-input name="vendor_code" label="Vendor ID / Code" :value="$isEdit ? $vendor->vendor_code : $nextCode" required /></div>
            <div class="col-md-5"><x-erp.form-input name="vendor_name" label="Vendor / Business Name" :value="$vendor->vendor_name ?? ''" required /></div>
            <div class="col-md-4"><x-erp.form-input name="contact_person" label="Contact Person" :value="$vendor->contact_person ?? ''" /></div>

            <div class="col-md-3"><x-erp.form-input name="mobile" label="Mobile Number" :value="$vendor->mobile ?? ''" required /></div>
            <div class="col-md-3"><x-erp.form-input name="alternate_mobile" label="Alternate Mobile" :value="$vendor->alternate_mobile ?? ''" /></div>
            <div class="col-md-6"><x-erp.form-input name="email" label="Email" type="email" :value="$vendor->email ?? ''" /></div>

            <div class="col-md-3"><x-erp.form-input name="gst_number" label="GST Number" :value="$vendor->gst_number ?? ''" /></div>
            <div class="col-md-3"><x-erp.form-input name="pan_number" label="PAN Number" :value="$vendor->pan_number ?? ''" /></div>
            <div class="col-md-3">
                <x-erp.form-select name="state_id" label="State">
                    @foreach($states as $s)
                        <option value="{{ $s->id }}" @selected(old('state_id', $vendor->state_id ?? '') == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-3">
                <x-erp.form-select name="city_id" label="City">
                    @foreach($cities as $c)
                        <option value="{{ $c->id }}" @selected(old('city_id', $vendor->city_id ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>

            <div class="col-md-3"><x-erp.form-input name="pin_code" label="PIN Code" :value="$vendor->pin_code ?? ''" /></div>
            <div class="col-md-3"><x-erp.form-input name="opening_balance" label="Opening Balance (₹)" type="number" step="0.01" :value="$vendor->opening_balance ?? '0.00'" /></div>
            <div class="col-md-3">
                <x-erp.form-select name="opening_balance_type" label="Opening Balance Type" required :placeholder="null">
                    <option value="debit" @selected(old('opening_balance_type', $vendor->opening_balance_type ?? 'debit') === 'debit')>Debit (Receivable)</option>
                    <option value="credit" @selected(old('opening_balance_type', $vendor->opening_balance_type ?? '') === 'credit')>Credit (Advance)</option>
                </x-erp.form-select>
            </div>
            <div class="col-md-3"><x-erp.form-input name="payment_terms" label="Payment Terms" :value="$vendor->payment_terms ?? 'Immediate'" required /></div>

            <div class="col-md-9">
                <div class="mb-3">
                    <label for="full_address" class="form-label fw-semibold small">Full Address</label>
                    <textarea id="full_address" name="full_address" rows="2" class="form-control">{{ old('full_address', $vendor->full_address ?? '') }}</textarea>
                </div>
            </div>
            <div class="col-md-3">
                <x-erp.form-select name="status" label="Status" required :placeholder="null">
                    <option value="active" @selected(old('status', $vendor->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $vendor->status ?? '') === 'inactive')>Inactive</option>
                </x-erp.form-select>
            </div>
            <div class="col-12">
                <div class="mb-3">
                    <label for="remarks" class="form-label fw-semibold small">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="2" class="form-control">{{ old('remarks', $vendor->remarks ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Vendor' : 'Create Vendor' }}</x-erp.button>
            <a href="{{ route('vendors.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
