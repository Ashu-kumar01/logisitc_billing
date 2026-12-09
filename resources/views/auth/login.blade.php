@extends('layouts.guest')
@section('title', 'Sign In')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<h2 class="h5 fw-bold mb-1">Sign in to your workspace</h2>
<p class="text-muted small mb-3">Use your registered Email or Staff Login ID</p>

<form method="POST" action="{{ route('login.submit') }}" data-loading>
    @csrf
    <x-erp.form-input name="email" label="Email or Username / Login ID" type="text" required autofocus placeholder="name@company.com or username" />
    <x-erp.form-input name="password" label="Password" type="password" required placeholder="••••••••" />

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Remember me</label>
        </div>
        <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
    </div>

    <div class="d-grid mb-3">
        <x-erp.button variant="primary" icon="bi-box-arrow-in-right" class="justify-content-center">Sign In</x-erp.button>
    </div>
</form>

<div class="text-center border-top pt-3 small">
    <div class="text-muted mb-2">New logistics company?</div>
    <div class="d-flex justify-content-center gap-2 flex-wrap">
        <a href="{{ route('public.signup') }}" class="btn btn-outline-primary btn-sm">Start 14-Day Free Trial</a>
        <a href="{{ route('public.plans') }}" class="btn btn-light border btn-sm">View Plans &amp; Offers</a>
    </div>
</div>

@if(config('app.debug'))
<div class="mt-3 pt-3 border-top small text-muted">
    <div class="fw-semibold text-dark mb-1">Development Demo Accounts (Password: <code>Admin@12345</code>):</div>
    <div>Super Admin (Platform): <code>superadmin@logisticserp.local</code></div>
    <div>Company Admin: <code>admin@logisticserp.local</code> (or <code>admin</code>)</div>
    <div>Booking Staff: <code>booking@logisticserp.local</code> (or <code>booking</code>)</div>
</div>
@endif
@endsection
