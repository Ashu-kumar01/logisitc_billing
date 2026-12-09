@extends('layouts.guest')
@section('title', 'Sign In')

@section('content')
<h2 class="h5 fw-bold mb-3">Sign in to your account</h2>

<form method="POST" action="{{ route('login.submit') }}" data-loading>
    @csrf
    <x-erp.form-input name="email" label="Email Address" type="email" required autofocus placeholder="name@company.com" />
    <x-erp.form-input name="password" label="Password" type="password" required placeholder="••••••••" />

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Remember me</label>
        </div>
        <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
    </div>

    <div class="d-grid">
        <x-erp.button variant="primary" icon="bi-box-arrow-in-right" class="justify-content-center">Sign In</x-erp.button>
    </div>
</form>

@if(config('app.debug'))
<div class="mt-4 pt-3 border-top small text-muted">
    <div class="fw-semibold text-dark mb-1">Development Demo Accounts:</div>
    <div>Admin: <code>admin@logisticserp.local</code></div>
    <div>Manager: <code>manager@logisticserp.local</code></div>
    <div>Booking Staff: <code>booking@logisticserp.local</code></div>
    <div>Password: <code>Admin@12345</code></div>
</div>
@endif
@endsection
