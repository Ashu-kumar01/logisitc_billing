@extends('layouts.app')
@section('title', 'Super Admin Dashboard')
@section('page_title', 'SaaS Platform Overview')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Super Admin</li>
@endsection
@section('page_actions')
    <a href="{{ route('super-admin.companies.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-building-add me-1"></i> Register Company</a>
    <a href="{{ route('super-admin.offers.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-ticket-perforated me-1"></i> Manage Offers</a>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="dash-kpi dash-kpi-primary">
            <div class="small text-muted fw-semibold">Registered Companies</div>
            <div class="fs-3 fw-bold tabular-nums">{{ $totalCompanies }}</div>
            <div class="small text-muted">Active: <strong class="text-success">{{ $activeCompanies }}</strong> · Trial: <strong class="text-primary">{{ $trialCompanies }}</strong> · Exp: <strong class="text-danger">{{ $expiredCompanies }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dash-kpi dash-kpi-indigo">
            <div class="small text-muted fw-semibold">Total Subscribers (Users)</div>
            <div class="fs-3 fw-bold tabular-nums">{{ $totalSubscribers }}</div>
            <div class="small text-muted">Across all tenant workspaces</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dash-kpi dash-kpi-success">
            <div class="small text-muted fw-semibold">Total SaaS Revenue</div>
            <div class="fs-3 fw-bold tabular-nums text-success">₹{{ number_format((float) $totalSaasRevenue, 2) }}</div>
            <div class="small text-muted">This Month: <strong>₹{{ number_format((float) $monthlySaasRevenue, 2) }}</strong></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dash-kpi dash-kpi-danger">
            <div class="small text-muted fw-semibold">Plans &amp; Active Offers</div>
            <div class="fs-3 fw-bold tabular-nums">{{ $plansCount }} / {{ $offersCount }}</div>
            <div class="small"><a href="{{ route('super-admin.plans.index') }}" class="text-decoration-none">Configure Plans</a> · <a href="{{ route('super-admin.offers.index') }}" class="text-decoration-none">Offers</a></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <x-erp.card title="Registered Companies">
            <x-slot:headerActions><a href="{{ route('super-admin.companies.index') }}" class="btn btn-sm btn-light border">View All</a></x-slot:headerActions>
            <x-erp.table>
                <x-slot:head>
                    <tr><th>Company</th><th>Plan</th><th>Expires</th><th>Users</th><th>Status</th><th class="text-end">Action</th></tr>
                </x-slot:head>
                @foreach($recentCompanies as $c)
                    <tr>
                        <td>
                            <a href="{{ route('super-admin.companies.show', $c) }}" class="fw-bold text-decoration-none">{{ $c->name }}</a>
                            <div class="small text-muted"><code>{{ $c->company_code }}</code> · {{ $c->email }}</div>
                        </td>
                        <td class="small">{{ $c->currentPlan?->name ?? 'Trial' }}</td>
                        <td class="small">{{ $c->subscription_ends_at?->format('d M Y') ?? '—' }}</td>
                        <td class="small">{{ $c->users_count }}</td>
                        <td><x-erp.status-badge :status="$c->subscription_status" /></td>
                        <td class="text-end"><a href="{{ route('super-admin.companies.show', $c) }}" class="btn btn-sm btn-light border">Manage</a></td>
                    </tr>
                @endforeach
            </x-erp.table>
        </x-erp.card>
    </div>

    <div class="col-lg-5">
        <x-erp.card title="Recent Subscription Payments">
            <x-slot:headerActions><a href="{{ route('super-admin.reports') }}" class="btn btn-sm btn-light border">Reports</a></x-slot:headerActions>
            @forelse($recentPayments as $p)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div>
                        <div class="fw-bold">{{ $p->invoice_number }} — {{ $p->company?->name }}</div>
                        <div class="text-muted">{{ $p->plan?->name }} · {{ $p->created_at->format('d M Y') }}</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold tabular-nums">₹{{ number_format((float) $p->total_amount, 2) }}</div>
                        <x-erp.status-badge :status="$p->status" />
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">No gateway payments recorded yet.</p>
            @endforelse
        </x-erp.card>

        <x-erp.card title="Recent Renewals">
            @foreach($recentRenewals as $ren)
                <div class="d-flex justify-content-between border-bottom py-2 small">
                    <div>
                        <strong>{{ $ren->company?->name }}</strong>
                        <div class="text-muted">{{ $ren->plan?->name }}</div>
                    </div>
                    <div class="text-end">
                        <div>Ends: {{ $ren->ends_at->format('d M Y') }}</div>
                        <x-erp.status-badge :status="$ren->status" />
                    </div>
                </div>
            @endforeach
        </x-erp.card>
    </div>
</div>
@endsection
