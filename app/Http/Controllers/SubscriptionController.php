<?php

namespace App\Http\Controllers;

use App\Models\CompanyBackup;
use App\Models\SaasNotification;
use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\CompanyBackupService;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function plans(Request $request): View
    {
        $company = TenantContext::company();
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $activeOffers = SubscriptionOffer::currentlyValid()->orderByDesc('is_limited_time')->get();

        return view('subscription.plans', [
            'company' => $company,
            'plans' => $plans,
            'activeOffers' => $activeOffers,
            'selectedPlanId' => $request->query('plan'),
        ]);
    }

    public function previewCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);
        $pricing = $this->subscriptionService->calculatePricing($plan, $validated['coupon_code'] ?? null);

        return response()->json([
            'subtotal' => $pricing['subtotal'],
            'discount_amount' => $pricing['discount_amount'],
            'total_amount' => $pricing['total_amount'],
            'offer_name' => $pricing['offer']?->name,
        ]);
    }

    public function checkout(Request $request): RedirectResponse
    {
        $company = TenantContext::company();
        if (! $company) {
            return redirect()->route('super-admin.dashboard')->with('warning', 'Super Admin platform accounts do not require a company subscription.');
        }

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $plan = SubscriptionPlan::where('is_active', true)->findOrFail($validated['subscription_plan_id']);
        $payment = $this->subscriptionService->initiateCheckout(
            $company,
            $plan,
            $validated['coupon_code'] ?? null,
            'razorpay',
            Auth::user()
        );

        return redirect()->route('subscription.pay', $payment);
    }

    public function showPayment(SubscriptionPayment $payment): View
    {
        $company = TenantContext::company();
        if ($company && $payment->company_id !== $company->id) {
            abort(403);
        }

        $payment->load(['company', 'plan', 'offer']);
        $razorpayKey = config('services.razorpay.key');
        // Provide test HMAC signature generator only in local/debug sandbox when live key is unset
        $sandboxSignature = empty($razorpayKey)
            ? hash_hmac('sha256', $payment->gateway_order_id.'|pay_sandbox_'.$payment->id, (string) config('services.razorpay.secret'))
            : null;

        return view('subscription.checkout', [
            'payment' => $payment,
            'razorpayKey' => $razorpayKey,
            'sandboxPaymentId' => 'pay_sandbox_'.$payment->id,
            'sandboxSignature' => $sandboxSignature,
        ]);
    }

    public function verifyPayment(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $company = TenantContext::company();
        if ($company && $payment->company_id !== $company->id) {
            abort(403);
        }

        $validated = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $this->subscriptionService->activateAfterVerifiedPayment(
            $payment,
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
            $request->all()
        );

        return redirect()->route('subscription.billing')
            ->with('success', "Payment verified! Your {$payment->plan->name} subscription is now active and all company permissions have been restored.");
    }

    public function markFailed(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        $company = TenantContext::company();
        if ($company && $payment->company_id !== $company->id) {
            abort(403);
        }

        if ($payment->status !== 'paid') {
            $payment->update([
                'status' => 'failed',
                'payload' => ['reason' => $request->input('reason', 'Payment cancelled or declined by user')],
            ]);
        }

        return redirect()->route('subscription.plans')
            ->with('error', 'Payment failed or was cancelled. Subscription was not activated.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $rawBody = $request->getContent();

        $result = $this->subscriptionService->handleWebhookEvent($rawBody, $signature);

        return response()->json($result, 200);
    }

    public function billing(): View
    {
        $company = TenantContext::company();
        if (! $company) {
            abort(404);
        }

        $subscriptions = $company->subscriptions()->with(['plan', 'offer'])->latest('id')->get();
        $payments = $company->subscriptionPayments()->with(['plan', 'offer'])->latest('id')->paginate(15);
        $backups = $company->backups()->latest('id')->take(10)->get();

        return view('subscription.billing', compact('company', 'subscriptions', 'payments', 'backups'));
    }

    public function invoicePdf(SubscriptionPayment $payment)
    {
        $company = TenantContext::company();
        if ($company && $payment->company_id !== $company->id && ! Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        $payment->load(['company', 'plan', 'offer']);
        $pdf = Pdf::loadView('subscription.invoice_pdf', compact('payment'))->setPaper('a4', 'portrait');

        return $pdf->download("{$payment->invoice_number}.pdf");
    }

    public function markNotificationsRead(): RedirectResponse
    {
        $companyId = TenantContext::id();
        if ($companyId) {
            SaasNotification::where('company_id', $companyId)->update(['is_read' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function createBackup(CompanyBackupService $backupService): RedirectResponse
    {
        $company = TenantContext::company();
        if (! $company) {
            abort(403);
        }

        $backup = $backupService->createBackup($company, Auth::user());

        return back()->with('success', "Database snapshot {$backup->file_name} generated safely.");
    }

    public function downloadBackup(CompanyBackup $backup)
    {
        $company = TenantContext::company();
        if ($company && $backup->company_id !== $company->id && ! Auth::user()->isSuperAdmin()) {
            abort(403);
        }

        return Storage::disk('local')->download($backup->file_path, $backup->file_name);
    }
}
