<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\SaasNotification;
use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * Evaluate expiry countdown and create deduplicated 7-day, 3-day, 1-day, and expired alerts.
     */
    public function syncExpiryNotifications(Company $company): array
    {
        $daysLeft = $company->daysUntilExpiry();
        $alert = null;

        if ($company->subscription_status === 'expired' || ($daysLeft !== null && $daysLeft < 0)) {
            if ($company->subscription_status !== 'expired') {
                $company->update(['subscription_status' => 'expired']);
            }
            $this->createMilestoneNotification(
                $company,
                'danger',
                'Subscription Expired — Essential Mode Active',
                'Your subscription plan has expired. You can continue creating bookings, viewing/printing reports, and daily operations, while Excel/CSV/Data Exports are restricted until renewal.',
                'expired_'.now()->toDateString()
            );
            $alert = [
                'level' => 'danger',
                'days_left' => $daysLeft ?? 0,
                'is_expired' => true,
                'message' => 'Your subscription plan has expired. Daily operations remain active, while Excel/CSV/Data Exports and premium tools are locked until you renew.',
            ];
        } elseif ($daysLeft !== null && $daysLeft <= 7) {
            $milestone = match (true) {
                $daysLeft <= 1 => 1,
                $daysLeft <= 3 => 3,
                default => 7,
            };
            $dayText = $daysLeft === 0 ? 'today' : "in {$daysLeft} ".Str::plural('day', $daysLeft);

            $this->createMilestoneNotification(
                $company,
                $daysLeft <= 1 ? 'danger' : 'warning',
                "Subscription Expiring ({$milestone}-Day Reminder)",
                "Your subscription plan will expire {$dayText}. Please renew your plan to continue using all features.",
                "expiry_{$milestone}_".($company->subscription_ends_at?->toDateString() ?? now()->toDateString())
            );

            $alert = [
                'level' => $daysLeft <= 1 ? 'danger' : 'warning',
                'days_left' => $daysLeft,
                'is_expired' => false,
                'message' => "Your subscription plan will expire {$dayText}. Please renew your plan to continue using all features.",
            ];
        }

        return [
            'days_left' => $daysLeft,
            'is_expired' => $company->isSubscriptionExpired(),
            'alert' => $alert,
        ];
    }

    public function calculatePricing(SubscriptionPlan $plan, ?string $couponCode = null): array
    {
        $subtotal = bcadd((string) $plan->discounted_price, '0', 2);
        $offer = null;

        if (! empty(trim((string) $couponCode))) {
            $offer = SubscriptionOffer::currentlyValid()
                ->whereRaw('LOWER(coupon_code) = ?', [strtolower(trim($couponCode))])
                ->first();

            if (! $offer || ! $offer->appliesToPlan($plan->id)) {
                throw ValidationException::withMessages([
                    'coupon_code' => 'The coupon code is invalid, expired, or not applicable to this plan.',
                ]);
            }
        } else {
            // Auto-apply best active public banner offer (without coupon code requirement)
            $offer = SubscriptionOffer::currentlyValid()
                ->whereNull('coupon_code')
                ->get()
                ->filter(fn (SubscriptionOffer $o) => $o->appliesToPlan($plan->id))
                ->sortByDesc(fn (SubscriptionOffer $o) => (float) $o->calculateDiscount($subtotal))
                ->first();
        }

        $discountAmount = $offer ? $offer->calculateDiscount($subtotal) : '0.00';
        $afterDiscount = bcsub($subtotal, $discountAmount, 2);
        $taxAmount = '0.00';
        $totalAmount = bcadd($afterDiscount, $taxAmount, 2);

        return [
            'plan' => $plan,
            'offer' => $offer,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    public function initiateCheckout(Company $company, SubscriptionPlan $plan, ?string $couponCode = null, string $gateway = 'razorpay', ?User $actor = null): SubscriptionPayment
    {
        $pricing = $this->calculatePricing($plan, $couponCode);

        $invoiceNo = SequenceService::next('subscription_payments', 'invoice_number', 'SINV-', 5);
        $orderId = $this->createRazorpayOrder($pricing['total_amount'], $invoiceNo);

        return SubscriptionPayment::create([
            'company_id' => $company->id,
            'subscription_plan_id' => $plan->id,
            'offer_id' => $pricing['offer']?->id,
            'invoice_number' => $invoiceNo,
            'gateway' => $gateway,
            'gateway_order_id' => $orderId,
            'subtotal' => $pricing['subtotal'],
            'discount_amount' => $pricing['discount_amount'],
            'tax_amount' => $pricing['tax_amount'],
            'total_amount' => $pricing['total_amount'],
            'currency' => 'INR',
            'status' => 'pending',
            'created_by' => $actor?->id,
        ]);
    }

    public function verifyRazorpaySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.secret', env('RAZORPAY_SECRET', 'test_rzp_secret_key'));
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret', env('RAZORPAY_WEBHOOK_SECRET', 'test_rzp_webhook_secret'));
        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    public function activateAfterVerifiedPayment(
        SubscriptionPayment $payment,
        string $gatewayPaymentId,
        string $gatewaySignature,
        array $payload = []
    ): CompanySubscription {
        if (! $this->verifyRazorpaySignature((string) $payment->gateway_order_id, $gatewayPaymentId, $gatewaySignature)) {
            $payment->update([
                'status' => 'failed',
                'payload' => array_merge($payload, ['error' => 'Invalid payment signature']),
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Payment signature verification failed. Subscription was not activated.',
            ]);
        }

        return $this->finalizeActivation($payment, $gatewayPaymentId, $gatewaySignature, $payload);
    }

    public function handleWebhookEvent(string $rawBody, string $signature): array
    {
        if (! $this->verifyWebhookSignature($rawBody, $signature)) {
            abort(403, 'Invalid Razorpay webhook signature.');
        }

        $data = json_decode($rawBody, true) ?? [];
        $event = $data['event'] ?? '';
        $entity = $data['payload']['payment']['entity'] ?? [];
        $orderId = $entity['order_id'] ?? ($data['order_id'] ?? null);
        $paymentId = $entity['id'] ?? ($data['payment_id'] ?? null);

        if (! $orderId) {
            return ['handled' => false, 'reason' => 'Missing order_id'];
        }

        $payment = SubscriptionPayment::where('gateway_order_id', $orderId)->first();
        if (! $payment) {
            return ['handled' => false, 'reason' => 'Payment order not found'];
        }

        if ($event === 'payment.captured' || $event === 'order.paid') {
            $sub = $this->finalizeActivation($payment, (string) $paymentId, $signature, $data);

            return ['handled' => true, 'status' => 'activated', 'subscription_id' => $sub->id];
        }

        if ($event === 'payment.failed') {
            if ($payment->status !== 'paid') {
                $payment->update([
                    'status' => 'failed',
                    'gateway_payment_id' => $paymentId,
                    'payload' => $data,
                ]);
            }

            return ['handled' => true, 'status' => 'failed'];
        }

        return ['handled' => false, 'reason' => 'Unhandled event'];
    }

    private function finalizeActivation(
        SubscriptionPayment $payment,
        string $gatewayPaymentId,
        string $gatewaySignature,
        array $payload = []
    ): CompanySubscription {
        return DB::transaction(function () use ($payment, $gatewayPaymentId, $gatewaySignature, $payload) {
            $lockedPayment = SubscriptionPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status === 'paid' && $lockedPayment->company_subscription_id) {
                return CompanySubscription::findOrFail($lockedPayment->company_subscription_id);
            }

            $company = Company::where('id', $lockedPayment->company_id)->lockForUpdate()->firstOrFail();
            $plan = SubscriptionPlan::findOrFail($lockedPayment->subscription_plan_id);

            // Extend from current expiry if still active in future, else start today
            $baseDate = ($company->subscription_ends_at && $company->subscription_ends_at->isFuture())
                ? $company->subscription_ends_at->copy()
                : Carbon::today();

            $startsAt = $company->subscription_starts_at && $company->subscription_ends_at?->isFuture()
                ? $company->subscription_starts_at->copy()
                : Carbon::today();

            $endsAt = $baseDate->copy()->addMonths($plan->duration_months);

            CompanySubscription::where('company_id', $company->id)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            $subscription = CompanySubscription::create([
                'company_id' => $company->id,
                'subscription_plan_id' => $plan->id,
                'offer_id' => $lockedPayment->offer_id,
                'starts_at' => Carbon::today()->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'amount_paid' => $lockedPayment->total_amount,
                'status' => 'active',
            ]);

            $lockedPayment->update([
                'company_subscription_id' => $subscription->id,
                'gateway_payment_id' => $gatewayPaymentId,
                'gateway_signature' => $gatewaySignature,
                'status' => 'paid',
                'paid_at' => now(),
                'payload' => $payload,
            ]);

            $company->update([
                'status' => 'active',
                'current_plan_id' => $plan->id,
                'subscription_status' => 'active',
                'subscription_starts_at' => $startsAt->toDateString(),
                'subscription_ends_at' => $endsAt->toDateString(),
            ]);

            SaasNotification::create([
                'company_id' => $company->id,
                'type' => 'success',
                'title' => 'Subscription Activated & Permissions Restored',
                'message' => "Your {$plan->name} subscription is now active until {$endsAt->format('d M Y')}. All company staff permissions have been restored automatically.",
                'action_url' => route('subscription.billing'),
            ]);

            AuditService::log(
                'subscription_activated',
                $company,
                null,
                ['plan' => $plan->name, 'ends_at' => $endsAt->toDateString(), 'invoice' => $lockedPayment->invoice_number],
                "Activated {$plan->name} subscription for {$company->name} (Invoice {$lockedPayment->invoice_number})",
                $lockedPayment->created_by
            );

            return $subscription;
        });
    }

    private function createRazorpayOrder(string $amountInr, string $receiptNo): string
    {
        $key = config('services.razorpay.key', env('RAZORPAY_KEY'));
        $secret = config('services.razorpay.secret', env('RAZORPAY_SECRET'));

        if (! empty($key) && ! empty($secret) && ! app()->environment('testing')) {
            try {
                $paise = (int) bcmul($amountInr, '100', 0);
                $res = Http::withBasicAuth($key, $secret)
                    ->timeout(8)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => $paise,
                        'currency' => 'INR',
                        'receipt' => $receiptNo,
                    ]);
                if ($res->successful() && $res->json('id')) {
                    return $res->json('id');
                }
            } catch (\Throwable) {
                // Fall back to deterministic sandbox order ID when offline
            }
        }

        return 'order_rzp_'.Str::lower(Str::random(14));
    }

    private function createMilestoneNotification(Company $company, string $type, string $title, string $message, string $dedupeKey): void
    {
        $exists = SaasNotification::where('company_id', $company->id)
            ->where('dedupe_key', $dedupeKey)
            ->exists();

        if (! $exists) {
            SaasNotification::create([
                'company_id' => $company->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => route('subscription.plans'),
                'dedupe_key' => $dedupeKey,
            ]);
        }
    }
}
