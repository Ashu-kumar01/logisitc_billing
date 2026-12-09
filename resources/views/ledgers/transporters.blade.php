@extends('layouts.app')
@section('title', 'Transporter Ledger')
@section('page_title', 'Transporter Payable Ledger')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Transporter Ledger</li>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Select Transporter</label>
            <select name="transporter_id" class="form-select form-select-sm" required>
                <option value="">Choose a transporter...</option>
                @foreach($transporters as $t)
                    <option value="{{ $t->id }}" @selected(request('transporter_id') == $t->id)>{{ $t->transporter_name }} ({{ $t->transporter_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Load Statement</button>
            <a href="{{ route('ledgers.transporters') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

@if($selectedTransporter)
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Total Freight Liabilities (Credit)</div><div class="fs-5 fw-bold tabular-nums">₹{{ number_format((float) $totals['credit'], 2) }}</div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Total Paid (Debit)</div><div class="fs-5 fw-bold tabular-nums text-success">₹{{ number_format((float) $totals['debit'], 2) }}</div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Closing Payable Balance</div><div class="fs-5 fw-bold tabular-nums text-danger">₹{{ number_format((float) $totals['closing'], 2) }}</div></div></div>
</div>

<div class="erp-card">
    <div class="erp-card-header">
        <span class="fw-bold">Ledger Statement: {{ $selectedTransporter->transporter_name }}</span>
    </div>
    @if($entries->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Date</th>
                    <th>Voucher #</th>
                    <th>Type</th>
                    <th>Particulars</th>
                    <th class="text-end">Credit / Payable (₹)</th>
                    <th class="text-end">Debit / Paid (₹)</th>
                    <th class="text-end">Balance (₹)</th>
                </tr>
            </x-slot:head>
            @foreach($entries as $e)
                <tr>
                    <td class="small">{{ $e->entry_date->format('d M Y') }}</td>
                    <td class="fw-semibold small">{{ $e->voucher_number ?? '—' }}</td>
                    <td><span class="badge bg-light text-dark border text-uppercase">{{ $e->reference_type }}</span></td>
                    <td class="small">{{ $e->particulars }}</td>
                    <td class="text-end tabular-nums">{{ bccomp((string) $e->credit, '0', 2) > 0 ? '₹'.number_format((float) $e->credit, 2) : '—' }}</td>
                    <td class="text-end tabular-nums text-success">{{ bccomp((string) $e->debit, '0', 2) > 0 ? '₹'.number_format((float) $e->debit, 2) : '—' }}</td>
                    <td class="text-end tabular-nums fw-bold">₹{{ number_format((float) $e->balance_after, 2) }}</td>
                </tr>
            @endforeach
        </x-erp.table>
    @else
        <x-erp.empty-state title="No ledger transactions found for this period" />
    @endif
</div>
@else
    <x-erp.card><p class="text-muted small mb-0">Select a transporter above to inspect their freight bills, payments, and payable balance.</p></x-erp.card>
@endif
@endsection
