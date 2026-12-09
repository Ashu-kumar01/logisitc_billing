@extends('layouts.app')
@section('title', 'Subscription Plans')
@section('page_title', 'Subscription Plans & Upgrade')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Subscription Plans</li>
@endsection
@section('page_actions')
    <a href="{{ route('subscription.billing') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i> Billing &amp; Invoices</a>
@endsection

@section('content')
@if($company)
<div class="erp-card p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <div class="small text-muted">Current Company Workspace</div>
        <div class="fw-bold">{{ $company->name }} ({{ $company->company_code }})</div>
    </div>
    <div>
        <span class="badge bg-{{ $company->isSubscriptionExpired() ? 'danger' : 'success' }} me-2">
            {{ strtoupper($company->subscription_status) }}
        </span>
        <span class="small text-muted">
            Plan: <strong>{{ $company->currentPlan?->name ?? 'Trial' }}</strong>
            @if($company->subscription_ends_at)
                · Expires: <strong>{{ $company->subscription_ends_at->format('d M Y') }}</strong>
            @endif
        </span>
    </div>
</div>
@endif

@if($activeOffers->count())
    <div class="alert alert-primary border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1"><i class="bi bi-gift-fill me-1 text-warning"></i> Active Special Offers</div>
        <div class="small d-flex flex-wrap gap-3">
            @foreach($activeOffers as $offer)
                <span>
                    <strong>{{ $offer->name }}</strong>
                    ({{ $offer->discount_type === 'percentage' ? $offer->discount_value.'% OFF' : '₹'.$offer->discount_value.' OFF' }})
                    @if($offer->coupon_code) · Coupon: <code class="bg-white px-2 py-1 rounded text-primary fw-bold">{{ $offer->coupon_code }}</code> @endif
                    @if($offer->is_limited_time) · Ends {{ $offer->end_date->format('d M Y') }} @endif
                </span>
            @endforeach
        </div>
    </div>
@endif

<div class="erp-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="globalCouponInput" class="form-label small fw-semibold mb-1">Have a Promo / Coupon Code?</label>
            <input type="text" id="globalCouponInput" class="form-control form-control-sm text-uppercase" placeholder="e.g. LAUNCH20">
        </div>
        <div class="col-md-3">
            <button type="button" id="applyCouponAllBtn" class="btn btn-dark btn-sm"><i class="bi bi-tag me-1"></i> Apply Coupon to Plans</button>
        </div>
        <div class="col-md-4 small text-muted" id="couponFeedback"></div>
    </div>
</div>

<div class="row g-3">
    @foreach($plans as $plan)
        <div class="col-md-6 col-xl-4">
            <div class="erp-card h-100 d-flex flex-column p-4 {{ ($selectedPlanId == $plan->id || $plan->is_popular) ? 'border-primary border-2 shadow-sm' : '' }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge {{ $plan->is_popular ? 'bg-primary' : 'bg-secondary-subtle text-dark' }}">{{ $plan->badge_text ?: $plan->duration_months.'M' }}</span>
                    @if($plan->discount_percentage > 0)
                        <span class="badge bg-success-subtle text-success">Save {{ $plan->discount_percentage }}%</span>
                    @endif
                </div>
                <h2 class="h5 fw-bold mb-1">{{ $plan->name }}</h2>
                <p class="small text-muted mb-3">{{ $plan->description }}</p>

                <div class="mb-3">
                    @if((float) $plan->original_price > (float) $plan->discounted_price)
                        <span class="text-muted text-decoration-line-through me-1">₹{{ number_format((float) $plan->original_price, 0) }}</span>
                    @endif
                    <span class="fs-3 fw-bold tabular-nums plan-price" data-plan-id="{{ $plan->id }}">₹{{ number_format((float) $plan->discounted_price, 0) }}</span>
                    <div class="small text-success fw-semibold">Savings: ₹{{ number_format((float) $plan->savings_amount, 0) }} · {{ $plan->validity_label }}</div>
                    <div class="small text-primary fw-semibold plan-coupon-note d-none" data-plan-id="{{ $plan->id }}"></div>
                </div>

                <ul class="list-unstyled small flex-grow-1 mb-4">
                    @foreach(($plan->features ?? []) as $feat)
                        <li class="mb-1"><i class="bi bi-check2-circle text-success me-1"></i> {{ $feat }}</li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('subscription.checkout') }}" class="mt-auto">
                    @csrf
                    <input type="hidden" name="subscription_plan_id" value="{{ $plan->id }}">
                    <input type="hidden" name="coupon_code" class="plan-coupon-field" value="">
                    <button type="submit" class="btn {{ $plan->is_popular ? 'btn-primary' : 'btn-outline-primary' }} w-100 fw-semibold">
                        <i class="bi bi-lightning-charge me-1"></i> Subscribe Now
                    </button>
                </form>
            </div>
        </div>
    @endforeach
</div>

@push('scripts')
<script>
document.getElementById('applyCouponAllBtn').addEventListener('click', async () => {
    const code = document.getElementById('globalCouponInput').value.trim();
    const feedback = document.getElementById('couponFeedback');
    document.querySelectorAll('.plan-coupon-field').forEach(inp => inp.value = code);

    if (!code) {
        feedback.textContent = 'Coupon cleared.';
        return;
    }

    let appliedAny = false;
    for (const el of document.querySelectorAll('.plan-price')) {
        const planId = el.dataset.planId;
        const note = document.querySelector(`.plan-coupon-note[data-plan-id="${planId}"]`);
        try {
            const res = await fetch("{{ route('subscription.preview-coupon') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ plan_id: planId, coupon_code: code })
            });
            if (res.ok) {
                const data = await res.json();
                el.textContent = '₹' + Math.round(parseFloat(data.total_amount)).toLocaleString('en-IN');
                note.textContent = `Coupon applied: -₹${data.discount_amount} (${data.offer_name})`;
                note.classList.remove('d-none');
                appliedAny = true;
            }
        } catch (e) {}
    }

    feedback.innerHTML = appliedAny
        ? '<span class="text-success fw-semibold">Coupon applied to eligible plans!</span>'
        : '<span class="text-danger fw-semibold">Coupon is invalid or expired.</span>';
});
</script>
@endpush
@endsection
