<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function index(): View
    {
        $totalCompanies = Company::count();
        $activeCompanies = Company::where('status', 'active')
            ->where('subscription_status', 'active')
            ->where(function ($q) {
                $q->whereNull('subscription_ends_at')->orWhereDate('subscription_ends_at', '>=', now()->toDateString());
            })->count();
        $trialCompanies = Company::where('subscription_status', 'trial')->count();
        $expiredCompanies = Company::where('subscription_status', 'expired')
            ->orWhere(function ($q) {
                $q->whereNotNull('subscription_ends_at')->whereDate('subscription_ends_at', '<', now()->toDateString());
            })->count();

        $totalSubscribers = User::whereNotNull('company_id')->count();
        $totalSaasRevenue = bcadd((string) SubscriptionPayment::where('status', 'paid')->sum('total_amount'), '0', 2);
        $monthlySaasRevenue = bcadd((string) SubscriptionPayment::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('total_amount'), '0', 2);

        $recentCompanies = Company::with('currentPlan')->withCount('users')->latest('id')->take(8)->get();
        $recentPayments = SubscriptionPayment::with(['company', 'plan'])->latest('id')->take(8)->get();
        $recentRenewals = CompanySubscription::with(['company', 'plan'])->latest('id')->take(8)->get();
        $plansCount = SubscriptionPlan::where('is_active', true)->count();
        $offersCount = SubscriptionOffer::currentlyValid()->count();

        return view('super_admin.dashboard', compact(
            'totalCompanies',
            'activeCompanies',
            'trialCompanies',
            'expiredCompanies',
            'totalSubscribers',
            'totalSaasRevenue',
            'monthlySaasRevenue',
            'recentCompanies',
            'recentPayments',
            'recentRenewals',
            'plansCount',
            'offersCount'
        ));
    }

    public function reports(): View
    {
        $payments = SubscriptionPayment::with(['company', 'plan', 'offer'])->latest('id')->paginate(20);
        $planBreakdown = SubscriptionPlan::withCount('subscriptions')->orderBy('sort_order')->get();

        return view('super_admin.reports', compact('payments', 'planBreakdown'));
    }
}
