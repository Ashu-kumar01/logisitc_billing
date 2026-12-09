@extends('layouts.app')
@section('title', 'Create User')
@section('page_title', 'Create New User')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
<x-erp.card title="User Account Details">
    <form method="POST" action="{{ route('users.store') }}" data-loading>
        @csrf
        <div class="row">
            <div class="col-md-6"><x-erp.form-input name="name" label="Full Name" required /></div>
            <div class="col-md-6"><x-erp.form-input name="email" label="Email Address" type="email" required /></div>
            <div class="col-md-6"><x-erp.form-input name="phone" label="Phone Number" /></div>
            <div class="col-md-6">
                <x-erp.form-select name="role_id" label="Role" required>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" @selected(old('role_id') == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-6"><x-erp.form-input name="password" label="Password" type="password" required help="Minimum 8 characters" /></div>
            <div class="col-md-6"><x-erp.form-input name="password_confirmation" label="Confirm Password" type="password" required /></div>
        </div>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
            <label class="form-check-label" for="is_active">Account Active</label>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Create User</x-erp.button>
            <a href="{{ route('users.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
