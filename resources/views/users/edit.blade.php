@extends('layouts.app')
@section('title', 'Edit Staff: '.$user->name)
@section('page_title', 'Edit Staff / User: '.$user->name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Staff &amp; Users</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<form method="POST" action="{{ route('users.update', $user) }}" data-loading>
    @csrf @method('PUT')
    <x-erp.card title="Staff Profile &amp; Role">
        <div class="row">
            <div class="col-md-4"><x-erp.form-input name="name" label="Full Name" :value="$user->name" required /></div>
            <div class="col-md-4"><x-erp.form-input name="email" label="Email Address" type="email" :value="$user->email" required /></div>
            <div class="col-md-4"><x-erp.form-input name="phone" label="Phone Number" :value="$user->phone" /></div>
            <div class="col-md-3"><x-erp.form-input name="username" label="Username / Login ID" :value="$user->username" /></div>
            <div class="col-md-3"><x-erp.form-input name="staff_code" label="Staff / Booking ID" :value="$user->staff_code" /></div>
            <div class="col-md-3"><x-erp.form-input name="department" label="Department" :value="$user->department" /></div>
            <div class="col-md-3"><x-erp.form-input name="designation" label="Designation" :value="$user->designation" /></div>
            <div class="col-md-4">
                <x-erp.form-select name="role_id" label="Role" required>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" @selected(old('role_id', $user->role_id) == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="password" label="New Password (Optional)" type="password" help="Leave blank to keep existing" /></div>
            <div class="col-md-4"><x-erp.form-input name="password_confirmation" label="Confirm New Password" type="password" /></div>
        </div>
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active))>
            <label class="form-check-label" for="is_active">Account Active</label>
        </div>
    </x-erp.card>

    <x-erp.card title="Module-Wise Permissions Override">
        @php $assigned = $user->customPermissions->pluck('id')->all(); @endphp
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="use_custom_permissions" value="1" id="use_custom_permissions" @checked(old('use_custom_permissions', $user->use_custom_permissions))>
            <label class="form-check-label fw-semibold" for="use_custom_permissions">Use custom module permissions for this user</label>
        </div>
        <div id="customPermsBox" class="row g-3 {{ old('use_custom_permissions', $user->use_custom_permissions) ? '' : 'd-none' }}">
            @foreach($permissionsByModule as $module => $perms)
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                        <div class="fw-bold text-uppercase small text-primary mb-2">{{ $module }}</div>
                        @foreach($perms as $perm)
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}" id="u_perm_{{ $perm->id }}" @checked(in_array($perm->id, $assigned))>
                                <label class="form-check-label small" for="u_perm_{{ $perm->id }}">{{ $perm->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3 d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Save Changes</x-erp.button>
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
