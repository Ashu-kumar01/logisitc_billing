@extends('layouts.app')
@section('title', 'Create Dispatch')
@section('page_title', 'Create Dispatch & Assign Transporter')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dispatches.index') }}">Dispatches</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
<form method="POST" action="{{ route('dispatches.store') }}" data-loading>
    @csrf
    <div class="row g-3">
        <div class="col-lg-5">
            <x-erp.card title="1. Booking &amp; Destination">
                <div class="mb-3">
                    <label for="booking_id" class="form-label small fw-semibold mb-1">Booking <span class="text-danger">*</span></label>
                    <select id="booking_id" name="booking_id" class="form-select form-select-sm" required>
                        <option value="">Select Booking...</option>
                        @foreach($bookings as $b)
                            <option value="{{ $b->id }}" @selected(old('booking_id', $selectedBooking?->id) == $b->id)>
                                {{ $b->booking_number }} — {{ $b->vendor?->vendor_name }} ({{ $b->booking_date->format('d M') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="booking_destination_id" class="form-label small fw-semibold mb-1">Destination Group <span class="text-danger">*</span></label>
                    <select id="booking_destination_id" name="booking_destination_id" class="form-select form-select-sm" required>
                        <option value="">Select Destination...</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="transporter_id" class="form-label small fw-semibold mb-1">Transporter <span class="text-danger">*</span></label>
                    <select id="transporter_id" name="transporter_id" class="form-select form-select-sm" required>
                        <option value="">Select Transporter...</option>
                        @foreach($transporters as $t)
                            <option value="{{ $t->id }}">{{ $t->transporter_name }} ({{ $t->transporter_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="vehicle_id" class="form-label small fw-semibold mb-1">Vehicle</label>
                        <select id="vehicle_id" name="vehicle_id" class="form-select form-select-sm">
                            <option value="">Select Vehicle...</option>
                            @foreach($vehicles as $v)
                                <option value="{{ $v->id }}" data-transporter="{{ $v->transporter_id }}" data-driver="{{ $v->driver_name }}" data-mobile="{{ $v->driver_mobile }}">
                                    {{ $v->vehicle_number }} ({{ $v->vehicle_type }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="dispatch_date" class="form-label small fw-semibold mb-1">Dispatch Date <span class="text-danger">*</span></label>
                        <input type="date" id="dispatch_date" name="dispatch_date" value="{{ old('dispatch_date', now()->toDateString()) }}" class="form-control form-control-sm" required>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6"><x-erp.form-input name="driver_name" id="driver_name" label="Driver Name" class="form-control-sm" /></div>
                    <div class="col-md-6"><x-erp.form-input name="driver_mobile" id="driver_mobile" label="Driver Mobile" class="form-control-sm" /></div>
                    <div class="col-md-6"><x-erp.form-input name="lr_number" label="LR / Bilty Number" class="form-control-sm" /></div>
                    <div class="col-md-6"><x-erp.form-input name="eway_bill_number" label="E-Way Bill Number" class="form-control-sm" /></div>
                </div>
            </x-erp.card>
        </div>

        <div class="col-lg-7">
            <x-erp.card title="2. Items &amp; Partial Dispatch Quantities">
                <div id="dispatchItemsContainer" class="small text-muted">
                    Select a booking and destination to load undispatched quantities.
                </div>
            </x-erp.card>

            <x-erp.card title="3. Actual Transporter Cost &amp; Charges">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Freight Cost (₹)</label>
                        <input type="number" step="0.01" min="0" name="actual_transport_cost" id="actual_transport_cost" class="form-control form-control-sm" placeholder="Auto if blank">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Loading (₹)</label>
                        <input type="number" step="0.01" min="0" name="loading_charges" value="0.00" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Unloading (₹)</label>
                        <input type="number" step="0.01" min="0" name="unloading_charges" value="0.00" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Additional (₹)</label>
                        <input type="number" step="0.01" min="0" name="additional_charges" value="0.00" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 mt-2">
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Dispatch remarks..."></textarea>
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <x-erp.button variant="primary" icon="bi-send">Confirm Dispatch</x-erp.button>
                    <a href="{{ route('dispatches.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-erp.card>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bookingSel = document.getElementById('booking_id');
    const destSel = document.getElementById('booking_destination_id');
    const itemsBox = document.getElementById('dispatchItemsContainer');
    const vehicleSel = document.getElementById('vehicle_id');
    const transporterSel = document.getElementById('transporter_id');
    let currentDestinations = [];

    vehicleSel.addEventListener('change', () => {
        const opt = vehicleSel.options[vehicleSel.selectedIndex];
        if (opt && opt.value) {
            if (opt.dataset.transporter) transporterSel.value = opt.dataset.transporter;
            document.getElementById('driver_name').value = opt.dataset.driver || '';
            document.getElementById('driver_mobile').value = opt.dataset.mobile || '';
        }
    });

    async function loadBookingDestinations() {
        const bId = bookingSel.value;
        destSel.innerHTML = '<option value="">Select Destination...</option>';
        itemsBox.innerHTML = 'Loading...';
        if (!bId) {
            itemsBox.innerHTML = 'Select a booking to view destinations and items.';
            return;
        }
        const url = "{{ url('/api/bookings') }}/" + bId + "/destinations";
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        currentDestinations = data.destinations || [];
        currentDestinations.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d.id;
            opt.textContent = `${d.city_name} — ${d.receiver_name}`;
            destSel.appendChild(opt);
        });
        if (currentDestinations.length > 0) {
            destSel.value = currentDestinations[0].id;
            renderItems();
        }
    }

    function renderItems() {
        const destId = parseInt(destSel.value);
        const dest = currentDestinations.find(d => d.id === destId);
        if (!dest) {
            itemsBox.innerHTML = 'Select a destination group.';
            return;
        }
        let html = `<div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0">
            <thead><tr><th>Product</th><th class="text-end">Booked</th><th class="text-end">Dispatched</th><th class="text-end">Pending</th><th style="width:140px;">Dispatch Qty</th></tr></thead><tbody>`;
        dest.items.forEach((item, idx) => {
            const rem = parseFloat(item.remaining_quantity);
            html += `<tr>
                <td><span class="fw-semibold">${item.product_name}</span> <span class="text-muted">(${item.unit_code})</span>
                    <input type="hidden" name="items[${idx}][booking_item_id]" value="${item.id}">
                </td>
                <td class="text-end tabular-nums">${item.booked_quantity}</td>
                <td class="text-end tabular-nums">${item.dispatched_quantity}</td>
                <td class="text-end tabular-nums fw-bold text-primary">${item.remaining_quantity}</td>
                <td><input type="number" step="0.001" min="0" max="${rem}" name="items[${idx}][dispatched_quantity]" value="${rem > 0 ? rem : 0}" class="form-control form-control-sm" ${rem <= 0 ? 'readonly' : ''}></td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        itemsBox.innerHTML = html;
    }

    bookingSel.addEventListener('change', loadBookingDestinations);
    destSel.addEventListener('change', renderItems);
    if (bookingSel.value) loadBookingDestinations();
});
</script>
@endpush
@endsection
