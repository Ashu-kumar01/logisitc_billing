<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="@yield('meta_robots', 'noindex, nofollow')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — Logistics &amp; Transport ERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="text-center mb-4">
                <div class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center mb-2 shadow-sm" style="width:52px;height:52px;">
                    <i class="bi bi-truck fs-3"></i>
                </div>
                <h1 class="h4 fw-bold mb-1">Logistics &amp; Transport ERP</h1>
                <p class="text-muted small mb-0">Freight Booking, Dispatch &amp; Profit Management</p>
            </div>

            <div class="erp-card p-4 shadow-sm">
                @if(session('success'))
                    <div class="alert alert-success small">{{ session('success') }}</div>
                @endif
                @if(session('status'))
                    <div class="alert alert-info small">{{ session('status') }}</div>
                @endif
                @if(session('demo_reset_url'))
                    <div class="alert alert-warning small">
                        <strong>Dev Reset Link:</strong> <a href="{{ session('demo_reset_url') }}" class="text-break">{{ session('demo_reset_url') }}</a>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger small mb-3">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>
</div>
</body>
</html>
