@extends('layouts.app')
@section('title', $user->name)
@section('page_title', $user->name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Details</li>
@endsection
@section('page_actions')
    @can('users.manage')
        <a href="{{ route('users.edit', $user) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
    @endcan
@endsection

@section('content')
<div class="row g-3">
    <div class="col-md-5">
        <x-erp.card title="Profile & Role">
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-muted">Email</dt><dd class="col-sm-8">{{ $user->email }}</dd>
                <dt class="col-sm-4 text-muted">Phone</dt><dd class="col-sm-8">{{ $user->phone ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Role</dt><dd class="col-sm-8">{{ $user->role?->name ?? 'N/A' }}</dd>
                <dt class="col-sm-4 text-muted">Status</dt><dd class="col-sm-8"><x-erp.status-badge :status="$user->is_active ? 'active' : 'inactive'" /></dd>
                <dt class="col-sm-4 text-muted">Last Login</dt><dd class="col-sm-8">{{ $user->last_login_at?->format('d M Y, H:i') ?? 'Never' }}</dd>
            </dl>
        </x-erp.card>
    </div>
    <div class="col-md-7">
        <x-erp.card title="Recent Activity Logs">
            @if($recentLogs->count())
                <div class="list-group list-group-flush small">
                    @foreach($recentLogs as $log)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between">
                                <span class="fw-semibold">{{ $log->action }}</span>
                                <span class="text-muted">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            <div class="text-muted">{{ $log->description }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted small mb-0">No recent activity recorded.</p>
            @endif
        </x-erp.card>
    </div>
</div>
@endsection
