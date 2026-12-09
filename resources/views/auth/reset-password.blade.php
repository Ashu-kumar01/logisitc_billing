@extends('layouts.guest')
@section('title', 'Set New Password')

@section('content')
<h2 class="h5 fw-bold mb-3">Choose a New Password</h2>

<form method="POST" action="{{ route('password.update') }}" data-loading>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-erp.form-input name="email" label="Email Address" type="email" :value="$email" required />
    <x-erp.form-input name="password" label="New Password" type="password" required />
    <x-erp.form-input name="password_confirmation" label="Confirm Password" type="password" required />
    <div class="d-grid">
        <x-erp.button variant="primary" icon="bi-check2-circle" class="justify-content-center">Reset Password</x-erp.button>
    </div>
</form>
@endsection
