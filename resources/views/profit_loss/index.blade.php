@extends('layouts.app')
@section('title', 'Profit & Loss')
@section('page_title', 'Profit & Loss Management')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Profit &amp; Loss</li>
@endsection
@section('page_actions')
    @can('reports.export')
        <a href="{{ route('reports.pdf', array_merge(request()->query(), ['report_type' => 'profit_loss'])) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i> PDF</a>
        <a href="{{ route('reports.excel', array_merge(request()->query(), ['report_type' => 'profit_loss'])) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Vendor</label>
            <select name="vendor_id" class="form-select form-select-sm">
                <option value="">All Vendors</option>
                @foreach($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor_id') == $v->id)>{{ $v->vendor_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Apply</button>
            <a href="{{ route('profit-loss.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Booked Vendor Revenue</div><div class="fs-5 fw-bold tabular-nums text-primary">₹{{ number_format((float) $summary['booked_revenue'], 2) }}</div><div class="small text-muted">Cash Collected: ₹{{ number_format((float) $summary['cash_collected'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Transportation Cost</div><div class="fs-5 fw-bold tabular-nums text-danger">₹{{ number_format((float) $summary['transportation_cost'], 2) }}</div><div class="small text-muted">Paid to Transporters: ₹{{ number_format((float) $summary['transporter_paid'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Gross Profit</div><div class="fs-5 fw-bold tabular-nums text-success">₹{{ number_format((float) $summary['gross_profit'], 2) }}</div><div class="small text-muted">Revenue − Transporter Cost</div></div></div>
    <div class="col-md-3"><div class="kpi-card"><div class="small text-muted">Net Profit</div><div class="fs-5 fw-bold tabular-nums {{ bccomp($summary['net_profit'], '0', 2) >= 0 ? 'text-success' : 'text-danger' }}">₹{{ number_format((float) $summary['net_profit'], 2) }}</div><div class="small text-muted">After ₹{{ number_format((float) $summary['operational_expenses'], 2) }} Expenses</div></div></div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-booking" type="button">Booking-wise</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-route" type="button">Route-wise</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-product" type="button">Product-wise</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-transporter" type="button">Transporter-wise</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-monthly" type="button">Monthly Trend</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-booking">
        <div class="erp-card">
            <x-erp.table>
                <x-slot:head>
                    <tr><th>Booking #</th><th>Date</th><th>Vendor</th><th class="text-end">Revenue</th><th class="text-end">Transporter Cost</th><th class="text-end">Expenses</th><th class="text-end">Gross Profit</th><th class="text-end">Net Profit</th></tr>
                </x-slot:head>
                @foreach($bookingProfits as $row)
                    <tr>
                        <td><a href="{{ route('bookings.show', $row['booking']) }}" class="fw-semibold text-decoration-none">{{ $row['booking']->booking_number }}</a></td>
                        <td class="small">{{ $row['booking']->booking_date->format('d M Y') }}</td>
                        <td>{{ $row['booking']->vendor?->vendor_name }}</td>
                        <td class="text-end tabular-nums">₹{{ number_format((float) $row['revenue'], 2) }}</td>
                        <td class="text-end tabular-nums text-danger">₹{{ number_format((float) $row['transporter_cost'], 2) }}</td>
                        <td class="text-end tabular-nums text-muted">₹{{ number_format((float) $row['expenses'], 2) }}</td>
                        <td class="text-end tabular-nums text-success fw-semibold">₹{{ number_format((float) $row['gross_profit'], 2) }}</td>
                        <td class="text-end tabular-nums fw-bold {{ bccomp($row['net_profit'], '0', 2) >= 0 ? 'text-success' : 'text-danger' }}">₹{{ number_format((float) $row['net_profit'], 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-route">
        <div class="erp-card">
            <x-erp.table>
                <x-slot:head><tr><th>Route</th><th class="text-center">Bookings</th><th class="text-end">Vendor Revenue</th><th class="text-end">Transporter Cost</th><th class="text-end">Gross Profit</th></tr></x-slot:head>
                @foreach($routeProfits as $rp)
                    <tr>
                        <td class="fw-semibold">{{ $rp->origin_city }} → {{ $rp->destination_city }}</td>
                        <td class="text-center">{{ $rp->bookings_count }}</td>
                        <td class="text-end tabular-nums">₹{{ number_format((float) $rp->vendor_revenue, 2) }}</td>
                        <td class="text-end tabular-nums text-danger">₹{{ number_format((float) $rp->transporter_cost, 2) }}</td>
                        <td class="text-end tabular-nums text-success fw-bold">₹{{ number_format((float) $rp->gross_profit, 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-product">
        <div class="erp-card">
            <x-erp.table>
                <x-slot:head><tr><th>Product</th><th class="text-end">Total Qty</th><th class="text-end">Vendor Revenue</th><th class="text-end">Transporter Cost</th><th class="text-end">Gross Profit</th></tr></x-slot:head>
                @foreach($productProfits as $pp)
                    <tr>
                        <td class="fw-semibold">{{ $pp->product_name }}</td>
                        <td class="text-end tabular-nums">{{ number_format((float) $pp->total_qty, 2) }}</td>
                        <td class="text-end tabular-nums">₹{{ number_format((float) $pp->vendor_revenue, 2) }}</td>
                        <td class="text-end tabular-nums text-danger">₹{{ number_format((float) $pp->transporter_cost, 2) }}</td>
                        <td class="text-end tabular-nums text-success fw-bold">₹{{ number_format((float) $pp->gross_profit, 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-transporter">
        <div class="erp-card">
            <x-erp.table>
                <x-slot:head><tr><th>Transporter</th><th class="text-center">Dispatches</th><th class="text-end">Total Freight Cost</th></tr></x-slot:head>
                @foreach($transporterSummary as $ts)
                    <tr>
                        <td class="fw-semibold">{{ $ts->transporter_name }}</td>
                        <td class="text-center">{{ $ts->dispatch_count }}</td>
                        <td class="text-end tabular-nums text-danger fw-semibold">₹{{ number_format((float) $ts->total_cost, 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-monthly">
        <div class="erp-card">
            <x-erp.table>
                <x-slot:head><tr><th>Month</th><th class="text-center">Bookings</th><th class="text-end">Revenue</th><th class="text-end">Transporter Cost</th><th class="text-end">Expenses</th><th class="text-end">Gross Profit</th><th class="text-end">Net Profit</th></tr></x-slot:head>
                @foreach($monthlyTrend as $m)
                    <tr>
                        <td class="fw-semibold">{{ $m['period'] }}</td>
                        <td class="text-center">{{ $m['bookings'] }}</td>
                        <td class="text-end tabular-nums">₹{{ number_format($m['revenue'], 2) }}</td>
                        <td class="text-end tabular-nums text-danger">₹{{ number_format($m['cost'], 2) }}</td>
                        <td class="text-end tabular-nums text-muted">₹{{ number_format($m['expenses'], 2) }}</td>
                        <td class="text-end tabular-nums text-success">₹{{ number_format($m['gross_profit'], 2) }}</td>
                        <td class="text-end tabular-nums fw-bold">₹{{ number_format($m['net_profit'], 2) }}</td>
                    </tr>
                @endforeach
            </x-erp.table>
        </div>
    </div>
</div>
@endsection
