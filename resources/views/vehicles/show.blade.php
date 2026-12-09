@extends('layouts.app')
@section('title', $vehicle->vehicle_number)
@section('page_title', $vehicle->vehicle_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('vehicles.index') }}">Vehicles</a></li>
    <li class="breadcrumb-item active">{{ $vehicle->vehicle_number }}</li>
@endsection
@section('content')
<x-erp.card title="Vehicle Details">
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">Transporter</dt><dd class="col-sm-9">{{ $vehicle->transporter?->transporter_name }}</dd>
        <dt class="col-sm-3 text-muted">Type / Capacity</dt><dd class="col-sm-9">{{ $vehicle->vehicle_type }} ({{ $vehicle->vehicle_capacity ?? '—' }})</dd>
        <dt class="col-sm-3 text-muted">Driver</dt><dd class="col-sm-9">{{ $vehicle->driver_name ?? '—' }} ({{ $vehicle->driver_mobile ?? '—' }})</dd>
        <dt class="col-sm-3 text-muted">Registration Details</dt><dd class="col-sm-9">{{ $vehicle->registration_details ?? '—' }}</dd>
        <dt class="col-sm-3 text-muted">Status</dt><dd class="col-sm-9"><x-erp.status-badge :status="$vehicle->status" /></dd>
    </dl>
</x-erp.card>
@endsection
