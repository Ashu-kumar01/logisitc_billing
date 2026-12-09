@extends('layouts.app')
@section('title', 'Vendors')
@section('page_title', 'Vendor Management')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Vendors</li>
@endsection
@section('page_actions')
    @can('masters.manage')
        <a href="{{ route('vendors.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Vendor</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Code, name, mobile, GST...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">City</label>
            <select name="city_id" class="form-select form-select-sm">
                <option value="">All Cities</option>
                @foreach($cities as $c)
                    <option value="{{ $c->id }}" @selected(request('city_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('vendors.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($vendors->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Code</th>
                    <th>Vendor Name</th>
                    <th>Contact / Mobile</th>
                    <th>City</th>
                    <th>Payment Terms</th>
                    <th class="text-end">Outstanding</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($vendors as $v)
                <tr>
                    <td class="fw-semibold"><code>{{ $v->vendor_code }}</code></td>
                    <td>
                        <a href="{{ route('vendors.show', $v) }}" class="fw-semibold text-decoration-none">{{ $v->vendor_name }}</a>
                        @if($v->gst_number)<div class="small text-muted">GST: {{ $v->gst_number }}</div>@endif
                    </td>
                    <td>
                        <div>{{ $v->mobile }}</div>
                        @if($v->contact_person)<div class="small text-muted">{{ $v->contact_person }}</div>@endif
                    </td>
                    <td>{{ $v->city?->name ?? '—' }}</td>
                    <td class="small">{{ $v->payment_terms }}</td>
                    <td class="text-end tabular-nums fw-semibold {{ bccomp($v->outstanding_balance, '0', 2) > 0 ? 'text-danger' : 'text-success' }}">
                        ₹{{ number_format((float) $v->outstanding_balance, 2) }}
                    </td>
                    <td><x-erp.status-badge :status="$v->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('vendors.show', $v) }}" class="btn btn-sm btn-light border" title="View"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('vendors.statement-pdf', $v) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Statement PDF"><i class="bi bi-file-pdf"></i></a>
                        @can('ledgers.view')
                            <a href="{{ route('ledgers.vendors', ['vendor_id' => $v->id]) }}" class="btn btn-sm btn-light border" title="Ledger"><i class="bi bi-journal-text"></i></a>
                        @endcan
                        @can('masters.manage')
                            <a href="{{ route('vendors.edit', $v) }}" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('vendors.destroy', $v) }}" class="d-inline" data-confirm="Delete vendor {{ $v->vendor_name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$vendors" />
    @else
        <x-erp.empty-state title="No vendors found" />
    @endif
</div>
@endsection
