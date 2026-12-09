@extends('layouts.app')
@section('title', 'Razorpay Checkout')
@section('page_title', 'Complete Subscription Payment')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('subscription.plans') }}">Plans</a></li>
    <li class="breadcrumb-item active">Checkout</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <x-erp.card title="Order Summary ({{ $payment->invoice_number }})">
            <dl class="row small mb-3">
                <dt class="col-sm-5 text-muted">Company</dt><dd class="col-sm-7 fw-semibold">{{ $payment->company->name }} ({{ $payment->company->company_code }})</dd>
                <dt class="col-sm-5 text-muted">Selected Plan</dt><dd class="col-sm-7 fw-bold">{{ $payment->plan->name }} ({{ $payment->plan->validity_label }})</dd>
                <dt class="col-sm-5 text-muted">Gateway Order ID</dt><dd class="col-sm-7"><code>{{ $payment->gateway_order_id }}</code></dd>
                <dt class="col-sm-5 text-muted">Plan Subtotal</dt><dd class="col-sm-7 tabular-nums">₹{{ number_format((float) $payment->subtotal, 2) }}</dd>
                @if(bccomp((string) $payment->discount_amount, '0', 2) > 0)
                    <dt class="col-sm-5 text-muted">Offer / Coupon Discount</dt><dd class="col-sm-7 tabular-nums text-success">- ₹{{ number_format((float) $payment->discount_amount, 2) }}</dd>
                @endif
                <dt class="col-sm-5 fw-bold fs-6 border-top pt-2">Total Payable</dt><dd class="col-sm-7 fw-bold fs-5 text-primary tabular-nums border-top pt-2">₹{{ number_format((float) $payment->total_amount, 2) }}</dd>
            </dl>

            @if(!empty($razorpayKey))
                <button type="button" id="rzpPayBtn" class="btn btn-primary w-100 py-2 fw-semibold mb-2">
                    <i class="bi bi-credit-card me-1"></i> Pay ₹{{ number_format((float) $payment->total_amount, 2) }} via Razorpay
                </button>
            @else
                <div class="alert alert-info small mb-3">
                    <strong>Razorpay Sandbox Verification Mode:</strong> Live `RAZORPAY_KEY` is not set in `.env`. Use the verified HMAC-SHA256 sandbox payment buttons below to test payment capture and failure handling.
                </div>
                <form method="POST" action="{{ route('subscription.verify', $payment) }}" class="mb-2">
                    @csrf
                    <input type="hidden" name="razorpay_payment_id" value="{{ $sandboxPaymentId }}">
                    <input type="hidden" name="razorpay_signature" value="{{ $sandboxSignature }}">
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-check-circle-fill me-1"></i> Complete Verified Payment (₹{{ number_format((float) $payment->total_amount, 2) }})
                    </button>
                </form>
            @endif

            <form method="POST" action="{{ route('subscription.fail', $payment) }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Simulate / Cancel Failed Payment</button>
            </form>
        </x-erp.card>
    </div>
</div>

@if(!empty($razorpayKey))
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('rzpPayBtn').addEventListener('click', () => {
    const rzp = new Razorpay({
        key: @json($razorpayKey),
        amount: {{ (int) bcmul((string) $payment->total_amount, '100', 0) }},
        currency: 'INR',
        name: @json($payment->company->name),
        description: @json($payment->plan->name),
        order_id: @json($payment->gateway_order_id),
        handler: function (response) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @json(route('subscription.verify', $payment));
            form.innerHTML = `@csrf
                <input type="hidden" name="razorpay_payment_id" value="${response.razorpay_payment_id}">
                <input type="hidden" name="razorpay_signature" value="${response.razorpay_signature}">`;
            document.body.appendChild(form);
            form.submit();
        }
    });
    rzp.open();
});
</script>
@endpush
@endif
@endsection
