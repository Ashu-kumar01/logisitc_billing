<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveSubscriptionFeature
{
    public function handle(Request $request, Closure $next, string $featureName = 'Data Export'): Response
    {
        $user = $request->user();
        if ($user && $user->isSuperAdmin() && ! $user->company_id) {
            return $next($request);
        }

        $company = TenantContext::company();
        if ($company && $company->isSubscriptionExpired()) {
            $msg = "{$featureName} is a premium feature and is restricted because your subscription has expired. Renew your plan to unlock exports immediately.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $msg,
                    'subscription_expired' => true,
                    'upgrade_url' => route('subscription.plans'),
                ], 402);
            }

            return back()
                ->with('subscription_restricted', $msg)
                ->with('error', $msg);
        }

        return $next($request);
    }
}
