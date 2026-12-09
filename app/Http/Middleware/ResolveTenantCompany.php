<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantCompany
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function handle(Request $request, Closure $next): Response
    {
        TenantContext::reset();
        $user = $request->user();

        if ($user) {
            if ($user->isSuperAdmin() && ! $user->company_id) {
                TenantContext::bypass(true);
            } elseif ($user->company_id) {
                $company = $user->company()->first();
                if (! $company || in_array($company->status, ['suspended', 'inactive'], true)) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')
                        ->withErrors(['email' => 'Your company workspace is currently inactive or suspended. Please contact platform support.']);
                }

                TenantContext::setCompanyId($company->id);
                $subState = $this->subscriptionService->syncExpiryNotifications($company);

                // Share live subscription banner/state with all authenticated views
                view()->share('tenantCompany', $company->fresh('currentPlan'));
                view()->share('subscriptionAlert', $subState['alert']);
                view()->share('subscriptionDaysLeft', $subState['days_left']);
                view()->share('subscriptionExpired', $subState['is_expired']);
            }
        }

        try {
            return $next($request);
        } finally {
            TenantContext::reset();
        }
    }
}
