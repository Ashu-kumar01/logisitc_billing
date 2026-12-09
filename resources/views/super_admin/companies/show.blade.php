@extends('layouts.app')
@section('title', $company->name)
@section('page_title', $company->name.' ('.$company->company_code.')')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.companies.index') }}">Companies</a></li>
    <li class="breadcrumb-item active">{{ $company->company_code }}</li>
@endsection
@section('page_actions')
    <a href="{{ route('super-admin.companies.edit', $company) }}" class="btn btn-light border btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
    <form method="POST" action="{{ route('super-admin.companies.toggle-status', $company) }}" class="d-inline">
        @csrf @method('PATCH')
        <button type="submit" class="btn btn-sm btn-{{ $company->status === 'active' ? 'warning' : 'success' }}">
            {{ $company->status === 'active' ? 'Suspend Company' : 'Activate Company' }}
        </button>
    </form>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <x-erp.card title="Company &amp; Subscription Info">
            <dl class="row small mb-3">
                <dt class="col-sm-4 text-muted">Company Code</dt><dd class="col-sm-8"><code>{{ $company->company_code }}</code></dd>
                <dt class="col-sm-4 text-muted">Email / Mobile</dt><dd class="col-sm-8">{{ $company->email }} / {{ $company->mobile }}</dd>
                <dt class="col-sm-4 text-muted">Address</dt><dd class="col-sm-8">{{ $company->address ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Status</dt><dd class="col-sm-8"><x-erp.status-badge :status="$company->status" /></dd>
                <dt class="col-sm-4 text-muted">Plan</dt><dd class="col-sm-8 fw-bold">{{ $company->currentPlan?->name ?? 'Trial' }} (<x-erp.status-badge :status="$company->subscription_status" />)</dd>
                <dt class="col-sm-4 text-muted">Validity</dt><dd class="col-sm-8">{{ $company->subscription_starts_at?->format('d M Y') }} → {{ $company->subscription_ends_at?->format('d M Y') }}</dd>
            </dl>

            <form method="POST" action="{{ route('super-admin.companies.upgrade', $company) }}" class="border-top pt-3">
                @csrf
                <div class="fw-bold small mb-2">Upgrade / Renew Company Plan Manually</div>
                <div class="row g-2">
                    <div class="col-7">
                        <select name="subscription_plan_id" class="form-select form-select-sm" required>
                            @foreach($plans as $pl)
                                <option value="{{ $pl->id }}" @selected($company->current_plan_id == $pl->id)>{{ $pl->name }} (₹{{ number_format((float) $pl->discounted_price, 0) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm">Activate Plan</button>
                    </div>
                </div>
            </form>
        </x-erp.card>

        <x-erp.card title="Isolated Tenant Backups">
            <x-slot:headerActions>
                <form method="POST" action="{{ route('super-admin.companies.backup', $company) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-dark"><i class="bi bi-cloud-download me-1"></i> Backup Now</button>
                </form>
            </x-slot:headerActions>
            @forelse($company->backups as $b)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div><code>{{ $b->file_name }}</code><div class="text-muted">{{ $b->created_at->format('d M Y H:i') }}</div></div>
                    <a href="{{ route('super-admin.companies.backup.download', [$company, $b]) }}" class="btn btn-sm btn-light border"><i class="bi bi-download"></i></a>
                </div>
            @empty
                <p class="small text-muted mb-0">No backups created yet.</p>
            @endforelse
        </x-erp.card>
    </div>

    <div class="col-lg-7">
        <x-erp.card title="Company Users &amp; Staff ({{ $company->users->count() }})">
            <x-erp.table>
                <x-slot:head><tr><th>Name</th><th>Email / Login ID</th><th>Role</th><th>Status</th></tr></x-slot:head>
                @foreach($company->users as $u)
                    <tr>
                        <td class="fw-semibold">{{ $u->name }}</td>
                        <td class="small">{{ $u->email }} @if($u->username)<div><code>{{ $u->username }}</code></div>@endif</td>
                        <td><span class="badge bg-info-subtle text-info-emphasis">{{ $u->role?->name }}</span></td>
                        <td><x-erp.status-badge :status="$u->is_active ? 'active' : 'inactive'" /></td>
                    </tr>
                @endforeach
            </x-erp.table>
        </x-erp.card>

        <x-erp.card title="Subscription &amp; Payment History">
            @if($company->subscriptionPayments->count())
                <x-erp.table>
                    <x-slot:head><tr><th>Invoice #</th><th>Plan</th><th class="text-end">Total (₹)</th><th>Status</th><th>Date</th></tr></x-slot:head>
                    @foreach($company->subscriptionPayments as $sp)
                        <tr>
                            <td class="fw-bold">{{ $sp->invoice_number }}</td>
                            <td>{{ $sp->plan?->name }}</td>
                            <td class="text-end tabular-nums">₹{{ number_format((float) $sp->total_amount, 2) }}</td>
                            <td><x-erp.status-badge :status="$sp->status" /></td>
                            <td class="small">{{ $sp->created_at->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </x-erp.table>
            @else
                <p class="small text-muted mb-0">No payments recorded yet.</p>
            @endif
        </x-erp.card>
    </div>
</div>
@endsection
