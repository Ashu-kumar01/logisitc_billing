@extends('layouts.app')
@section('title', isset($vehicle) ? 'Edit Vehicle' : 'Add Vehicle')
@section('page_title', isset($vehicle) ? 'Edit Vehicle: '.$vehicle->vehicle_number : 'Add New Vehicle')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('vehicles.index') }}">Vehicles</a></li>
    <li class="breadcrumb-item active">{{ isset($vehicle) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($vehicle); @endphp
<x-erp.card title="Vehicle & Driver Details">
    <form method="POST" action="{{ $isEdit ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div class="row">
            <div class="col-md-4">
                <x-erp.form-select name="transporter_id" label="Transporter" required>
                    @foreach($transporters as $t)
                        <option value="{{ $t->id }}" @selected(old('transporter_id', $vehicle->transporter_id ?? '') == $t->id)>{{ $t->transporter_name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="vehicle_number" label="Vehicle Number" :value="$vehicle->vehicle_number ?? ''" required placeholder="CG-04-XX-1234" /></div>
            <div class="col-md-4"><x-erp.form-input name="vehicle_type" label="Vehicle Type" :value="$vehicle->vehicle_type ?? ''" required placeholder="e.g. 14ft Closed Body" /></div>
            <div class="col-md-4"><x-erp.form-input name="vehicle_capacity" label="Capacity" :value="$vehicle->vehicle_capacity ?? ''" placeholder="e.g. 5 Ton" /></div>
            <div class="col-md-4"><x-erp.form-input name="driver_name" label="Driver Name" :value="$vehicle->driver_name ?? ''" /></div>
            <div class="col-md-4"><x-erp.form-input name="driver_mobile" label="Driver Mobile" :value="$vehicle->driver_mobile ?? ''" /></div>
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="registration_details" class="form-label fw-semibold small">Registration / Permit Details</label>
                    <textarea id="registration_details" name="registration_details" rows="2" class="form-control">{{ old('registration_details', $vehicle->registration_details ?? '') }}</textarea>
                </div>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="status" label="Status" required :placeholder="null">
                    @foreach(['active', 'inactive', 'maintenance'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $vehicle->status ?? 'active') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Vehicle' : 'Save Vehicle' }}</x-erp.button>
            <a href="{{ route('vehicles.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
