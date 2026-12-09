@extends('layouts.app')
@section('title', 'Dashboard')
@section('page_title', 'Control Tower')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<!-- 1. Executive Hero Command Banner -->
<div class="dash-hero mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-7">
            <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-pill mb-2" style="background:rgba(255,255,255,0.14);font-size:0.75rem;">
                <span class="badge bg-success rounded-pill">LIVE</span>
                <span>{{ now()->format('l, d M Y') }} · Real-Time Freight &amp; Profit Summary</span>
            </div>
            <h2 class="h4 fw-bold mb-1">Welcome back, {{ auth()->user()->name }}</h2>
            <p class="mb-0 opacity-75 small">
                You collect freight from <strong>Vendors</strong>, dispatch via <strong>Transporters</strong>, and keep the net margin.
                Current Net Profit Margin is <strong class="text-warning">{{ $ratios['net_margin_pct'] }}%</strong>
                (<span class="tabular-nums">₹{{ number_format((float) $kpis['net_profit'], 2) }}</span> net profit from <span class="tabular-nums">{{ $kpis['total_bookings'] }}</span> bookings).
            </p>
        </div>
        <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2 position-relative" style="z-index:1;">
            @can('bookings.create')
                <a href="{{ route('bookings.create') }}" class="btn btn-light text-primary fw-semibold btn-sm shadow-sm px-3">
                    <i class="bi bi-plus-circle-fill me-1"></i> New Booking
                </a>
            @endcan
            @can('dispatches.manage')
                <a href="{{ route('dispatches.create') }}" class="btn btn-outline-light btn-sm px-3">
                    <i class="bi bi-send me-1"></i> Dispatch
                </a>
            @endcan
            @can('deliveries.manage')
                <a href="{{ route('deliveries.create') }}" class="btn btn-outline-light btn-sm px-3">
                    <i class="bi bi-check2-square me-1"></i> Delivery POD
                </a>
            @endcan
            @can('payments.manage')
                <a href="{{ route('payments.create') }}" class="btn btn-warning text-dark fw-semibold btn-sm px-3">
                    <i class="bi bi-cash-coin me-1"></i> Collect Payment
                </a>
            @endcan
        </div>
    </div>
</div>

<!-- 2. Guided 4-Step Business Workflow Pipeline (Instant Clarity for New Users) -->
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small fw-bold text-uppercase text-muted" style="letter-spacing:0.06em;">
            <i class="bi bi-diagram-3 me-1 text-primary"></i> How Your Logistics Workflow Moves (Click Any Step)
        </span>
        <span class="small text-muted d-none d-md-inline">1. Book Goods → 2. Dispatch Fleet → 3. Deliver &amp; POD → 4. Track Net Profit</span>
    </div>
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <a href="{{ auth()->user()->hasPermission('bookings.create') ? route('bookings.create') : route('bookings.index') }}" class="dash-flow-step">
                <div class="dash-step-badge bg-primary-subtle text-primary">1</div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold small text-dark">Receive &amp; Book</div>
                    <div class="text-muted" style="font-size:0.78rem;">
                        <strong class="text-primary">{{ $kpis['total_bookings'] }}</strong> bookings · {{ number_format($kpis['total_quantity'], 0) }} qty
                    </div>
                </div>
                <i class="bi bi-chevron-right text-muted"></i>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ auth()->user()->hasPermission('dispatches.manage') ? route('dispatches.create') : route('dispatches.index') }}" class="dash-flow-step">
                <div class="dash-step-badge bg-warning-subtle text-warning-emphasis">2</div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold small text-dark">Assign &amp; Dispatch</div>
                    <div class="text-muted" style="font-size:0.78rem;">
                        <strong class="text-warning-emphasis">{{ $kpis['pending_dispatches'] }}</strong> awaiting dispatch
                    </div>
                </div>
                <i class="bi bi-chevron-right text-muted"></i>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ auth()->user()->hasPermission('deliveries.manage') ? route('deliveries.create') : route('deliveries.index') }}" class="dash-flow-step">
                <div class="dash-step-badge bg-info-subtle text-info-emphasis">3</div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold small text-dark">In Transit &amp; POD</div>
                    <div class="text-muted" style="font-size:0.78rem;">
                        <strong>{{ $kpis['in_transit_shipments'] }}</strong> transit · <strong class="text-success">{{ $kpis['completed_deliveries'] }}</strong> delivered
                    </div>
                </div>
                <i class="bi bi-chevron-right text-muted"></i>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ auth()->user()->hasPermission('reports.view') ? route('profit-loss.index') : route('bookings.index') }}" class="dash-flow-step">
                <div class="dash-step-badge bg-success-subtle text-success">4</div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold small text-dark">Net Profit Earned</div>
                    <div class="text-success fw-bold tabular-nums" style="font-size:0.82rem;">
                        ₹{{ number_format((float) $kpis['net_profit'], 2) }} ({{ $ratios['net_margin_pct'] }}%)
                    </div>
                </div>
                <i class="bi bi-chevron-right text-muted"></i>
            </a>
        </div>
    </div>
</div>

<!-- 3. Financial & Operational Clarity Cards (With Progress Indicators) -->
<div class="row g-3 mb-4">
    <!-- Card 1: Vendor Revenue & Collection -->
    <div class="col-md-6 col-xl-3">
        <div class="dash-kpi dash-kpi-primary">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">Vendor Revenue (Billed)</div>
                    <div class="fs-4 fw-bold tabular-nums text-dark">₹{{ number_format((float) $kpis['total_revenue'], 2) }}</div>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-wallet2"></i></div>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-success fw-semibold">Collected: ₹{{ number_format((float) $kpis['vendor_collections'], 0) }}</span>
                <span class="text-muted">{{ $ratios['collection_pct'] }}%</span>
            </div>
            <div class="progress mb-2" style="height:6px;">
                <div class="progress-bar bg-primary" style="width: {{ $ratios['collection_pct'] }}%"></div>
            </div>
            <div class="small text-danger fw-semibold">
                <i class="bi bi-clock-history me-1"></i> Receivable Due: ₹{{ number_format((float) $kpis['outstanding_vendors'], 2) }}
            </div>
        </div>
    </div>

    <!-- Card 2: Transporter Cost & Payable -->
    <div class="col-md-6 col-xl-3">
        <div class="dash-kpi dash-kpi-danger">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">Transporter Cost (Freight)</div>
                    <div class="fs-4 fw-bold tabular-nums text-dark">₹{{ number_format((float) $kpis['total_transport_cost'], 2) }}</div>
                </div>
                <div class="kpi-icon bg-danger-subtle text-danger"><i class="bi bi-truck"></i></div>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-dark fw-semibold">Paid: ₹{{ number_format((float) $kpis['transporter_payments'], 0) }}</span>
                <span class="text-muted">{{ $ratios['transporter_paid_pct'] }}%</span>
            </div>
            <div class="progress mb-2" style="height:6px;">
                <div class="progress-bar bg-danger" style="width: {{ $ratios['transporter_paid_pct'] }}%"></div>
            </div>
            <div class="small text-danger fw-semibold">
                <i class="bi bi-exclamation-circle me-1"></i> Payable Due: ₹{{ number_format((float) $kpis['outstanding_transporters'], 2) }}
            </div>
        </div>
    </div>

    <!-- Card 3: Gross & Net Profit -->
    <div class="col-md-6 col-xl-3">
        <div class="dash-kpi dash-kpi-success">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">Company Net Profit</div>
                    <div class="fs-4 fw-bold tabular-nums {{ bccomp($kpis['net_profit'], '0', 2) >= 0 ? 'text-success' : 'text-danger' }}">
                        ₹{{ number_format((float) $kpis['net_profit'], 2) }}
                    </div>
                </div>
                <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-graph-up-arrow"></i></div>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Gross Profit:</span>
                <span class="fw-bold text-success tabular-nums">₹{{ number_format((float) $kpis['gross_profit'], 2) }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Operational Expenses:</span>
                <span class="fw-semibold text-danger tabular-nums">− ₹{{ number_format((float) $kpis['operational_expenses'], 2) }}</span>
            </div>
            <div class="small text-success fw-semibold mt-1">
                <span class="badge bg-success-subtle text-success border border-success-subtle">Gross Margin: {{ $ratios['gross_margin_pct'] }}%</span>
            </div>
        </div>
    </div>

    <!-- Card 4: Network & Today's Activity -->
    <div class="col-md-6 col-xl-3">
        <div class="dash-kpi dash-kpi-indigo">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">Today's Bookings</div>
                    <div class="fs-4 fw-bold tabular-nums text-dark">{{ $kpis['todays_bookings'] }}</div>
                </div>
                <div class="kpi-icon bg-info-subtle text-info-emphasis"><i class="bi bi-buildings"></i></div>
            </div>
            <div class="row g-1 text-center small mt-2">
                <div class="col-4">
                    <div class="p-1 rounded bg-light border">
                        <div class="fw-bold">{{ $kpis['total_vendors'] }}</div>
                        <div class="text-muted" style="font-size:0.7rem;">Vendors</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-1 rounded bg-light border">
                        <div class="fw-bold">{{ $kpis['total_products'] }}</div>
                        <div class="text-muted" style="font-size:0.7rem;">Products</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-1 rounded bg-light border">
                        <div class="fw-bold">{{ $kpis['active_vehicles'] }}</div>
                        <div class="text-muted" style="font-size:0.7rem;">Vehicles</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4. Analytics Charts (Clean Visual Storytelling) -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <x-erp.card title="Daily Booking Volume (14 Days)">
            <x-slot:headerActions><span class="badge bg-primary-subtle text-primary">Bookings/Day</span></x-slot:headerActions>
            <canvas id="dailyBookingsChart" height="190"></canvas>
        </x-erp.card>
    </div>
    <div class="col-lg-4">
        <x-erp.card title="Monthly Vendor Collections (₹)">
            <x-slot:headerActions><span class="badge bg-info-subtle text-info-emphasis">Cash Inflow</span></x-slot:headerActions>
            <canvas id="monthlyCollectionChart" height="190"></canvas>
        </x-erp.card>
    </div>
    <div class="col-lg-4">
        <x-erp.card title="Monthly Net Profit Trend (₹)">
            <x-slot:headerActions><span class="badge bg-success-subtle text-success">Net Profit</span></x-slot:headerActions>
            <canvas id="monthlyProfitChart" height="190"></canvas>
        </x-erp.card>
    </div>
</div>

<!-- 5. City-wise Dispatches & Route Profitability Leaderboard -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <x-erp.card title="City-wise Dispatch Share">
            <canvas id="cityDispatchChart" height="225"></canvas>
        </x-erp.card>
    </div>
    <div class="col-lg-8">
        <x-erp.card title="Top Profitable Routes">
            <x-slot:headerActions>
                @can('reports.view')
                    <a href="{{ route('profit-loss.index') }}" class="btn btn-sm btn-light border">Full P&amp;L Breakdown</a>
                @endcan
            </x-slot:headerActions>
            @if($routeProfitability->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr>
                            <th>Route</th>
                            <th class="text-center">Shipments</th>
                            <th class="text-end">Vendor Billed</th>
                            <th class="text-end">Transporter Cost</th>
                            <th class="text-end">Gross Profit</th>
                            <th style="width:120px;">Margin</th>
                        </tr>
                    </x-slot:head>
                    @foreach($routeProfitability as $rp)
                        @php
                            $rev = (float) $rp->revenue;
                            $prof = (float) $rp->profit;
                            $margin = $rev > 0 ? round(($prof / $rev) * 100, 1) : 0;
                        @endphp
                        <tr>
                            <td class="fw-semibold small">
                                <span class="text-dark">{{ $rp->origin }}</span>
                                <i class="bi bi-arrow-right text-primary mx-1"></i>
                                <span class="text-dark">{{ $rp->destination }}</span>
                            </td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $rp->shipments }}</span></td>
                            <td class="text-end tabular-nums small">₹{{ number_format($rev, 2) }}</td>
                            <td class="text-end tabular-nums small text-danger">₹{{ number_format((float) $rp->cost, 2) }}</td>
                            <td class="text-end tabular-nums small fw-bold text-success">₹{{ number_format($prof, 2) }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar bg-success" style="width: {{ max(0, min(100, $margin)) }}%"></div>
                                    </div>
                                    <span class="small text-muted tabular-nums">{{ $margin }}%</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-erp.table>
            @else
                <x-erp.empty-state title="No route profitability data yet" description="Create your first booking to see route-wise revenue, cost, and margin." />
            @endif
        </x-erp.card>
    </div>
</div>

<!-- 6. Live Operations Activity Feed -->
<div class="row g-3">
    <div class="col-lg-4">
        <x-erp.card title="Recent Bookings">
            <x-slot:headerActions><a href="{{ route('bookings.index') }}" class="btn btn-sm btn-light border">View All</a></x-slot:headerActions>
            @forelse($recentBookings as $b)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="dash-avatar bg-primary-subtle text-primary">{{ strtoupper(substr($b->vendor?->vendor_name ?? 'V', 0, 1)) }}</span>
                        <div class="min-w-0">
                            <a href="{{ route('bookings.show', $b) }}" class="fw-bold text-decoration-none">{{ $b->booking_number }}</a>
                            <div class="text-muted text-truncate">{{ $b->vendor?->vendor_name }}</div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0 ms-2">
                        <div class="fw-bold tabular-nums">₹{{ number_format((float) $b->total_vendor_amount, 2) }}</div>
                        <x-erp.status-badge :status="$b->status" />
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">No bookings recorded yet.</p>
            @endforelse
        </x-erp.card>
    </div>

    <div class="col-lg-4">
        <x-erp.card title="Recent Vendor Collections">
            <x-slot:headerActions><a href="{{ route('payments.index') }}" class="btn btn-sm btn-light border">View All</a></x-slot:headerActions>
            @forelse($recentPayments as $p)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="dash-avatar bg-success-subtle text-success"><i class="bi bi-currency-rupee"></i></span>
                        <div class="min-w-0">
                            <a href="{{ route('payments.show', $p) }}" class="fw-bold text-decoration-none">{{ $p->receipt_number }}</a>
                            <div class="text-muted text-truncate">{{ $p->vendor?->vendor_name }}</div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0 ms-2">
                        <div class="fw-bold tabular-nums text-success">₹{{ number_format((float) $p->amount, 2) }}</div>
                        <span class="badge bg-light text-dark border text-uppercase" style="font-size:0.68rem;">{{ str_replace('_', ' ', $p->payment_mode) }}</span>
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">No collections recorded yet.</p>
            @endforelse
        </x-erp.card>
    </div>

    <div class="col-lg-4">
        <x-erp.card title="Pending Deliveries (Action Needed)">
            <x-slot:headerActions><a href="{{ route('deliveries.create') }}" class="btn btn-sm btn-success">Record POD</a></x-slot:headerActions>
            @forelse($pendingDeliveries as $pd)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="dash-avatar bg-warning-subtle text-warning-emphasis"><i class="bi bi-truck"></i></span>
                        <div class="min-w-0">
                            <a href="{{ route('dispatches.show', $pd) }}" class="fw-bold text-decoration-none">{{ $pd->dispatch_number }}</a>
                            <div class="text-muted text-truncate">{{ $pd->destination?->destinationCity?->name }} · {{ $pd->transporter?->transporter_name }}</div>
                        </div>
                    </div>
                    <div class="flex-shrink-0 ms-2">
                        <x-erp.status-badge :status="$pd->status" />
                    </div>
                </div>
            @empty
                <div class="text-center py-4 small text-success">
                    <i class="bi bi-check-circle-fill fs-3 d-block mb-1"></i>
                    All active dispatches are delivered!
                </div>
            @endforelse
        </x-erp.card>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const charts = @json($charts);

    if (window.Chart) {
        new Chart(document.getElementById('dailyBookingsChart'), {
            type: 'bar',
            data: {
                labels: charts.dailyLabels,
                datasets: [{
                    label: 'Bookings',
                    data: charts.dailyCounts,
                    backgroundColor: 'rgba(37, 99, 235, 0.85)',
                    borderRadius: 6,
                    maxBarThickness: 22
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });

        new Chart(document.getElementById('monthlyCollectionChart'), {
            type: 'bar',
            data: {
                labels: charts.monthLabels,
                datasets: [{
                    label: 'Collections (₹)',
                    data: charts.monthCollectionData,
                    backgroundColor: 'rgba(8, 145, 178, 0.85)',
                    borderRadius: 6,
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true }
                }
            }
        });

        new Chart(document.getElementById('monthlyProfitChart'), {
            type: 'line',
            data: {
                labels: charts.monthLabels,
                datasets: [{
                    label: 'Net Profit (₹)',
                    data: charts.monthProfitData,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(5, 150, 105, 0.14)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#059669',
                    pointRadius: 4,
                    tension: 0.35,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true }
                }
            }
        });

        new Chart(document.getElementById('cityDispatchChart'), {
            type: 'doughnut',
            data: {
                labels: charts.cityLabels,
                datasets: [{
                    data: charts.cityCounts,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    backgroundColor: ['#2563eb', '#059669', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#475569']
                }]
            },
            options: {
                responsive: true,
                cutout: '64%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } } }
            }
        });
    }
});
</script>
@endpush
@endsection
