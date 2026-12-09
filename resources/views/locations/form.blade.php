@extends('layouts.app')
@section('title', isset($location) ? 'Edit Location' : 'Add Location')
@section('page_title', isset($location) ? 'Edit Location' : 'Add New Location')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('locations.index') }}">Locations</a></li>
    <li class="breadcrumb-item active">{{ isset($location) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($location); @endphp
<x-erp.card title="Location Details">
    <form method="POST" action="{{ $isEdit ? route('locations.update', $location) : route('locations.store') }}" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div class="row">
            <div class="col-md-4">
                <x-erp.form-select name="city_id" label="City" required>
                    @foreach($cities as $c)
                        <option value="{{ $c->id }}" @selected(old('city_id', $location->city_id ?? '') == $c->id)>{{ $c->name }} ({{ $c->state?->name }})</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-5"><x-erp.form-input name="location_name" label="Location / Hub Name" :value="$location->location_name ?? ''" required /></div>
            <div class="col-md-3">
                <x-erp.form-select name="location_type" label="Location Type" required :placeholder="null">
                    @foreach(['pickup', 'delivery', 'warehouse', 'both'] as $t)
                        <option value="{{ $t }}" @selected(old('location_type', $location->location_type ?? 'both') === $t)>{{ ucfirst($t) }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="pin_code" label="PIN Code" :value="$location->pin_code ?? ''" /></div>
            <div class="col-md-4"><x-erp.form-input name="contact_person" label="Contact Person" :value="$location->contact_person ?? ''" /></div>
            <div class="col-md-4"><x-erp.form-input name="contact_number" label="Contact Number" :value="$location->contact_number ?? ''" /></div>
            <div class="col-12">
                <div class="mb-3">
                    <label for="full_address" class="form-label fw-semibold small">Full Address <span class="text-danger">*</span></label>
                    <textarea id="full_address" name="full_address" rows="2" class="form-control" required>{{ old('full_address', $location->full_address ?? '') }}</textarea>
                </div>
            </div>
        </div>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $location->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Location' : 'Save Location' }}</x-erp.button>
            <a href="{{ route('locations.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
