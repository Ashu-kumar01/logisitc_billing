<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPlan;
use App\Services\CompanyRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SubscriptionPublicController extends Controller
{
    public function plans(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $activeOffers = SubscriptionOffer::currentlyValid()->orderByDesc('is_limited_time')->get();

        return view('public.plans', compact('plans', 'activeOffers'));
    }

    public function features(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->take(3)->get();

        return view('public.features', compact('plans'));
    }

    public function showSignup(Request $request): View
    {
        return view('public.signup', [
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'selectedPlanId' => $request->query('plan'),
        ]);
    }

    public function registerCompany(Request $request, CompanyRegistrationService $registrationService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:150', 'unique:companies,email', 'unique:users,email'],
            'mobile' => ['required', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'subscription_plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_username' => ['required', 'string', 'alpha_dash', 'min:4', 'max:60', 'unique:users,username'],
            'admin_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Start new self-registered companies on a 14-day full-featured trial, or redirect to checkout if plan chosen
        $result = $registrationService->registerCompany([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'],
            'address' => $validated['address'] ?? null,
            'gst_number' => $validated['gst_number'] ?? null,
            'subscription_plan_id' => $validated['subscription_plan_id'] ?? null,
            'subscription_status' => 'trial',
            'subscription_starts_at' => now()->toDateString(),
            'subscription_ends_at' => now()->addDays(14)->toDateString(),
            'status' => 'active',
            'admin_name' => $validated['admin_name'],
            'admin_email' => $validated['email'],
            'admin_username' => $validated['admin_username'],
            'admin_password' => $validated['admin_password'],
        ]);

        Auth::login($result['admin_user']);
        $request->session()->regenerate();

        if (! empty($validated['subscription_plan_id'])) {
            return redirect()->route('subscription.plans', ['plan' => $validated['subscription_plan_id']])
                ->with('success', "Company {$result['company']->name} registered with 14-day Trial! Complete checkout below to activate your selected plan.");
        }

        return redirect()->route('dashboard')
            ->with('success', "Welcome! Company {$result['company']->name} ({$result['company']->company_code}) is ready with a 14-day trial.");
    }

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('public.plans'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('public.pricing'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('public.features'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('public.signup'), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ];

        $xml = view('public.sitemap', compact('urls'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /plans',
            'Allow: /pricing',
            'Allow: /features',
            'Allow: /signup',
            'Allow: /sitemap.xml',
            'Disallow: /login',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /dashboard',
            'Disallow: /super-admin',
            'Disallow: /bookings',
            'Disallow: /vendors',
            'Disallow: /dispatches',
            'Disallow: /deliveries',
            'Disallow: /payments',
            'Disallow: /reports',
            'Disallow: /users',
            'Disallow: /settings',
            'Disallow: /subscription',
            'Sitemap: '.route('public.sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200)->header('Content-Type', 'text/plain');
    }
}
