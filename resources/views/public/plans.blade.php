@extends('layouts.public')
@section('meta_title', 'Subscription Plans & Pricing — Logistics & Transport SaaS ERP')
@section('meta_description', 'Compare 1 Month, 2 Months, 3 Months, 6 Months, 1 Year, and 2 Years Logistics ERP SaaS plans with instant discounts, special offers, and Razorpay activation.')
@section('canonical_url', route('public.plans'))

@push('schema')
@php
    $schemaOffers = $plans->map(fn ($p) => [
        '@type' => 'Offer',
        'name' => $p->name,
        'price' => (string) $p->discounted_price,
        'priceCurrency' => 'INR',
        'availability' => 'https://schema.org/InStock',
    ])->values()->all();
    $schemaJson = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'Logistics & Transport Management SaaS ERP',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'offers' => $schemaOffers,
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
@endphp
<script type="application/ld+json">{!! $schemaJson !!}</script>
@endpush

@section('content')
<!-- Promotional Offer Banner -->
@if($activeOffers->count())
    <div class="bg-primary text-white py-2 px-3 text-center small">
        @foreach($activeOffers->take(2) as $offer)
            <span class="me-3">
                <i class="bi bi-megaphone-fill me-1 text-warning"></i>
                <strong>{{ $offer->banner_text ?: $offer->name }}</strong>
                @if($offer->coupon_code)
                    <span class="badge bg-warning text-dark ms-1">CODE: {{ $offer->coupon_code }}</span>
                @endif
                @if($offer->is_limited_time)
                    <span class="badge bg-danger ms-1">Limited Time · Ends {{ $offer->end_date->format('d M Y') }}</span>
                @endif
            </span>
        @endforeach
    </div>
@endif

<section class="py-5">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:740px;">
            <span class="badge bg-primary-subtle text-primary mb-2 px-3 py-2">TRANSPARENT SAAS PRICING</span>
            <h1 class="display-6 fw-bold mb-3">Choose the Right Plan for Your Logistics Company</h1>
            <p class="text-muted">Every plan includes isolated company workspace, multi-destination bookings, automatic vendor &amp; transporter rate calculation, POD tracking, double-entry ledgers, and real-time profit analytics.</p>
        </div>

        <div class="row g-4">
            @foreach($plans as $plan)
                <div class="col-md-6 col-lg-4">
                    <article class="erp-card h-100 d-flex flex-column p-4 {{ $plan->is_popular ? 'border-primary border-2 shadow' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge {{ $plan->is_popular ? 'bg-primary' : 'bg-secondary-subtle text-dark' }}">{{ $plan->badge_text ?: $plan->duration_months.' Months' }}</span>
                            @if($plan->discount_percentage > 0)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Save {{ $plan->discount_percentage }}%</span>
                            @endif
                        </div>

                        <h2 class="h4 fw-bold mb-1">{{ $plan->name }}</h2>
                        <p class="small text-muted mb-3">{{ $plan->description }}</p>

                        <div class="mb-3">
                            @if((float) $plan->original_price > (float) $plan->discounted_price)
                                <span class="text-muted text-decoration-line-through me-2">₹{{ number_format((float) $plan->original_price, 0) }}</span>
                            @endif
                            <span class="display-6 fw-bold text-dark tabular-nums">₹{{ number_format((float) $plan->discounted_price, 0) }}</span>
                            <div class="small text-success fw-semibold mt-1">
                                You Save ₹{{ number_format((float) $plan->savings_amount, 0) }} · Validity: {{ $plan->validity_label }}
                            </div>
                        </div>

                        <ul class="list-unstyled small flex-grow-1 mb-4">
                            @foreach(($plan->features ?? []) as $feat)
                                <li class="mb-2 d-flex align-items-start gap-2">
                                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="d-grid mt-auto">
                            @auth
                                <a href="{{ route('subscription.plans', ['plan' => $plan->id]) }}" class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-outline-primary' }} fw-semibold">
                                    Subscribe Now
                                </a>
                            @else
                                <a href="{{ route('public.signup', ['plan' => $plan->id]) }}" class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-outline-primary' }} fw-semibold">
                                    Subscribe Now
                                </a>
                            @endauth
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
