@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('page_title', 'Roles & Access Control')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Roles</li>
@endsection

@section('content')
<div class="erp-card">
    <x-erp.table>
        <x-slot:head>
            <tr>
                <th>Role Name</th>
                <th>Slug</th>
                <th>Description</th>
                <th class="text-center">Users</th>
                <th class="text-center">Permissions</th>
                <th class="text-end">Action</th>
            </tr>
        </x-slot:head>
        @foreach($roles as $role)
            <tr>
                <td class="fw-semibold">{{ $role->name }}</td>
                <td><code>{{ $role->slug }}</code></td>
                <td class="small text-muted">{{ $role->description }}</td>
                <td class="text-center"><span class="badge bg-secondary-subtle text-dark">{{ $role->users_count }}</span></td>
                <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $role->permissions_count }}</span></td>
                <td class="text-end">
                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-sliders me-1"></i> Configure
                    </a>
                </td>
            </tr>
        @endforeach
    </x-erp.table>
</div>
@endsection
