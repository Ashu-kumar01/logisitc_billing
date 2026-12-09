@extends('layouts.app')
@section('title', 'Configure Role: '.$role->name)
@section('page_title', 'Configure Role: '.$role->name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
    <li class="breadcrumb-item active">{{ $role->name }}</li>
@endsection

@section('content')
<form method="POST" action="{{ route('roles.update', $role) }}" data-loading>
    @csrf
    @method('PUT')

    <x-erp.card title="Role Details">
        <div class="row">
            <div class="col-md-5"><x-erp.form-input name="name" label="Role Name" :value="$role->name" required /></div>
            <div class="col-md-7"><x-erp.form-input name="description" label="Description" :value="$role->description" /></div>
        </div>
    </x-erp.card>

    <x-erp.card title="Permissions Matrix">
        @if($role->slug === 'super_admin')
            <div class="alert alert-info small mb-3">Super Admin automatically holds all system permissions.</div>
        @endif
        @php $assigned = $role->permissions->pluck('id')->all(); @endphp
        <div class="row g-3">
            @foreach($permissionsByModule as $module => $perms)
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                        <div class="fw-bold text-uppercase small text-primary mb-2">{{ $module }}</div>
                        @foreach($perms as $perm)
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="permissions[]"
                                       value="{{ $perm->id }}" id="perm_{{ $perm->id }}"
                                       @checked($role->slug === 'super_admin' || in_array($perm->id, $assigned))
                                       @disabled($role->slug === 'super_admin')>
                                <label class="form-check-label small" for="perm_{{ $perm->id }}">
                                    {{ $perm->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Save Role Permissions</x-erp.button>
            <a href="{{ route('roles.index') }}" class="btn btn-light border">Back</a>
        </div>
    </x-erp.card>
</form>
@endsection
