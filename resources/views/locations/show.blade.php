@extends('layouts.app')
@section('title', $location->location_name)
@section('page_title', $location->location_name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('locations.index') }}">Locations</a></li>
    <li class="breadcrumb-item active">Details</li>
@endsection
@section('content')
<x-erp.card title="Location Information">
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">City / State</dt><dd class="col-sm-9">{{ $location->city?->name }}, {{ $location->city?->state?->name }}</dd>
        <dt class="col-sm-3 text-muted">Location Type</dt><dd class="col-sm-9 text-capitalize">{{ $location->location_type }}</dd>
        <dt class="col-sm-3 text-muted">PIN Code</dt><dd class="col-sm-9">{{ $location->pin_code ?? '—' }}</dd>
        <dt class="col-sm-3 text-muted">Full Address</dt><dd class="col-sm-9">{{ $location->full_address }}</dd>
        <dt class="col-sm-3 text-muted">Contact</dt><dd class="col-sm-9">{{ $location->contact_person ?? '—' }} ({{ $location->contact_number ?? '—' }})</dd>
        <dt class="col-sm-3 text-muted">Status</dt><dd class="col-sm-9"><x-erp.status-badge :status="$location->is_active ? 'active' : 'inactive'" /></dd>
    </dl>
</x-erp.card>
@endsection
