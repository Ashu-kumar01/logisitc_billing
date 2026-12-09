@extends('layouts.app')
@section('title', 'Staff & Users')
@section('page_title', 'Staff & User Management')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Staff &amp; Users</li>
@endsection
@section('page_actions')
    @can('users.manage')
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i> Add Staff / User</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, login ID, staff code, email...">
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
                    <th>Staff / Name</th>
                    <th>Login ID / Email</th>
                    <th>Department / Role</th>
                    <th>Permissions</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($users as $u)
                <tr>
                    <td>
                        <a href="{{ route('users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->name }}</a>
                        @if($u->staff_code)<div class="small text-muted"><code>{{ $u->staff_code }}</code></div>@endif
                    </td>
                    <td class="small">
                        <div>{{ $u->email }}</div>
                        @if($u->username)<div class="text-muted">Login ID: <code>{{ $u->username }}</code></div>@endif
                    </td>
                    <td class="small">
                        <span class="badge bg-info-subtle text-info-emphasis">{{ $u->role?->name ?? 'Unassigned' }}</span>
                        @if($u->department || $u->designation)
                            <div class="text-muted mt-1">{{ $u->department }} {{ $u->designation ? '· '.$u->designation : '' }}</div>
                        @endif
                    </td>
                    <td class="small">
                        @if($u->use_custom_permissions)
                            <span class="badge bg-primary-subtle text-primary">Custom Module Perms</span>
                        @else
                            <span class="text-muted">Role Default</span>
                        @endif
                    </td>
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
        <x-erp.empty-state title="No staff or users found" />
    @endif
</div>
@endsection
