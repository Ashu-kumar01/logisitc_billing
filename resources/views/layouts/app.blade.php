<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Setting::getValue('company_name', 'Logistics ERP') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="erp-wrapper">
    <div id="erpSidebarBackdrop" class="erp-sidebar-backdrop"></div>

    <aside id="erpSidebar" class="erp-sidebar" aria-label="Primary Navigation">
        <div class="erp-sidebar-brand justify-content-between">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none overflow-hidden">
                <div class="bg-primary rounded-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px;height:36px;">
                    <i class="bi bi-truck fs-5 text-white"></i>
                </div>
                <div class="lh-sm overflow-hidden">
                    <div class="fw-bold text-truncate" style="font-size:0.92rem;">{{ \App\Models\Setting::getValue('company_name', 'Logistics ERP') }}</div>
                    <div class="text-secondary" style="font-size:0.7rem;">Transport &amp; Freight ERP</div>
                </div>
            </a>
            <button id="erpSidebarClose" type="button" class="btn btn-sm btn-outline-secondary text-white border-0 d-lg-none" aria-label="Close Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="erp-sidebar-nav">
            @if(auth()->user()->isSuperAdmin() && !auth()->user()->company_id)
                <div class="erp-nav-section">SaaS Platform Admin</div>
                <a href="{{ route('super-admin.dashboard') }}" class="erp-nav-link {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i><span>Super Admin Overview</span>
                </a>
                <a href="{{ route('super-admin.companies.index') }}" class="erp-nav-link {{ request()->routeIs('super-admin.companies.*') ? 'active' : '' }}">
                    <i class="bi bi-building-check"></i><span>Companies &amp; Tenants</span>
                </a>
                <a href="{{ route('super-admin.plans.index') }}" class="erp-nav-link {{ request()->routeIs('super-admin.plans.*') ? 'active' : '' }}">
                    <i class="bi bi-layers"></i><span>Plan Management</span>
                </a>
                <a href="{{ route('super-admin.offers.index') }}" class="erp-nav-link {{ request()->routeIs('super-admin.offers.*') ? 'active' : '' }}">
                    <i class="bi bi-ticket-perforated"></i><span>Special Offers</span>
                </a>
                <a href="{{ route('super-admin.reports') }}" class="erp-nav-link {{ request()->routeIs('super-admin.reports') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line"></i><span>SaaS Revenue Reports</span>
                </a>
            @endif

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

            @if(auth()->user()->company_id && auth()->user()->hasPermission('subscription.manage'))
                <div class="erp-nav-section">Subscription &amp; Cloud</div>
                <a href="{{ route('subscription.plans') }}" class="erp-nav-link {{ request()->routeIs('subscription.plans', 'subscription.pay') ? 'active' : '' }}">
                    <i class="bi bi-stars"></i><span>Plans &amp; Upgrade</span>
                </a>
                <a href="{{ route('subscription.billing') }}" class="erp-nav-link {{ request()->routeIs('subscription.billing') ? 'active' : '' }}">
                    <i class="bi bi-credit-card"></i><span>Billing &amp; Backups</span>
                </a>
            @endif
        </nav>
    </aside>

    <div class="erp-main">
        <header class="erp-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button id="erpSidebarToggle" class="btn btn-sm btn-outline-secondary d-lg-none flex-shrink-0" type="button" aria-label="Toggle Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small flex-nowrap overflow-hidden">
                            <li class="breadcrumb-item flex-shrink-0"><a href="{{ route('dashboard') }}" class="text-decoration-none">ERP</a></li>
                            @yield('breadcrumbs')
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                @if(isset($tenantCompany) && $tenantCompany)
                    <a href="{{ route('subscription.plans') }}" class="btn btn-sm {{ ($subscriptionExpired ?? false) ? 'btn-danger' : ((($subscriptionDaysLeft ?? 99) <= 7) ? 'btn-warning text-dark' : 'btn-light border') }} d-none d-md-inline-flex align-items-center gap-1" title="Subscription Status">
                        <i class="bi bi-{{ ($subscriptionExpired ?? false) ? 'exclamation-triangle-fill' : 'shield-check' }}"></i>
                        <span>{{ ($subscriptionExpired ?? false) ? 'Expired · Renew' : ucfirst($tenantCompany->subscription_status) }}</span>
                    </a>
                @endif

                @can('bookings.create')
                    <a href="{{ route('bookings.create') }}" class="btn btn-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i> <span>New Booking</span>
                    </a>
                @endcan

                @if(auth()->user()->company_id)
                @php
                    $topNotifs = \App\Models\SaasNotification::where('company_id', auth()->user()->company_id)->latest('id')->take(6)->get();
                    $unreadCount = \App\Models\SaasNotification::where('company_id', auth()->user()->company_id)->where('is_read', false)->count();
                @endphp
                <div class="dropdown">
                    <button class="btn btn-light btn-sm border position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        @if($unreadCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">{{ $unreadCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow p-0" style="width:310px;max-width:90vw;">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                            <span class="fw-bold small">Notification Center</span>
                            @if($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.read') }}">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none small">Mark all read</button>
                            </form>
                            @endif
                        </div>
                        <div style="max-height:280px;overflow-y:auto;">
                            @forelse($topNotifs as $nf)
                                <a href="{{ $nf->action_url ?? route('dashboard') }}" class="dropdown-item py-2 px-3 border-bottom text-wrap {{ $nf->is_read ? 'opacity-75' : 'bg-primary-subtle bg-opacity-10' }}">
                                    <div class="fw-semibold small">{{ $nf->title }}</div>
                                    <div class="text-muted" style="font-size:0.75rem;">{{ $nf->message }}</div>
                                </a>
                            @empty
                                <div class="p-3 small text-muted text-center">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                @endif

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
                <div class="d-flex flex-wrap gap-2 page-header-actions">
                    @yield('page_actions')
                </div>
            </div>

            @if(!empty($subscriptionAlert))
                <div class="alert alert-{{ $subscriptionAlert['level'] }} d-flex flex-wrap justify-content-between align-items-center gap-2 shadow-sm border-0 mb-3" role="alert">
                    <div>
                        <i class="bi bi-{{ $subscriptionAlert['is_expired'] ? 'lock-fill' : 'clock-history' }} me-2"></i>
                        <strong>{{ $subscriptionAlert['message'] }}</strong>
                    </div>
                    <a href="{{ route('subscription.plans') }}" class="btn btn-sm btn-{{ $subscriptionAlert['level'] === 'danger' ? 'danger' : 'dark' }} fw-semibold">
                        <i class="bi bi-lightning-charge-fill me-1"></i> Renew / Upgrade Plan
                    </a>
                </div>
            @endif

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

<!-- Mobile Bottom Navigation Bar -->
<nav class="erp-mobile-bottom-nav d-lg-none" aria-label="Mobile Quick Navigation">
    @if(auth()->user()->isSuperAdmin() && !auth()->user()->company_id)
        <a href="{{ route('super-admin.dashboard') }}" class="erp-mobile-nav-item {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i><span>Platform</span>
        </a>
        <a href="{{ route('super-admin.companies.index') }}" class="erp-mobile-nav-item {{ request()->routeIs('super-admin.companies.*') ? 'active' : '' }}">
            <i class="bi bi-building-check"></i><span>Companies</span>
        </a>
        <a href="{{ route('super-admin.companies.create') }}" class="erp-mobile-nav-item erp-mobile-nav-cta">
            <i class="bi bi-plus-lg"></i><span>New</span>
        </a>
        <a href="{{ route('super-admin.offers.index') }}" class="erp-mobile-nav-item {{ request()->routeIs('super-admin.offers.*') ? 'active' : '' }}">
            <i class="bi bi-ticket-perforated"></i><span>Offers</span>
        </a>
    @else
        <a href="{{ route('dashboard') }}" class="erp-mobile-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i><span>Home</span>
        </a>
        @can('bookings.view')
        <a href="{{ route('bookings.index') }}" class="erp-mobile-nav-item {{ request()->routeIs('bookings.index', 'bookings.show', 'bookings.edit') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i><span>Bookings</span>
        </a>
        @else
        <a href="{{ route('dashboard') }}" class="erp-mobile-nav-item">
            <i class="bi bi-grid"></i><span>ERP</span>
        </a>
        @endcan
        @can('bookings.create')
        <a href="{{ route('bookings.create') }}" class="erp-mobile-nav-item erp-mobile-nav-cta">
            <i class="bi bi-plus-lg"></i><span>Book</span>
        </a>
        @else
        <a href="{{ route('reports.index') }}" class="erp-mobile-nav-item">
            <i class="bi bi-file-earmark-bar-graph"></i><span>Reports</span>
        </a>
        @endcan
        @can('dispatches.view')
        <a href="{{ route('dispatches.index') }}" class="erp-mobile-nav-item {{ request()->routeIs('dispatches.*') ? 'active' : '' }}">
            <i class="bi bi-send"></i><span>Dispatch</span>
        </a>
        @elsecan('payments.view')
        <a href="{{ route('payments.index') }}" class="erp-mobile-nav-item {{ request()->routeIs('payments.*') ? 'active' : '' }}">
            <i class="bi bi-cash-coin"></i><span>Payments</span>
        </a>
        @else
        <a href="{{ route('dashboard') }}" class="erp-mobile-nav-item">
            <i class="bi bi-graph-up"></i><span>Overview</span>
        </a>
        @endcan
    @endif
    <button id="erpMobileMenuBtn" type="button" class="erp-mobile-nav-item" aria-label="Open Full Menu">
        <i class="bi bi-list"></i><span>Menu</span>
    </button>
</nav>

<!-- Subscription Restricted / Upgrade Modal -->
<div class="modal fade" id="subscriptionUpgradeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning-subtle">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-lock-fill text-danger me-2"></i>Subscription Renewal Required</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="subscriptionModalMessage">
                    {{ session('subscription_restricted') ?? 'Your company subscription plan has expired. Essential daily operations (creating bookings, viewing & printing reports) remain available, while Data Export, Excel Export, CSV Export, and Cloud Backups require an active subscription.' }}
                </p>
                <div class="p-3 bg-light rounded-3 small text-muted">
                    Renewing takes less than 60 seconds and immediately restores all Excel/PDF export and backup permissions for your entire team.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Continue Essential Work</button>
                <a href="{{ route('subscription.plans') }}" class="btn btn-primary fw-semibold"><i class="bi bi-stars me-1"></i> View Plans &amp; Renew</a>
            </div>
        </div>
    </div>
</div>

@stack('scripts')
@if(session('subscription_restricted'))
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('subscriptionUpgradeModal');
    if (el && window.bootstrap) {
        new window.bootstrap.Modal(el).show();
    }
});
</script>
@endif
</body>
</html>
