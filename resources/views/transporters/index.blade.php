@extends('layouts.app')
@section('title', 'Transporters')
@section('page_title', 'Transporter Management')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Transporters</li>
@endsection
@section('page_actions')
    @can('masters.manage')
        <a href="{{ route('transporters.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Transporter</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Code, name, company, mobile...">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('transporters.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($transporters->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Code</th>
                    <th>Transporter / Company</th>
                    <th>Mobile</th>
                    <th>City</th>
                    <th class="text-center">Vehicles</th>
                    <th class="text-end">Payable Balance</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($transporters as $t)
                <tr>
                    <td><code>{{ $t->transporter_code }}</code></td>
                    <td>
                        <a href="{{ route('transporters.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->transporter_name }}</a>
                        @if($t->company_name)<div class="small text-muted">{{ $t->company_name }}</div>@endif
                    </td>
                    <td>{{ $t->mobile }}</td>
                    <td>{{ $t->city?->name ?? '—' }}</td>
                    <td class="text-center"><span class="badge bg-secondary-subtle text-dark">{{ $t->vehicles_count }}</span></td>
                    <td class="text-end tabular-nums fw-semibold {{ bccomp($t->outstanding_balance, '0', 2) > 0 ? 'text-danger' : 'text-success' }}">
                        ₹{{ number_format((float) $t->outstanding_balance, 2) }}
                    </td>
                    <td><x-erp.status-badge :status="$t->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('transporters.show', $t) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                        @can('ledgers.view')
                            <a href="{{ route('ledgers.transporters', ['transporter_id' => $t->id]) }}" class="btn btn-sm btn-light border" title="Ledger"><i class="bi bi-journal-check"></i></a>
                        @endcan
                        @can('masters.manage')
                            <a href="{{ route('transporters.edit', $t) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('transporters.destroy', $t) }}" class="d-inline" data-confirm="Delete transporter {{ $t->transporter_name }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$transporters" />
    @else
        <x-erp.empty-state title="No transporters found" />
    @endif
</div>
@endsection
