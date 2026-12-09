@extends('layouts.app')
@section('title', 'SaaS Subscription Reports')
@section('page_title', 'SaaS Revenue & Subscription Reports')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Super Admin</a></li>
    <li class="breadcrumb-item active">Reports</li>
@endsection

@section('content')
<x-erp.card title="Subscriptions by Plan">
    <x-erp.table>
        <x-slot:head><tr><th>Plan</th><th>Duration</th><th class="text-end">Price</th><th class="text-center">Total Subscriptions</th></tr></x-slot:head>
        @foreach($planBreakdown as $pl)
            <tr>
                <td class="fw-semibold">{{ $pl->name }}</td>
                <td>{{ $pl->validity_label }}</td>
                <td class="text-end tabular-nums">₹{{ number_format((float) $pl->discounted_price, 2) }}</td>
                <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $pl->subscriptions_count }}</span></td>
            </tr>
        @endforeach
    </x-erp.table>
</x-erp.card>

<x-erp.card title="All Subscription Payment Transactions">
    <x-erp.table>
        <x-slot:head><tr><th>Invoice #</th><th>Company</th><th>Plan</th><th>Offer</th><th class="text-end">Total (₹)</th><th>Status</th><th>Date</th></tr></x-slot:head>
        @foreach($payments as $p)
            <tr>
                <td class="fw-bold">{{ $p->invoice_number }}</td>
                <td>{{ $p->company?->name }}</td>
                <td>{{ $p->plan?->name }}</td>
                <td class="small">{{ $p->offer?->name ?? '—' }}</td>
                <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $p->total_amount, 2) }}</td>
                <td><x-erp.status-badge :status="$p->status" /></td>
                <td class="small">{{ ($p->paid_at ?? $p->created_at)?->format('d M Y H:i') }}</td>
            </tr>
        @endforeach
    </x-erp.table>
    <x-erp.pagination :paginator="$payments" />
</x-erp.card>
@endsection
