@extends('layouts.app')
@section('title', 'Operational Expenses')
@section('page_title', 'Operational Expenses')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Expenses</li>
@endsection
@section('page_actions')
    <a href="{{ route('expenses.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Record Expense</a>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Category</label>
            <select name="expense_category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('expense_category_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('expenses.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($expenses->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Expense #</th>
                    <th>Date</th>
                    <th>Category</th>
                    <th>Booking / Dispatch</th>
                    <th>Mode</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($expenses as $e)
                <tr>
                    <td class="fw-bold"><a href="{{ route('expenses.show', $e) }}" class="text-decoration-none">{{ $e->expense_number }}</a></td>
                    <td class="small">{{ $e->expense_date->format('d M Y') }}</td>
                    <td><span class="badge bg-secondary-subtle text-dark">{{ $e->category?->name }}</span></td>
                    <td class="small">
                        @if($e->booking)<a href="{{ route('bookings.show', $e->booking) }}">{{ $e->booking->booking_number }}</a>@else General @endif
                        @if($e->dispatch) / {{ $e->dispatch->dispatch_number }} @endif
                    </td>
                    <td class="small text-uppercase">{{ str_replace('_', ' ', $e->payment_mode) }}</td>
                    <td class="small text-muted">{{ Str::limit($e->description, 45) }}</td>
                    <td class="text-end tabular-nums fw-bold text-danger">₹{{ number_format((float) $e->amount, 2) }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('expenses.edit', $e) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('expenses.destroy', $e) }}" class="d-inline" data-confirm="Delete expense {{ $e->expense_number }}?">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$expenses" />
    @else
        <x-erp.empty-state title="No operational expenses recorded" />
    @endif
</div>
@endsection
