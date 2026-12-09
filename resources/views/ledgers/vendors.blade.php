@extends('layouts.app')
@section('title', 'Vendor Ledger')
@section('page_title', 'Vendor Account Ledger')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Vendor Ledger</li>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Select Vendor</label>
            <select name="vendor_id" class="form-select form-select-sm" required>
                <option value="">Choose a vendor...</option>
                @foreach($vendors as $v)
                    <option value="{{ $v->id }}" @selected(request('vendor_id') == $v->id)>{{ $v->vendor_name }} ({{ $v->vendor_code }})</option>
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
            <a href="{{ route('ledgers.vendors') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

@if($selectedVendor)
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Total Debits (Billed + Refunds)</div><div class="fs-5 fw-bold tabular-nums">₹{{ number_format((float) $totals['debit'], 2) }}</div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Total Credits (Collections + Reversals)</div><div class="fs-5 fw-bold tabular-nums text-success">₹{{ number_format((float) $totals['credit'], 2) }}</div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Closing Receivable Balance</div><div class="fs-5 fw-bold tabular-nums text-danger">₹{{ number_format((float) $totals['closing'], 2) }}</div></div></div>
</div>

<div class="erp-card">
    <div class="erp-card-header">
        <span class="fw-bold">Ledger Statement: {{ $selectedVendor->vendor_name }}</span>
        <div class="d-flex gap-2">
            <a href="{{ route('vendors.statement-pdf', ['vendor' => $selectedVendor->id, 'from_date' => request('from_date'), 'to_date' => request('to_date')]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-eye me-1"></i> View Complete PDF
            </a>
            <a href="{{ route('vendors.statement-pdf', ['vendor' => $selectedVendor->id, 'from_date' => request('from_date'), 'to_date' => request('to_date'), 'download' => 1]) }}" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-file-pdf me-1"></i> Download PDF
            </a>
        </div>
    </div>
    @if($entries->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Date</th>
                    <th>Voucher #</th>
                    <th>Type</th>
                    <th>Particulars</th>
                    <th class="text-end">Debit (₹)</th>
                    <th class="text-end">Credit (₹)</th>
                    <th class="text-end">Balance (₹)</th>
                </tr>
            </x-slot:head>
            @foreach($entries as $e)
                <tr>
                    <td class="small">{{ $e->entry_date->format('d M Y') }}</td>
                    <td class="fw-semibold small">{{ $e->voucher_number ?? '—' }}</td>
                    <td><span class="badge bg-light text-dark border text-uppercase">{{ $e->reference_type }}</span></td>
                    <td class="small">{{ $e->particulars }}</td>
                    <td class="text-end tabular-nums">{{ bccomp((string) $e->debit, '0', 2) > 0 ? '₹'.number_format((float) $e->debit, 2) : '—' }}</td>
                    <td class="text-end tabular-nums text-success">{{ bccomp((string) $e->credit, '0', 2) > 0 ? '₹'.number_format((float) $e->credit, 2) : '—' }}</td>
                    <td class="text-end tabular-nums fw-bold">₹{{ number_format((float) $e->balance_after, 2) }}</td>
                </tr>
            @endforeach
        </x-erp.table>
    @else
        <x-erp.empty-state title="No ledger transactions found for this period" />
    @endif
</div>
@else
    <x-erp.card><p class="text-muted small mb-0">Select a vendor above to inspect their debit/credit statement and running outstanding balance.</p></x-erp.card>
@endif
@endsection
