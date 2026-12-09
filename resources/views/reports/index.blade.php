@extends('layouts.app')
@section('title', 'ERP Reports')
@section('page_title', $reportTitle)
@section('breadcrumbs')
    <li class="breadcrumb-item active">Reports</li>
@endsection
@section('page_actions')
    <button type="button" onclick="window.print()" class="btn btn-light border btn-sm"><i class="bi bi-printer me-1"></i> Print Report</button>
    @if(!($subscriptionExpired ?? false) && auth()->user()->hasPermission('reports.export'))
        <a href="{{ route('reports.pdf', array_merge(request()->query(), ['stream' => 1])) }}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i> View PDF</a>
        <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i> Export PDF</a>
        <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel (.xlsx)</a>
    @elseif($subscriptionExpired ?? false)
        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#subscriptionUpgradeModal"><i class="bi bi-lock-fill me-1"></i> Export PDF</button>
        <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#subscriptionUpgradeModal"><i class="bi bi-lock-fill me-1"></i> Export Excel (.xlsx)</button>
    @endif
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Report Type</label>
            <select name="report_type" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($reportTypes as $key => $label)
                    <option value="{{ $key }}" @selected($activeType === $key)>{{ $label }}</option>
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
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Vendor</label>
            <select name="vendor_id" class="form-select form-select-sm">
                <option value="">All Vendors</option>
                @foreach($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor_id') == $v->id)>{{ $v->vendor_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Transporter</label>
            <select name="transporter_id" class="form-select form-select-sm">
                <option value="">All Transporters</option>
                @foreach($transporters as $t)<option value="{{ $t->id }}" @selected(request('transporter_id') == $t->id)>{{ $t->transporter_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-primary btn-sm">Run</button>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Product</label>
            <select name="product_id" class="form-select form-select-sm">
                <option value="">All Products</option>
                @foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->product_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">City / Origin</label>
            <select name="city_id" class="form-select form-select-sm">
                <option value="">All Cities</option>
                @foreach($cities as $c)<option value="{{ $c->id }}" @selected(request('city_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Destination City</label>
            <select name="destination_city_id" class="form-select form-select-sm">
                <option value="">All Destinations</option>
                @foreach($cities as $c)<option value="{{ $c->id }}" @selected(request('destination_city_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <input type="text" name="status" value="{{ request('status') }}" class="form-control form-control-sm" placeholder="e.g. delivered">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Payment Mode</label>
            <select name="payment_mode" class="form-select form-select-sm">
                <option value="">All Modes</option>
                @foreach(['cash','upi','bank_transfer','cheque','other'] as $m)
                    <option value="{{ $m }}" @selected(request('payment_mode') === $m)>{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <a href="{{ route('reports.index', ['report_type' => $activeType]) }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    <div class="erp-card-header">
        <span class="fw-bold">{{ $reportTitle }}</span>
        <span class="badge bg-secondary-subtle text-dark">{{ count($rows) }} records</span>
    </div>
    @if(count($rows))
        <x-erp.table>
            <x-slot:head>
                <tr>
                    @foreach($columns as $col)
                        <th>{{ $col }}</th>
                    @endforeach
                </tr>
            </x-slot:head>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td class="small tabular-nums">{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-erp.table>
    @else
        <x-erp.empty-state title="No records matched the selected report filters" />
    @endif
</div>
@endsection
