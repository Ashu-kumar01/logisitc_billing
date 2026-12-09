@extends('layouts.app')
@section('title', 'Record Delivery')
@section('page_title', 'Record Delivery & Proof of Delivery (POD)')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('deliveries.index') }}">Deliveries</a></li>
    <li class="breadcrumb-item active">Record</li>
@endsection

@section('content')
<div class="erp-card mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-9">
            <label for="select_dispatch" class="form-label small fw-semibold mb-1">Select Active Dispatch</label>
            <select id="select_dispatch" name="dispatch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Choose a dispatch...</option>
                @foreach($dispatches as $d)
                    <option value="{{ $d->id }}" @selected($selectedDispatch?->id == $d->id)>
                        {{ $d->dispatch_number }} — {{ $d->booking?->booking_number }} → {{ $d->destination?->destinationCity?->name }} ({{ $d->booking?->vendor?->vendor_name }})
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@if($selectedDispatch)
<form method="POST" action="{{ route('deliveries.store') }}" enctype="multipart/form-data" data-loading>
    @csrf
    <input type="hidden" name="dispatch_id" value="{{ $selectedDispatch->id }}">

    <div class="row g-3">
        <div class="col-lg-5">
            <x-erp.card title="Receiver &amp; POD Details">
                <x-erp.form-input name="delivery_date" label="Delivery Date" type="date" :value="now()->toDateString()" required />
                <x-erp.form-input name="receiver_name" label="Receiver Name" :value="$selectedDispatch->destination?->receiver_name" required />
                <x-erp.form-input name="receiver_mobile" label="Receiver Mobile" :value="$selectedDispatch->destination?->receiver_mobile" />
                <x-erp.form-select name="delivery_status" label="Delivery Status" required :placeholder="null">
                    <option value="delivered">Delivered (Full)</option>
                    <option value="partially_delivered">Partially Delivered</option>
                    <option value="in_transit">In Transit Update</option>
                    <option value="failed_delivery">Failed Delivery</option>
                    <option value="returned">Returned</option>
                </x-erp.form-select>
                <div class="mb-3">
                    <label for="pod_file" class="form-label small fw-semibold mb-1">Proof of Delivery (Image/PDF)</label>
                    <input type="file" id="pod_file" name="pod_file" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label for="signature_file" class="form-label small fw-semibold mb-1">Receiver Signature Image</label>
                    <input type="file" id="signature_file" name="signature_file" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="mb-3">
                    <label for="remarks" class="form-label small fw-semibold mb-1">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </x-erp.card>
        </div>

        <div class="col-lg-7">
            <x-erp.card title="Delivered / Damaged / Returned Quantities">
                <x-erp.table>
                    <x-slot:head>
                        <tr>
                            <th>Product</th>
                            <th class="text-end">Dispatched</th>
                            <th class="text-end">Pending</th>
                            <th style="width:120px;">Delivered</th>
                            <th style="width:100px;">Damaged</th>
                            <th style="width:100px;">Returned</th>
                        </tr>
                    </x-slot:head>
                    @foreach($selectedDispatch->items as $idx => $dItem)
                        @php $pending = bcsub((string) $dItem->dispatched_quantity, (string) $dItem->delivered_quantity, 3); @endphp
                        <tr>
                            <td class="small fw-semibold">
                                {{ $dItem->bookingItem?->product?->product_name }} ({{ $dItem->bookingItem?->unit?->short_code }})
                                <input type="hidden" name="items[{{ $idx }}][dispatch_item_id]" value="{{ $dItem->id }}">
                            </td>
                            <td class="text-end tabular-nums small">{{ number_format((float) $dItem->dispatched_quantity, 2) }}</td>
                            <td class="text-end tabular-nums fw-bold text-primary">{{ number_format((float) $pending, 2) }}</td>
                            <td><input type="number" step="0.001" min="0" max="{{ $pending }}" name="items[{{ $idx }}][delivered_quantity]" value="{{ (float) $pending }}" class="form-control form-control-sm"></td>
                            <td><input type="number" step="0.001" min="0" max="{{ $pending }}" name="items[{{ $idx }}][damaged_quantity]" value="0" class="form-control form-control-sm"></td>
                            <td><input type="number" step="0.001" min="0" max="{{ $pending }}" name="items[{{ $idx }}][returned_quantity]" value="0" class="form-control form-control-sm"></td>
                        </tr>
                    @endforeach
                </x-erp.table>
                <div class="mt-3 d-flex gap-2">
                    <x-erp.button variant="primary" icon="bi-check2-circle">Submit Delivery</x-erp.button>
                    <a href="{{ route('deliveries.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-erp.card>
        </div>
    </div>
</form>
@else
    <x-erp.empty-state title="No pending dispatches available for delivery" description="Create a dispatch first before recording a delivery." />
@endif
@endsection
