@extends('layouts.app')
@section('title', 'Edit '.$booking->booking_number)
@section('page_title', 'Edit Booking '.$booking->booking_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item"><a href="{{ route('bookings.show', $booking) }}">{{ $booking->booking_number }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<x-erp.card title="Update Booking Schedule &amp; Notes">
    <form method="POST" action="{{ route('bookings.update', $booking) }}" data-loading>
        @csrf @method('PUT')
        <div class="row">
            <div class="col-md-6"><x-erp.form-input name="pickup_address" label="Pickup Address" :value="$booking->pickup_address" required /></div>
            <div class="col-md-3"><x-erp.form-input name="expected_dispatch_date" label="Expected Dispatch Date" type="date" :value="$booking->expected_dispatch_date?->format('Y-m-d')" /></div>
            <div class="col-md-3"><x-erp.form-input name="expected_delivery_date" label="Expected Delivery Date" type="date" :value="$booking->expected_delivery_date?->format('Y-m-d')" /></div>
            <div class="col-md-4">
                <x-erp.form-select name="status" label="Booking Status" required :placeholder="null">
                    @foreach(['booked' => 'Booked', 'received' => 'Received', 'ready_for_dispatch' => 'Ready for Dispatch'] as $k => $lbl)
                        <option value="{{ $k }}" @selected(old('status', $booking->status) === $k)>{{ $lbl }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="notes" class="form-label small fw-semibold">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $booking->notes) }}</textarea>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Save Changes</x-erp.button>
            <a href="{{ route('bookings.show', $booking) }}" class="btn btn-light border">Back</a>
        </div>
    </form>
</x-erp.card>
@endsection
