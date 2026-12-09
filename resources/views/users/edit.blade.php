@extends('layouts.app')
@section('title', 'Edit User')
@section('page_title', 'Edit User: '.$user->name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<x-erp.card title="Update User Details">
    <form method="POST" action="{{ route('users.update', $user) }}" data-loading>
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-6"><x-erp.form-input name="name" label="Full Name" :value="$user->name" required /></div>
            <div class="col-md-6"><x-erp.form-input name="email" label="Email Address" type="email" :value="$user->email" required /></div>
            <div class="col-md-6"><x-erp.form-input name="phone" label="Phone Number" :value="$user->phone" /></div>
            <div class="col-md-6">
                <x-erp.form-select name="role_id" label="Role" required>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" @selected(old('role_id', $user->role_id) == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-6"><x-erp.form-input name="password" label="New Password (Optional)" type="password" help="Leave blank to keep existing password" /></div>
            <div class="col-md-6"><x-erp.form-input name="password_confirmation" label="Confirm New Password" type="password" /></div>
        </div>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active))>
            <label class="form-check-label" for="is_active">Account Active</label>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Save Changes</x-erp.button>
            <a href="{{ route('users.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
