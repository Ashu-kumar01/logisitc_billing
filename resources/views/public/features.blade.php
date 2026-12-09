@extends('layouts.public')
@section('meta_title', 'Features — Multi-Tenant Logistics, Freight Booking & Profit ERP')
@section('meta_description', 'Explore multi-destination product booking, automatic vendor & transporter rate masters, dispatch challans, POD delivery tracking, and company-isolated SaaS backups.')
@section('canonical_url', route('public.features'))

@section('content')
<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-primary-subtle text-primary mb-2 px-3 py-2">ENTERPRISE LOGISTICS SAAS</span>
                <h1 class="display-5 fw-bold mb-3">Built for Freight Brokers, Transport Agencies &amp; Multi-City Logistics Teams</h1>
                <p class="lead text-muted mb-4">Manage vendor collections, external transporter payouts, partial dispatches, and real-time net profit in one isolated cloud workspace.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('public.signup') }}" class="btn btn-primary px-4">Start 14-Day Free Trial</a>
                    <a href="{{ route('public.plans') }}" class="btn btn-outline-dark px-4">Compare Pricing Plans</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="erp-card p-4 bg-light">
                    <h2 class="h5 fw-bold mb-3">Why Transport Companies Choose Us</h2>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-2"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Strict Company-Wise Tenant Data Isolation &amp; Backups</li>
                        <li class="mb-2"><i class="bi bi-calculator-fill text-success me-2"></i>Separate Vendor vs Transporter Rate Engine (Fixed &amp; Qty)</li>
                        <li class="mb-2"><i class="bi bi-diagram-3-fill text-warning me-2"></i>Multi-Product &amp; Multi-Destination 5-Step Booking Wizard</li>
                        <li class="mb-2"><i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>Instant PDF Receipts, Challans &amp; WhatsApp Sharing</li>
                        <li><i class="bi bi-graph-up-arrow text-info me-2"></i>Accrual Gross &amp; Net Profit Tracking per Route &amp; Booking</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <h2 class="h3 fw-bold text-center mb-4">Complete End-to-End ERP Modules</h2>
        <div class="row g-3">
            @foreach([
                ['bi-box-seam', 'Multi-Destination Bookings', 'Create 5-step bookings with multiple drop cities, receivers, draft saving, and immutable rate snapshots.'],
                ['bi-truck', 'Dispatch & Partial Delivery', 'Assign transporters & vehicles, print Challan PDFs, and track partial/full deliveries with POD uploads.'],
                ['bi-journal-text', 'Double-Entry Ledgers', 'Automatic vendor receivable and transporter payable ledgers with date-range PDF statements.'],
                ['bi-people', 'Staff RBAC & Login IDs', 'Company Admins register staff with unique Login IDs, departments, and granular module permissions.'],
                ['bi-file-earmark-excel', '13 Reports & Exports', 'Booking, Route, Product, Vendor, Transporter, Outstanding, and P&L reports in PDF and Excel (.xlsx).'],
                ['bi-credit-card', 'Automated SaaS Billing', 'Razorpay checkout, webhook verification, promo offers, and automatic permission restoration on renewal.'],
            ] as [$icon, $title, $desc])
                <div class="col-md-4">
                    <div class="erp-card p-4 h-100">
                        <div class="kpi-icon bg-primary-subtle text-primary mb-3"><i class="bi {{ $icon }}"></i></div>
                        <h3 class="h5 fw-bold mb-2">{{ $title }}</h3>
                        <p class="small text-muted mb-0">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
