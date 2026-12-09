@extends('layouts.app')
@section('title', $transporter->transporter_name)
@section('page_title', $transporter->transporter_name.' ('.$transporter->transporter_code.')')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('transporters.index') }}">Transporters</a></li>
    <li class="breadcrumb-item active">{{ $transporter->transporter_code }}</li>
@endsection
@section('page_actions')
    @can('ledgers.view')
        <a href="{{ route('ledgers.transporters', ['transporter_id' => $transporter->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-check me-1"></i> Ledger</a>
    @endcan
    @can('masters.manage')
        <a href="{{ route('transporters.edit', $transporter) }}" class="btn btn-light border btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
    @endcan
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <x-erp.card title="Transporter Profile">
            <div class="p-3 bg-light rounded-3 mb-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-semibold">Payable Balance</span>
                <span class="fs-5 fw-bold tabular-nums {{ bccomp($transporter->outstanding_balance, '0', 2) > 0 ? 'text-danger' : 'text-success' }}">
                    ₹{{ number_format((float) $transporter->outstanding_balance, 2) }}
                </span>
            </div>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Company</dt><dd class="col-sm-8">{{ $transporter->company_name ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Mobile</dt><dd class="col-sm-8">{{ $transporter->mobile }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt><dd class="col-sm-8">{{ $transporter->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">GST</dt><dd class="col-sm-8">{{ $transporter->gst_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">City</dt><dd class="col-sm-8">{{ $transporter->city?->name ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Terms</dt><dd class="col-sm-8">{{ $transporter->payment_terms }}</dd>
            </dl>
        </x-erp.card>

        <x-erp.card title="Fleet Vehicles ({{ $transporter->vehicles->count() }})">
            @if($transporter->vehicles->count())
                <ul class="list-group list-group-flush small">
                    @foreach($transporter->vehicles as $v)
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <div>
                                <div class="fw-semibold">{{ $v->vehicle_number }} — {{ $v->vehicle_type }}</div>
                                <div class="text-muted">Driver: {{ $v->driver_name ?? '—' }} ({{ $v->driver_mobile ?? '—' }})</div>
                            </div>
                            <x-erp.status-badge :status="$v->status" />
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-muted mb-0">No vehicles registered.</p>
            @endif
        </x-erp.card>
    </div>

    <div class="col-lg-7">
        <x-erp.card title="Dispatch History">
            @if($dispatches->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr><th>Dispatch #</th><th>Date</th><th>Booking / Dest</th><th class="text-end">Freight Cost</th><th>Status</th></tr>
                    </x-slot:head>
                    @foreach($dispatches as $d)
                        <tr>
                            <td><a href="{{ route('dispatches.show', $d) }}" class="fw-semibold text-decoration-none">{{ $d->dispatch_number }}</a></td>
                            <td class="small">{{ $d->dispatch_date->format('d M Y') }}</td>
                            <td class="small">{{ $d->booking?->booking_number }} → {{ $d->destination?->destinationCity?->name }}</td>
                            <td class="text-end tabular-nums">₹{{ number_format((float) $d->actual_transport_cost, 2) }}</td>
                            <td><x-erp.status-badge :status="$d->status" /></td>
                        </tr>
                    @endforeach
                </x-erp.table>
                <div class="mt-2">{{ $dispatches->links() }}</div>
            @else
                <p class="small text-muted mb-0">No dispatches yet.</p>
            @endif
        </x-erp.card>

        <x-erp.card title="Payment History">
            @if($payments->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr><th>Voucher #</th><th>Date</th><th>Mode</th><th class="text-end">Amount</th></tr>
                    </x-slot:head>
                    @foreach($payments as $p)
                        <tr>
                            <td class="fw-semibold">{{ $p->voucher_number }}</td>
                            <td class="small">{{ $p->payment_date->format('d M Y') }}</td>
                            <td class="small text-uppercase">{{ str_replace('_', ' ', $p->payment_mode) }}</td>
                            <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $p->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </x-erp.table>
                <div class="mt-2">{{ $payments->links() }}</div>
            @else
                <p class="small text-muted mb-0">No payments recorded yet.</p>
            @endif
        </x-erp.card>
    </div>
</div>
@endsection
