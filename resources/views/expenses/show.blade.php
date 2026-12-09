@extends('layouts.app')
@section('title', $expense->expense_number)
@section('page_title', 'Expense '.$expense->expense_number)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    <li class="breadcrumb-item active">{{ $expense->expense_number }}</li>
@endsection
@section('content')
<x-erp.card title="Expense Details">
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">Category</dt><dd class="col-sm-9">{{ $expense->category?->name }}</dd>
        <dt class="col-sm-3 text-muted">Date</dt><dd class="col-sm-9">{{ $expense->expense_date->format('d M Y') }}</dd>
        <dt class="col-sm-3 text-muted">Amount</dt><dd class="col-sm-9 fw-bold text-danger">₹{{ number_format((float) $expense->amount, 2) }}</dd>
        <dt class="col-sm-3 text-muted">Booking / Dispatch</dt><dd class="col-sm-9">{{ $expense->booking?->booking_number ?? 'General' }} {{ $expense->dispatch ? '/ '.$expense->dispatch->dispatch_number : '' }}</dd>
        <dt class="col-sm-3 text-muted">Description</dt><dd class="col-sm-9">{{ $expense->description ?? '—' }}</dd>
        @if($expense->attachment_path)
            <dt class="col-sm-3 text-muted">Attachment</dt><dd class="col-sm-9"><a href="{{ asset('storage/'.$expense->attachment_path) }}" target="_blank">View Attachment</a></dd>
        @endif
    </dl>
</x-erp.card>
@endsection
