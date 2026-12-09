@extends('layouts.app')
@section('title', 'Transporter Rate Details')
@section('page_title', 'Transporter Rate Details')
@section('content')
<x-erp.card title="Rate Details">
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">Route</dt><dd class="col-sm-9">{{ $rate->originCity?->name }} → {{ $rate->destinationCity?->name }}</dd>
        <dt class="col-sm-3 text-muted">Rate Type / Amount</dt><dd class="col-sm-9">{{ str_replace('_', ' ', $rate->rate_type) }} — ₹{{ number_format((float) $rate->rate_amount, 2) }}</dd>
        <dt class="col-sm-3 text-muted">Minimum Charge</dt><dd class="col-sm-9">₹{{ number_format((float) $rate->minimum_charge, 2) }}</dd>
    </dl>
</x-erp.card>
@endsection
