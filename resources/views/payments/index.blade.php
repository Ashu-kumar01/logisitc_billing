@extends('layouts.app')
@section('title', 'Vendor Collections')
@section('page_title', 'Vendor Collections & Refunds')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Vendor Collections</li>
@endsection
@section('page_actions')
    @can('payments.manage')
        <a href="{{ route('payments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Record Payment</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Receipt #, Ref #, Vendor...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Vendor</label>
            <select name="vendor_id" class="form-select form-select-sm">
                <option value="">All Vendors</option>
                @foreach($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor_id') == $v->id)>{{ $v->vendor_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Type</label>
            <select name="transaction_type" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['collection','advance','refund','adjustment'] as $t)<option value="{{ $t }}" @selected(request('transaction_type') === $t)>{{ ucfirst($t) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Mode</label>
            <select name="payment_mode" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['cash','upi','bank_transfer','cheque','other'] as $m)<option value="{{ $m }}" @selected(request('payment_mode') === $m)>{{ ucwords(str_replace('_', ' ', $m)) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('payments.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($payments->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Receipt #</th>
                    <th>Date</th>
                    <th>Vendor</th>
                    <th>Booking #</th>
                    <th>Type</th>
                    <th>Mode / Ref</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($payments as $p)
                <tr>
                    <td><a href="{{ route('payments.show', $p) }}" class="fw-bold text-decoration-none">{{ $p->receipt_number }}</a></td>
                    <td class="small">{{ $p->payment_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $p->vendor?->vendor_name }}</td>
                    <td class="small">
                        @if($p->booking)<a href="{{ route('bookings.show', $p->booking) }}" class="text-decoration-none">{{ $p->booking->booking_number }}</a>@else On Account @endif
                    </td>
                    <td><x-erp.status-badge :status="$p->transaction_type" /></td>
                    <td class="small text-uppercase">{{ str_replace('_', ' ', $p->payment_mode) }} {{ $p->transaction_reference ? "({$p->transaction_reference})" : '' }}</td>
                    <td class="text-end tabular-nums fw-bold {{ $p->transaction_type === 'refund' ? 'text-danger' : 'text-success' }}">
                        {{ $p->transaction_type === 'refund' ? '-' : '' }}₹{{ number_format((float) $p->amount, 2) }}
                    </td>
                    <td class="text-end text-nowrap">
                        @if($p->receipt)
                            <a href="{{ route('receipts.show', $p->receipt) }}" class="btn btn-sm btn-light border"><i class="bi bi-receipt"></i></a>
                            <a href="{{ route('receipts.pdf', $p->receipt) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-pdf"></i></a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$payments" />
    @else
        <x-erp.empty-state title="No vendor payments recorded" />
    @endif
</div>
@endsection
