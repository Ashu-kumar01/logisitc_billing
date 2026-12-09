<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Setting::getValue('company_name', 'Logistics ERP') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="erp-wrapper">
    <div id="erpSidebarBackdrop" class="erp-sidebar-backdrop"></div>

    <aside id="erpSidebar" class="erp-sidebar" aria-label="Primary Navigation">
        <a href="{{ route('dashboard') }}" class="erp-sidebar-brand">
            <div class="bg-primary rounded-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                <i class="bi bi-truck fs-5 text-white"></i>
            </div>
            <div class="lh-sm overflow-hidden">
                <div class="fw-bold text-truncate" style="font-size:0.92rem;">{{ \App\Models\Setting::getValue('company_name', 'Logistics ERP') }}</div>
                <div class="text-secondary" style="font-size:0.7rem;">Transport &amp; Freight ERP</div>
            </div>
        </a>

        <nav class="erp-sidebar-nav">
            <div class="erp-nav-section">Overview</div>
            <a href="{{ route('dashboard') }}" class="erp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>

            @can('bookings.view')
                <div class="erp-nav-section">Bookings &amp; Billing</div>
                <a href="{{ route('bookings.index') }}" class="erp-nav-link {{ request()->routeIs('bookings.index', 'bookings.show', 'bookings.edit') ? 'active' : '' }}">
                    <i class="bi bi-box-seam"></i><span>Bookings</span>
                </a>
                @can('bookings.create')
                <a href="{{ route('bookings.create') }}" class="erp-nav-link {{ request()->routeIs('bookings.create') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle"></i><span>New Booking</span>
                </a>
                @endcan
                <a href="{{ route('receipts.index') }}" class="erp-nav-link {{ request()->routeIs('receipts.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt"></i><span>Receipts &amp; Invoices</span>
                </a>
            @endcan

            @if(auth()->user()->hasPermission('dispatches.view') || auth()->user()->hasPermission('deliveries.view'))
                <div class="erp-nav-section">Dispatch &amp; Delivery</div>
                @can('dispatches.view')
                <a href="{{ route('dispatches.index') }}" class="erp-nav-link {{ request()->routeIs('dispatches.*') ? 'active' : '' }}">
                    <i class="bi bi-send"></i><span>Dispatches</span>
                </a>
                @endcan
                @can('deliveries.view')
                <a href="{{ route('deliveries.index') }}" class="erp-nav-link {{ request()->routeIs('deliveries.*') ? 'active' : '' }}">
                    <i class="bi bi-check2-square"></i><span>Deliveries &amp; POD</span>
                </a>
                @endcan
            @endif

            @if(auth()->user()->hasPermission('payments.view') || auth()->user()->hasPermission('transporter_finance.manage') || auth()->user()->hasPermission('expenses.manage') || auth()->user()->hasPermission('ledgers.view'))
                <div class="erp-nav-section">Finance &amp; Ledgers</div>
                @can('payments.view')
                <a href="{{ route('payments.index') }}" class="erp-nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                    <i class="bi bi-cash-coin"></i><span>Vendor Collections</span>
                </a>
                @endcan
                @can('transporter_finance.manage')
                <a href="{{ route('transporter-expenses.index') }}" class="erp-nav-link {{ request()->routeIs('transporter-expenses.*', 'transporter-payments.*') ? 'active' : '' }}">
                    <i class="bi bi-wallet2"></i><span>Transporter Billing</span>
                </a>
                @endcan
                @can('expenses.manage')
                <a href="{{ route('expenses.index') }}" class="erp-nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-minus"></i><span>Operational Expenses</span>
                </a>
                @endcan
                @can('ledgers.view')
                <a href="{{ route('ledgers.vendors') }}" class="erp-nav-link {{ request()->routeIs('ledgers.vendors*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i><span>Vendor Ledger</span>
                </a>
                <a href="{{ route('ledgers.transporters') }}" class="erp-nav-link {{ request()->routeIs('ledgers.transporters*') ? 'active' : '' }}">
                    <i class="bi bi-journal-check"></i><span>Transporter Ledger</span>
                </a>
                @endcan
            @endif

            @if(auth()->user()->hasPermission('masters.view') || auth()->user()->hasPermission('rates.view'))
                <div class="erp-nav-section">Masters &amp; Rates</div>
                @can('masters.view')
                <a href="{{ route('vendors.index') }}" class="erp-nav-link {{ request()->routeIs('vendors.*') ? 'active' : '' }}">
                    <i class="bi bi-buildings"></i><span>Vendors</span>
                </a>
                <a href="{{ route('products.index') }}" class="erp-nav-link {{ request()->routeIs('products.*', 'categories.*', 'units.*') ? 'active' : '' }}">
                    <i class="bi bi-boxes"></i><span>Products &amp; Units</span>
                </a>
                <a href="{{ route('locations.index') }}" class="erp-nav-link {{ request()->routeIs('locations.*', 'cities.*') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt"></i><span>Cities &amp; Locations</span>
                </a>
                <a href="{{ route('transporters.index') }}" class="erp-nav-link {{ request()->routeIs('transporters.*') ? 'active' : '' }}">
                    <i class="bi bi-truck-front"></i><span>Transporters</span>
                </a>
                <a href="{{ route('vehicles.index') }}" class="erp-nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                    <i class="bi bi-car-front"></i><span>Vehicles</span>
                </a>
                @endcan
                @can('rates.view')
                <a href="{{ route('vendor-rates.index') }}" class="erp-nav-link {{ request()->routeIs('vendor-rates.*') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i><span>Vendor Rate Master</span>
                </a>
                <a href="{{ route('transporter-rates.index') }}" class="erp-nav-link {{ request()->routeIs('transporter-rates.*') ? 'active' : '' }}">
                    <i class="bi bi-currency-rupee"></i><span>Transporter Rate Master</span>
                </a>
                @endcan
            @endif

            @can('reports.view')
                <div class="erp-nav-section">Reports &amp; P&amp;L</div>
                <a href="{{ route('profit-loss.index') }}" class="erp-nav-link {{ request()->routeIs('profit-loss.*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i><span>Profit &amp; Loss</span>
                </a>
                <a href="{{ route('reports.index') }}" class="erp-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i><span>ERP Reports</span>
                </a>
            @endcan

            @if(auth()->user()->hasPermission('users.view') || auth()->user()->hasPermission('settings.manage') || auth()->user()->hasPermission('audit.view'))
                <div class="erp-nav-section">Administration</div>
                @can('users.view')
                <a href="{{ route('users.index') }}" class="erp-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i><span>Users</span>
                </a>
                @endcan
                @can('users.manage')
                <a href="{{ route('roles.index') }}" class="erp-nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i><span>Roles &amp; Permissions</span>
                </a>
                @endcan
                @can('settings.manage')
                <a href="{{ route('settings.index') }}" class="erp-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear"></i><span>Settings</span>
                </a>
                @endcan
                @can('audit.view')
                <a href="{{ route('audit-logs.index') }}" class="erp-nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-activity"></i><span>Audit Logs</span>
                </a>
                @endcan
            @endif
        </nav>
    </aside>

    <div class="erp-main">
        <header class="erp-topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="erpSidebarToggle" class="btn btn-sm btn-outline-secondary d-lg-none" type="button" aria-label="Toggle Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">ERP</a></li>
                            @yield('breadcrumbs')
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @can('bookings.create')
                    <a href="{{ route('bookings.create') }}" class="btn btn-primary btn-sm d-none sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i> <span>New Booking</span>
                    </a>
                @endcan

                <div class="dropdown">
                    <button class="btn btn-light btn-sm border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:26px;height:26px;font-size:0.75rem;">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="text-start d-none d-md-inline">
                            <span class="fw-semibold">{{ auth()->user()->name }}</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">{{ auth()->user()->role?->name ?? 'User' }}</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 small text-muted border-bottom">
                            <div class="fw-semibold text-dark">{{ auth()->user()->email }}</div>
                            <div>Role: {{ auth()->user()->role?->name ?? 'N/A' }}</div>
                        </li>
                        @can('settings.manage')
                        <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>Company Settings</a></li>
                        @endcan
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="erp-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="h4 fw-bold mb-0">@yield('page_title', 'Dashboard')</h1>
                <div class="d-flex gap-2">
                    @yield('page_actions')
                </div>
            </div>

            @if(session('success'))
                <x-erp.alert type="success" :message="session('success')" />
            @endif
            @if(session('error'))
                <x-erp.alert type="danger" :message="session('error')" />
            @endif
            @if(session('warning'))
                <x-erp.alert type="warning" :message="session('warning')" />
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please correct the following errors:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1080;">
    @if(session('success'))
    <div class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
    @endif
    @if(session('error'))
    <div class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"><i class="bi bi-exclamation-octagon me-2"></i>{{ session('error') }}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
    @endif
</div>

<!-- Global Confirmation Modal -->
<div class="modal fade" id="erpConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="erpConfirmMessage">Are you sure you want to proceed?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="erpConfirmActionBtn">Yes, Confirm</button>
            </div>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
