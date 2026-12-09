<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('meta_title', 'Logistics & Transport Management SaaS ERP — Plans & Pricing')</title>
    <meta name="description" content="@yield('meta_description', 'Multi-company cloud Logistics, Product Booking & Transport Management ERP with automated rate engine, dispatch tracking, ledgers, and profit analytics.')">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('meta_title', 'Logistics & Transport SaaS ERP')">
    <meta property="og:description" content="@yield('meta_description', 'Cloud Logistics, Freight Booking & Profit Management SaaS ERP.')">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">
    <meta property="og:site_name" content="Logistics & Transport SaaS ERP">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('meta_title', 'Logistics & Transport SaaS ERP')">
    <meta name="twitter:description" content="@yield('meta_description', 'Cloud Logistics, Freight Booking & Profit Management SaaS ERP.')">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('schema')
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<header class="bg-white border-bottom sticky-top">
    <nav class="container navbar navbar-expand-lg py-2" aria-label="Public Navigation">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="{{ route('public.plans') }}">
            <span class="bg-primary text-white rounded-2 d-inline-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                <i class="bi bi-truck"></i>
            </span>
            <span>Logistics SaaS ERP</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="pubNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.features') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('public.features') }}">Features</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.plans', 'public.pricing') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('public.plans') }}">Subscription Plans</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.signup') ? 'active fw-semibold text-primary' : '' }}" href="{{ route('public.signup') }}">Register Company</a></li>
            </ul>
            <div class="d-flex gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Go to Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Sign In</a>
                    <a href="{{ route('public.signup') }}" class="btn btn-primary btn-sm">Start Free Trial</a>
                @endauth
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1">
    @yield('content')
</main>

<footer class="bg-dark text-light py-4 mt-5">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3 small">
        <div>
            <strong>Logistics &amp; Transport SaaS ERP</strong> — Multi-Tenant Freight Booking, Dispatch &amp; Profit Platform.
        </div>
        <div class="d-flex gap-3">
            <a href="{{ route('public.plans') }}" class="text-light text-decoration-none">Plans &amp; Pricing</a>
            <a href="{{ route('public.features') }}" class="text-light text-decoration-none">Features</a>
            <a href="{{ route('public.signup') }}" class="text-light text-decoration-none">Company Signup</a>
            <a href="{{ route('login') }}" class="text-light text-decoration-none">Login</a>
        </div>
    </div>
</footer>
</body>
</html>
