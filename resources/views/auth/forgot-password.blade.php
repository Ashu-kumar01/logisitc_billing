@extends('layouts.guest')
@section('title', 'Forgot Password')

@section('content')
<h2 class="h5 fw-bold mb-2">Reset Password</h2>
<p class="small text-muted mb-3">Enter your registered email address to generate a password reset link.</p>

<form method="POST" action="{{ route('password.email') }}" data-loading>
    @csrf
    <x-erp.form-input name="email" label="Email Address" type="email" required autofocus />
    <div class="d-grid gap-2">
        <x-erp.button variant="primary" icon="bi-envelope" class="justify-content-center">Generate Reset Link</x-erp.button>
        <a href="{{ route('login') }}" class="btn btn-light border btn-sm">Back to Sign In</a>
    </div>
</form>
@endsection
