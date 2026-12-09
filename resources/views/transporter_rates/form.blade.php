@extends('layouts.app')
@section('title', isset($rate) ? 'Edit Transporter Rate' : 'Add Transporter Rate')
@section('page_title', isset($rate) ? 'Edit Transporter Rate' : 'Add Transporter Rate')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('transporter-rates.index') }}">Transporter Rates</a></li>
    <li class="breadcrumb-item active">{{ isset($rate) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($rate); @endphp
<x-erp.card title="Transporter Cost Rule">
    <form method="POST" action="{{ $isEdit ? route('transporter-rates.update', $rate) : route('transporter-rates.store') }}" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div class="row">
            <div class="col-md-4">
                <x-erp.form-select name="origin_city_id" label="Origin City" required>
                    @foreach($cities as $c)<option value="{{ $c->id }}" @selected(old('origin_city_id', $rate->origin_city_id ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="destination_city_id" label="Destination City" required>
                    @foreach($cities as $c)<option value="{{ $c->id }}" @selected(old('destination_city_id', $rate->destination_city_id ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="transporter_id" label="Specific Transporter (Optional)" placeholder="All Transporters (Standard Route Cost)">
                    @foreach($transporters as $t)<option value="{{ $t->id }}" @selected(old('transporter_id', $rate->transporter_id ?? '') == $t->id)>{{ $t->transporter_name }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="product_id" label="Specific Product (Optional)" placeholder="All Products">
                    @foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id', $rate->product_id ?? '') == $p->id)>{{ $p->product_name }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="unit_id" label="Unit (Optional)" placeholder="Any Unit">
                    @foreach($units as $u)<option value="{{ $u->id }}" @selected(old('unit_id', $rate->unit_id ?? '') == $u->id)>{{ $u->name }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="rate_type" label="Rate Type" required :placeholder="null">
                    @foreach(['per_piece' => 'Per Piece', 'per_kg' => 'Per KG', 'per_ton' => 'Per Ton', 'per_bag' => 'Per Bag', 'per_box' => 'Per Box', 'per_trip' => 'Per Trip', 'fixed' => 'Fixed Amount'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(old('rate_type', $rate->rate_type ?? 'per_piece') === $k)>{{ $lbl }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-3"><x-erp.form-input name="rate_amount" label="Cost Amount (₹)" type="number" step="0.01" :value="$rate->rate_amount ?? ''" required /></div>
            <div class="col-md-3"><x-erp.form-input name="minimum_charge" label="Minimum Charge (₹)" type="number" step="0.01" :value="$rate->minimum_charge ?? '0.00'" /></div>
            <div class="col-md-3"><x-erp.form-input name="effective_from" label="Effective From" type="date" :value="$isEdit ? $rate->effective_from->format('Y-m-d') : now()->format('Y-m-d')" required /></div>
            <div class="col-md-3"><x-erp.form-input name="effective_to" label="Effective To (Optional)" type="date" :value="$isEdit && $rate->effective_to ? $rate->effective_to->format('Y-m-d') : ''" /></div>
            <div class="col-md-3">
                <x-erp.form-select name="status" label="Status" required :placeholder="null">
                    <option value="active" @selected(old('status', $rate->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $rate->status ?? '') === 'inactive')>Inactive</option>
                </x-erp.form-select>
            </div>
            <div class="col-md-9"><x-erp.form-input name="remarks" label="Remarks" :value="$rate->remarks ?? ''" /></div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Rate' : 'Save Rate' }}</x-erp.button>
            <a href="{{ route('transporter-rates.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
