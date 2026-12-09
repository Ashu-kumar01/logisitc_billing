@extends('layouts.app')
@section('title', 'Special Offers Management')
@section('page_title', 'Promotional Offers & Coupon Codes')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Super Admin</a></li>
    <li class="breadcrumb-item active">Special Offers</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <x-erp.card title="Create New Offer">
            <form method="POST" action="{{ route('super-admin.offers.store') }}" data-loading>
                @csrf
                <x-erp.form-input name="name" label="Offer Name" required placeholder="e.g. Monsoon Freight Discount" />
                <x-erp.form-input name="coupon_code" label="Coupon Code (Leave blank to auto-apply)" placeholder="e.g. SAVE25" />
                <div class="row">
                    <div class="col-6">
                        <x-erp.form-select name="discount_type" label="Discount Type" required :placeholder="null">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount (₹)</option>
                        </x-erp.form-select>
                    </div>
                    <div class="col-6"><x-erp.form-input name="discount_value" label="Value" type="number" step="0.01" required /></div>
                    <div class="col-6"><x-erp.form-input name="start_date" label="Start Date" type="date" :value="now()->toDateString()" required /></div>
                    <div class="col-6"><x-erp.form-input name="end_date" label="End Date" type="date" :value="now()->addDays(30)->toDateString()" required /></div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Applicable Plans (None = All Plans)</label>
                    @foreach($plans as $pl)
                        <div class="form-check form-check-inline small">
                            <input class="form-check-input" type="checkbox" name="applicable_plan_ids[]" value="{{ $pl->id }}" id="op_{{ $pl->id }}">
                            <label class="form-check-label" for="op_{{ $pl->id }}">{{ $pl->name }}</label>
                        </div>
                    @endforeach
                </div>
                <x-erp.form-input name="banner_text" label="Promotional Banner Text" placeholder="Displayed on Subscription Plans page" />
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_limited_time" value="1" id="is_limited_time" checked>
                    <label class="form-check-label small" for="is_limited_time">Limited-Time Offer Badge</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="offer_active" checked>
                    <label class="form-check-label small" for="offer_active">Enable Offer Immediately</label>
                </div>
                <x-erp.button variant="primary" icon="bi-plus-circle">Create Offer</x-erp.button>
            </form>
        </x-erp.card>
    </div>

    <div class="col-lg-7">
        <x-erp.card title="Active &amp; Scheduled Offers">
            @if($offers->count())
                <x-erp.table>
                    <x-slot:head><tr><th>Offer / Coupon</th><th>Discount</th><th>Validity</th><th>Status</th><th class="text-end">Action</th></tr></x-slot:head>
                    @foreach($offers as $o)
                        @php $expired = $o->end_date->endOfDay()->isPast(); @endphp
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $o->name }}</div>
                                @if($o->coupon_code)<span class="badge bg-dark">CODE: {{ $o->coupon_code }}</span>@else<span class="badge bg-info-subtle text-info-emphasis">Auto-Applied Banner</span>@endif
                            </td>
                            <td class="fw-semibold">{{ $o->discount_type === 'percentage' ? $o->discount_value.'%' : '₹'.$o->discount_value }}</td>
                            <td class="small">{{ $o->start_date->format('d M Y') }} → {{ $o->end_date->format('d M Y') }}</td>
                            <td>
                                @if($expired)
                                    <span class="badge bg-danger-subtle text-danger">Expired</span>
                                @else
                                    <x-erp.status-badge :status="$o->is_active ? 'active' : 'inactive'" />
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('super-admin.offers.toggle', $o) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $o->is_active ? 'warning' : 'success' }}">{{ $o->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <form method="POST" action="{{ route('super-admin.offers.destroy', $o) }}" class="d-inline" data-confirm="Delete offer {{ $o->name }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </x-erp.table>
            @else
                <x-erp.empty-state title="No promotional offers created yet" />
            @endif
        </x-erp.card>
    </div>
</div>
@endsection
