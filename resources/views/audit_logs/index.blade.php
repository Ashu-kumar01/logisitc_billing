@extends('layouts.app')
@section('title', 'Audit Logs')
@section('page_title', 'System & Financial Audit Trail')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Audit Logs</li>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">User</label>
            <select name="user_id" class="form-select form-select-sm">
                <option value="">All Users</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Action</label>
            <input type="text" name="action" value="{{ request('action') }}" class="form-control form-control-sm" placeholder="e.g. booking_created">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">From</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">To</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('audit-logs.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($logs->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP Address</th>
                </tr>
            </x-slot:head>
            @foreach($logs as $log)
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                    <td class="small fw-semibold">{{ $log->user?->name ?? 'System' }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td class="small">{{ $log->description }}</td>
                    <td class="small text-muted">{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$logs" />
    @else
        <x-erp.empty-state title="No audit logs matched your filter" />
    @endif
</div>
@endsection
