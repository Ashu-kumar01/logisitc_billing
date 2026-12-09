@extends('layouts.app')
@section('title', 'Add Staff / User')
@section('page_title', 'Register New Staff Member')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Staff &amp; Users</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
<form method="POST" action="{{ route('users.store') }}" data-loading>
    @csrf
    <x-erp.card title="Staff Account &amp; Login Credentials">
        <div class="row">
            <div class="col-md-4"><x-erp.form-input name="name" label="Staff Full Name" required /></div>
            <div class="col-md-4"><x-erp.form-input name="email" label="Email Address" type="email" required /></div>
            <div class="col-md-4"><x-erp.form-input name="phone" label="Mobile Number" /></div>
            <div class="col-md-3"><x-erp.form-input name="username" label="Username / Login ID" help="Optional unique ID for sign-in" /></div>
            <div class="col-md-3"><x-erp.form-input name="staff_code" label="Staff / Booking ID" :value="$nextStaffCode" /></div>
            <div class="col-md-3"><x-erp.form-input name="department" label="Department" placeholder="e.g. Operations, Accounts" /></div>
            <div class="col-md-3"><x-erp.form-input name="designation" label="Designation" placeholder="e.g. Booking Executive" /></div>
            <div class="col-md-4">
                <x-erp.form-select name="role_id" label="Role" required>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" @selected(old('role_id') == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="password" label="Password" type="password" required help="Minimum 8 characters" /></div>
            <div class="col-md-4"><x-erp.form-input name="password_confirmation" label="Confirm Password" type="password" required /></div>
        </div>
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
            <label class="form-check-label" for="is_active">Account Active</label>
        </div>
    </x-erp.card>

    <x-erp.card title="Module-Wise Permissions (Optional Custom Override)">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="use_custom_permissions" value="1" id="use_custom_permissions" @checked(old('use_custom_permissions'))>
            <label class="form-check-label fw-semibold" for="use_custom_permissions">Assign custom module permissions to this staff member (instead of role defaults)</label>
        </div>
        <div id="customPermsBox" class="row g-3 {{ old('use_custom_permissions') ? '' : 'd-none' }}">
            @foreach($permissionsByModule as $module => $perms)
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                        <div class="fw-bold text-uppercase small text-primary mb-2">{{ $module }}</div>
                        @foreach($perms as $perm)
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}" id="u_perm_{{ $perm->id }}">
                                <label class="form-check-label small" for="u_perm_{{ $perm->id }}">{{ $perm->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3 d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Create Staff Account</x-erp.button>
            <a href="{{ route('users.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </x-erp.card>
</form>

@push('scripts')
<script>
document.getElementById('use_custom_permissions').addEventListener('change', (e) => {
    document.getElementById('customPermsBox').classList.toggle('d-none', !e.target.checked);
});
</script>
@endpush
@endsection
