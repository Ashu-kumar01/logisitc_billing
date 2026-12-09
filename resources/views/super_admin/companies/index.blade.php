@extends('layouts.app')
@section('title', 'Companies & Tenants')
@section('page_title', 'Registered Companies')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Super Admin</a></li>
    <li class="breadcrumb-item active">Companies</li>
@endsection
@section('page_actions')
    <a href="{{ route('super-admin.companies.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-building-add me-1"></i> Register New Company</a>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Company name, code, email...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Workspace Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['active', 'inactive', 'suspended'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Subscription</label>
            <select name="subscription_status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['active', 'trial', 'expired', 'cancelled'] as $st)<option value="{{ $st }}" @selected(request('subscription_status') === $st)>{{ ucfirst($st) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('super-admin.companies.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($companies->count())
        <x-erp.table>
            <x-slot:head>
                <tr><th>Company Code</th><th>Company Name</th><th>Contact</th><th>Plan</th><th>Expiry</th><th>Users</th><th>Subscription</th><th>Status</th><th class="text-end">Actions</th></tr>
            </x-slot:head>
            @foreach($companies as $c)
                <tr>
                    <td><code>{{ $c->company_code }}</code></td>
                    <td class="fw-bold"><a href="{{ route('super-admin.companies.show', $c) }}" class="text-decoration-none">{{ $c->name }}</a></td>
                    <td class="small">{{ $c->email }}<div class="text-muted">{{ $c->mobile }}</div></td>
                    <td class="small">{{ $c->currentPlan?->name ?? 'Trial' }}</td>
                    <td class="small">{{ $c->subscription_ends_at?->format('d M Y') ?? '—' }}</td>
                    <td class="small">{{ $c->users_count }}</td>
                    <td><x-erp.status-badge :status="$c->subscription_status" /></td>
                    <td><x-erp.status-badge :status="$c->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('super-admin.companies.show', $c) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('super-admin.companies.edit', $c) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('super-admin.companies.toggle-status', $c) }}" class="d-inline" data-confirm="Change status for {{ $c->name }}?">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-{{ $c->status === 'active' ? 'warning' : 'success' }}" title="{{ $c->status === 'active' ? 'Suspend' : 'Activate' }}">
                                <i class="bi bi-{{ $c->status === 'active' ? 'pause-circle' : 'play-circle' }}"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$companies" />
    @else
        <x-erp.empty-state title="No companies registered" />
    @endif
</div>
@endsection
