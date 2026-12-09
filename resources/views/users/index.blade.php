@extends('layouts.app')
@section('title', 'Users')
@section('page_title', 'User Management')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Users</li>
@endsection
@section('page_actions')
    @can('users.manage')
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i> Add User</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, email, or phone...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Role</label>
            <select name="role_id" class="form-select form-select-sm">
                <option value="">All Roles</option>
                @foreach($roles as $r)
                    <option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm flex-grow-1" type="submit">Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($users->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($users as $u)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('users.show', $u) }}" class="text-decoration-none">{{ $u->name }}</a></td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->phone ?? '—' }}</td>
                    <td><span class="badge bg-info-subtle text-info-emphasis">{{ $u->role?->name ?? 'Unassigned' }}</span></td>
                    <td><x-erp.status-badge :status="$u->is_active ? 'active' : 'inactive'" /></td>
                    <td class="small text-muted">{{ $u->last_login_at?->format('d M Y, H:i') ?? 'Never' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('users.show', $u) }}" class="btn btn-sm btn-light border" title="View"><i class="bi bi-eye"></i></a>
                        @can('users.manage')
                            <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil"></i></a>
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.toggle-status', $u) }}" class="d-inline" data-confirm="Change active status for {{ $u->name }}?">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $u->is_active ? 'warning' : 'success' }}" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="bi bi-{{ $u->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$users" />
    @else
        <x-erp.empty-state title="No users found" />
    @endif
</div>
@endsection
