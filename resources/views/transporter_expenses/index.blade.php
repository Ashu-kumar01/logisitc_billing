@extends('layouts.app')
@section('title', 'Transporter Billing')
@section('page_title', 'Transporter Expenses & Payables')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Transporter Billing</li>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Transporter</label>
            <select name="transporter_id" class="form-select form-select-sm">
                <option value="">All Transporters</option>
                @foreach($transporters as $t)<option value="{{ $t->id }}" @selected(request('transporter_id') == $t->id)>{{ $t->transporter_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Payment Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['unpaid', 'partial', 'paid'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('transporter-expenses.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($expenses->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Dispatch #</th>
                    <th>Date</th>
                    <th>Transporter</th>
                    <th>Booking / Dest</th>
                    <th class="text-end">Total Bill</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Balance</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </x-slot:head>
            @foreach($expenses as $exp)
                <tr>
                    <td class="fw-bold"><a href="{{ route('dispatches.show', $exp->dispatch) }}" class="text-decoration-none">{{ $exp->dispatch?->dispatch_number }}</a></td>
                    <td class="small">{{ $exp->expense_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $exp->transporter?->transporter_name }}</td>
                    <td class="small">{{ $exp->dispatch?->booking?->booking_number }} → {{ $exp->dispatch?->destination?->destinationCity?->name }}</td>
                    <td class="text-end tabular-nums">₹{{ number_format((float) $exp->total_amount, 2) }}</td>
                    <td class="text-end tabular-nums text-success">₹{{ number_format((float) $exp->paid_amount, 2) }}</td>
                    <td class="text-end tabular-nums text-danger fw-semibold">₹{{ number_format((float) $exp->balance_amount, 2) }}</td>
                    <td><x-erp.status-badge :status="$exp->status" /></td>
                    <td class="text-end"><a href="{{ route('transporter-expenses.show', $exp) }}" class="btn btn-sm btn-primary">Manage / Pay</a></td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$expenses" />
    @else
        <x-erp.empty-state title="No transporter expenses found" />
    @endif
</div>
@endsection
