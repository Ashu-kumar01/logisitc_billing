@extends('layouts.app')
@section('title', 'Dashboard')
@section('page_title', 'SaaS Control Tower')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<!-- 1. Top Section: Soft Hero Banner with Company, Subscription Countdown & Quick Actions -->
<div class="dash-hero mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white text-dark fw-semibold px-2 py-1">
                    <i class="bi bi-building me-1 text-primary"></i> {{ $tenantCompany?->name ?? \App\Models\Setting::getValue('company_name', 'Logistics ERP') }}
                </span>
                @if(isset($tenantCompany) && $tenantCompany)
                    <span class="badge {{ ($subscriptionExpired ?? false) ? 'bg-danger' : ((($subscriptionDaysLeft ?? 99) <= 7) ? 'bg-warning text-dark' : 'bg-success') }} px-2 py-1">
                        @if($subscriptionExpired ?? false)
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Subscription Expired
                        @elseif($subscriptionDaysLeft !== null)
                            <i class="bi bi-shield-check me-1"></i> {{ ucfirst($tenantCompany->subscription_status) }} · {{ $subscriptionDaysLeft }} days left
                        @else
                            <i class="bi bi-shield-check me-1"></i> {{ ucfirst($tenantCompany->subscription_status) }}
                        @endif
                    </span>
                @endif
            </div>
            <h2 class="h4 fw-bold mb-1">Welcome back, {{ auth()->user()->name }}</h2>
            <p class="mb-0 opacity-75 small">
                Net Profit Margin: <strong class="text-warning">{{ $ratios['net_margin_pct'] }}%</strong>
                (<span class="tabular-nums">₹{{ number_format((float) $kpis['net_profit'], 2) }}</span> net from <span class="tabular-nums">{{ $kpis['total_bookings'] }}</span> bookings).
            </p>
        </div>
        <div class="col-lg-5 position-relative" style="z-index:1;">
            <div class="row g-2 justify-content-lg-end">
                @can('bookings.create')
                <div class="col-6 col-sm-auto">
                    <a href="{{ route('bookings.create') }}" class="btn btn-light text-primary fw-semibold btn-sm shadow-sm px-3 w-100">
                        <i class="bi bi-plus-circle-fill me-1"></i> New Booking
                    </a>
                </div>
                @endcan
                @can('dispatches.manage')
                <div class="col-6 col-sm-auto">
                    <a href="{{ route('dispatches.create') }}" class="btn btn-outline-light btn-sm px-3 w-100">
                        <i class="bi bi-send me-1"></i> Dispatch
                    </a>
                </div>
                @endcan
                @can('deliveries.manage')
                <div class="col-6 col-sm-auto">
                    <a href="{{ route('deliveries.create') }}" class="btn btn-outline-light btn-sm px-3 w-100">
                        <i class="bi bi-check2-square me-1"></i> Record POD
                    </a>
                </div>
                @endcan
                @can('payments.manage')
                <div class="col-6 col-sm-auto">
                    <a href="{{ route('payments.create') }}" class="btn btn-warning text-dark fw-semibold btn-sm px-3 w-100">
                        <i class="bi bi-cash-coin me-1"></i> Collect Pay
                    </a>
                </div>
                @endcan
            </div>
        </div>
    </div>
</div>

<!-- 2. Analytics Section (Above the fold: Compact Balanced Cards) -->
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="dash-kpi dash-kpi-primary">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="small text-muted fw-semibold">Total Bookings</div>
                    <div class="fs-4 fw-bold tabular-nums">{{ number_format($kpis['total_bookings']) }}</div>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-box-seam"></i></div>
            </div>
            <div class="d-flex flex-wrap gap-1 small">
                <span class="badge bg-primary-subtle text-primary">Today: {{ $kpis['todays_bookings'] }}</span>
                <span class="badge bg-warning-subtle text-warning-emphasis">Pend: {{ $kpis['pending_bookings'] }}</span>
                <span class="badge bg-success-subtle text-success">Conf: {{ $kpis['confirmed_bookings'] }}</span>
                <span class="badge bg-danger-subtle text-danger">Canc: {{ $kpis['cancelled_bookings'] }}</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="dash-kpi dash-kpi-indigo">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="small text-muted fw-semibold">Total Revenue</div>
                    <div class="fs-4 fw-bold tabular-nums text-primary">₹{{ number_format((float) $kpis['total_revenue'], 0) }}</div>
                </div>
                <div class="kpi-icon bg-info-subtle text-info-emphasis"><i class="bi bi-wallet2"></i></div>
            </div>
            <div class="small text-muted">This Month: <strong class="text-dark tabular-nums">₹{{ number_format((float) $kpis['monthly_revenue'], 2) }}</strong></div>
            <div class="progress mt-2" style="height:5px;">
                <div class="progress-bar bg-primary" style="width: {{ $ratios['collection_pct'] }}%"></div>
            </div>
            <div class="small text-success mt-1">Collected: {{ $ratios['collection_pct'] }}% (₹{{ number_format((float) $kpis['vendor_collections'], 0) }})</div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="dash-kpi dash-kpi-success">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="small text-muted fw-semibold">Net Profit</div>
                    <div class="fs-4 fw-bold tabular-nums {{ bccomp($kpis['net_profit'], '0', 2) >= 0 ? 'text-success' : 'text-danger' }}">
                        ₹{{ number_format((float) $kpis['net_profit'], 0) }}
                    </div>
                </div>
                <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-graph-up-arrow"></i></div>
            </div>
            <div class="small text-muted">Gross: <strong class="text-success">₹{{ number_format((float) $kpis['gross_profit'], 0) }}</strong> · Exp: ₹{{ number_format((float) $kpis['operational_expenses'], 0) }}</div>
            <div class="small text-danger mt-1">Transport Cost: ₹{{ number_format((float) $kpis['total_transport_cost'], 0) }}</div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="dash-kpi dash-kpi-danger">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div>
                    <div class="small text-muted fw-semibold">Active Customers</div>
                    <div class="fs-4 fw-bold tabular-nums">{{ $kpis['total_vendors'] }}</div>
                </div>
                <div class="kpi-icon bg-danger-subtle text-danger"><i class="bi bi-buildings"></i></div>
            </div>
            <div class="small text-muted">Products: <strong>{{ $kpis['total_products'] }}</strong> · Vehicles: <strong>{{ $kpis['active_vehicles'] }}</strong></div>
            <div class="small text-danger fw-semibold mt-1">Due Recv: ₹{{ number_format((float) $kpis['outstanding_vendors'], 0) }}</div>
        </div>
    </div>
</div>

<!-- 3. Quick Access Modules (Compact Pill Bar) -->
<div class="erp-card p-2 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span class="small fw-bold text-uppercase text-muted"><i class="bi bi-grid me-1 text-primary"></i> Quick Access:</span>
    <div class="d-flex flex-wrap gap-2">
        @can('bookings.view')<a href="{{ route('bookings.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-box-seam me-1"></i>Bookings</a>@endcan
        @can('masters.view')<a href="{{ route('vendors.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-buildings me-1"></i>Vendors</a>@endcan
        @can('dispatches.view')<a href="{{ route('dispatches.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-send me-1"></i>Dispatches</a>@endcan
        @can('ledgers.view')<a href="{{ route('ledgers.vendors') }}" class="btn btn-sm btn-light border"><i class="bi bi-journal-text me-1"></i>Ledgers</a>@endcan
        @can('reports.view')<a href="{{ route('reports.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-file-earmark-bar-graph me-1"></i>Reports</a>@endcan
        @if(auth()->user()->company_id && auth()->user()->hasPermission('subscription.manage'))
            <a href="{{ route('subscription.plans') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-stars me-1"></i>Subscription</a>
        @endif
    </div>
</div>

<!-- 4. Booking Analytics & Revenue Charts -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <x-erp.card title="Booking Analytics (14 Days)">
            <canvas id="dailyBookingsChart" height="185"></canvas>
        </x-erp.card>
    </div>
    <div class="col-lg-4">
        <x-erp.card title="Monthly Collections (₹)">
            <canvas id="monthlyCollectionChart" height="185"></canvas>
        </x-erp.card>
    </div>
    <div class="col-lg-4">
        <x-erp.card title="Monthly Net Profit (₹)">
            <canvas id="monthlyProfitChart" height="185"></canvas>
        </x-erp.card>
    </div>
</div>

<!-- 5. City Dispatches & Route Profitability -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <x-erp.card title="City-wise Dispatches">
            <canvas id="cityDispatchChart" height="220"></canvas>
        </x-erp.card>
    </div>
    <div class="col-lg-8">
        <x-erp.card title="Route-wise Profitability">
            <x-slot:headerActions>
                @can('reports.view')<a href="{{ route('profit-loss.index') }}" class="btn btn-sm btn-light border">Full P&amp;L</a>@endcan
            </x-slot:headerActions>
            @if($routeProfitability->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr><th>Route</th><th class="text-center">Trips</th><th class="text-end">Revenue</th><th class="text-end">Cost</th><th class="text-end">Profit</th></tr>
                    </x-slot:head>
                    @foreach($routeProfitability as $rp)
                        <tr>
                            <td class="fw-semibold small">{{ $rp->origin }} → {{ $rp->destination }}</td>
                            <td class="text-center small">{{ $rp->shipments }}</td>
                            <td class="text-end tabular-nums small">₹{{ number_format((float) $rp->revenue, 2) }}</td>
                            <td class="text-end tabular-nums small text-danger">₹{{ number_format((float) $rp->cost, 2) }}</td>
                            <td class="text-end tabular-nums small fw-bold text-success">₹{{ number_format((float) $rp->profit, 2) }}</td>
                        </tr>
                    @endforeach
                </x-erp.table>
            @else
                <x-erp.empty-state title="No routes recorded yet" />
            @endif
        </x-erp.card>
    </div>
</div>

<!-- 6. Recent Bookings, Upcoming Bookings & Recent Activities -->
<div class="row g-3">
    <div class="col-lg-4">
        <x-erp.card title="Recent Bookings">
            <x-slot:headerActions><a href="{{ route('bookings.index') }}" class="btn btn-sm btn-light border">All</a></x-slot:headerActions>
            @forelse($recentBookings as $b)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div class="min-w-0">
                        <a href="{{ route('bookings.show', $b) }}" class="fw-bold text-decoration-none">{{ $b->booking_number }}</a>
                        @if($b->is_draft)<span class="badge bg-secondary-subtle text-dark ms-1">Draft</span>@endif
                        <div class="text-muted text-truncate">{{ $b->vendor?->vendor_name }}</div>
                    </div>
                    <div class="text-end ms-2 flex-shrink-0">
                        <div class="fw-bold tabular-nums">₹{{ number_format((float) $b->total_vendor_amount, 2) }}</div>
                        <x-erp.status-badge :status="$b->status" />
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">No bookings yet.</p>
            @endforelse
        </x-erp.card>
    </div>

    <div class="col-lg-4">
        <x-erp.card title="Upcoming Expected Deliveries">
            <x-slot:headerActions><a href="{{ route('deliveries.create') }}" class="btn btn-sm btn-success">POD</a></x-slot:headerActions>
            @forelse($upcomingBookings as $ub)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div class="min-w-0">
                        <a href="{{ route('bookings.show', $ub) }}" class="fw-bold text-decoration-none">{{ $ub->booking_number }}</a>
                        <div class="text-muted text-truncate">{{ $ub->destinations->pluck('destinationCity.name')->unique()->join(', ') }} · {{ $ub->vendor?->vendor_name }}</div>
                    </div>
                    <div class="text-end ms-2 flex-shrink-0">
                        <div class="small fw-semibold text-primary">{{ $ub->expected_delivery_date?->format('d M') }}</div>
                        <x-erp.status-badge :status="$ub->status" />
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">No upcoming scheduled deliveries.</p>
            @endforelse
        </x-erp.card>
    </div>

    <div class="col-lg-4">
        <x-erp.card title="Recent Activities">
            @forelse($recentActivities as $act)
                <div class="border-bottom py-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold text-dark">{{ $act->user?->name ?? 'System' }}</span>
                        <span class="text-muted" style="font-size:0.72rem;">{{ $act->created_at?->diffForHumans() }}</span>
                    </div>
                    <div class="text-muted text-truncate">{{ $act->description }}</div>
                </div>
            @empty
                <p class="small text-muted mb-0">No recent activities.</p>
            @endforelse
        </x-erp.card>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const charts = @json($charts);
    if (!window.Chart) return;

    new Chart(document.getElementById('dailyBookingsChart'), {
        type: 'bar',
        data: { labels: charts.dailyLabels, datasets: [{ label: 'Bookings', data: charts.dailyCounts, backgroundColor: 'rgba(37, 99, 235, 0.85)', borderRadius: 6, maxBarThickness: 20 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('monthlyCollectionChart'), {
        type: 'bar',
        data: { labels: charts.monthLabels, datasets: [{ label: 'Collections (₹)', data: charts.monthCollectionData, backgroundColor: 'rgba(8, 145, 178, 0.85)', borderRadius: 6, maxBarThickness: 26 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('monthlyProfitChart'), {
        type: 'line',
        data: { labels: charts.monthLabels, datasets: [{ label: 'Net Profit (₹)', data: charts.monthProfitData, borderColor: '#059669', backgroundColor: 'rgba(5, 150, 105, 0.14)', borderWidth: 2.5, tension: 0.35, fill: true }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('cityDispatchChart'), {
        type: 'doughnut',
        data: { labels: charts.cityLabels, datasets: [{ data: charts.cityCounts, borderWidth: 2, borderColor: '#fff', backgroundColor: ['#2563eb', '#059669', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#475569'] }] },
        options: { responsive: true, cutout: '64%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 11 } } } }
    });
});
</script>
@endpush
@endsection
