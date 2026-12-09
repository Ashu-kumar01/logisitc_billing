@extends('layouts.app')
@section('title', 'Billing & Backups')
@section('page_title', 'Subscription History, Invoices & Backups')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Billing &amp; Backups</li>
@endsection
@section('page_actions')
    <a href="{{ route('subscription.plans') }}" class="btn btn-primary btn-sm"><i class="bi bi-stars me-1"></i> Upgrade / Renew Plan</a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Current Plan</div><div class="fs-5 fw-bold">{{ $company->currentPlan?->name ?? 'Trial' }}</div><x-erp.status-badge :status="$company->subscription_status" /></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Subscription Period</div><div class="fs-6 fw-bold">{{ $company->subscription_starts_at?->format('d M Y') ?? '—' }} → {{ $company->subscription_ends_at?->format('d M Y') ?? '—' }}</div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="small text-muted">Last Isolated Backup</div><div class="fs-6 fw-bold">{{ $company->last_backup_at?->format('d M Y, H:i') ?? 'Not taken yet' }}</div></div></div>
</div>

<x-erp.card title="Payment History &amp; Subscription Invoices">
    @if($payments->count())
        <x-erp.table>
            <x-slot:head>
                <tr><th>Invoice #</th><th>Plan</th><th>Order ID</th><th class="text-end">Subtotal</th><th class="text-end">Discount</th><th class="text-end">Total Paid</th><th>Status</th><th>Date</th><th class="text-end">Invoice PDF</th></tr>
            </x-slot:head>
            @foreach($payments as $p)
                <tr>
                    <td class="fw-bold">{{ $p->invoice_number }}</td>
                    <td>{{ $p->plan?->name }}</td>
                    <td><code>{{ $p->gateway_order_id }}</code></td>
                    <td class="text-end tabular-nums">₹{{ number_format((float) $p->subtotal, 2) }}</td>
                    <td class="text-end tabular-nums text-success">₹{{ number_format((float) $p->discount_amount, 2) }}</td>
                    <td class="text-end tabular-nums fw-bold">₹{{ number_format((float) $p->total_amount, 2) }}</td>
                    <td><x-erp.status-badge :status="$p->status" /></td>
                    <td class="small">{{ ($p->paid_at ?? $p->created_at)?->format('d M Y') }}</td>
                    <td class="text-end">
                        @if($p->status === 'paid')
                            <a href="{{ route('subscription.invoice.pdf', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-pdf"></i> PDF</a>
                        @else — @endif
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$payments" />
    @else
        <x-erp.empty-state title="No subscription payments recorded yet" />
    @endif
</x-erp.card>

<x-erp.card title="Isolated Company Database Backups">
    <x-slot:headerActions>
        @if(!$company->isSubscriptionExpired())
            <form method="POST" action="{{ route('company.backup.create') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-dark"><i class="bi bi-cloud-download me-1"></i> Create Backup Snapshot</button>
            </form>
        @else
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#subscriptionUpgradeModal"><i class="bi bi-lock-fill me-1"></i> Backup Locked</button>
        @endif
    </x-slot:headerActions>

    @if($backups->count())
        <x-erp.table>
            <x-slot:head><tr><th>Backup File</th><th>Created At</th><th class="text-end">Size</th><th class="text-end">Download</th></tr></x-slot:head>
            @foreach($backups as $b)
                <tr>
                    <td class="fw-semibold"><code>{{ $b->file_name }}</code></td>
                    <td class="small">{{ $b->created_at->format('d M Y, H:i') }}</td>
                    <td class="text-end small">{{ number_format($b->file_size / 1024, 1) }} KB</td>
                    <td class="text-end">
                        <a href="{{ route('company.backup.download', $b) }}" class="btn btn-sm btn-light border"><i class="bi bi-download"></i></a>
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
    @else
        <p class="small text-muted mb-0">No manual backups created yet.</p>
    @endif
</x-erp.card>
@endsection
