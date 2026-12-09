<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanOfferController extends Controller
{
    public function plans(): View
    {
        $plans = SubscriptionPlan::orderBy('sort_order')->get();

        return view('super_admin.plans.index', compact('plans'));
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'original_price' => ['required', 'numeric', 'min:0'],
            'discounted_price' => ['required', 'numeric', 'min:0', 'lte:original_price'],
            'badge_text' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'features_text' => ['nullable', 'string'],
            'is_popular' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $features = collect(explode("\n", (string) ($validated['features_text'] ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $plan->update([
            'name' => $validated['name'],
            'original_price' => $validated['original_price'],
            'discounted_price' => $validated['discounted_price'],
            'badge_text' => $validated['badge_text'] ?? null,
            'description' => $validated['description'] ?? null,
            'features' => ! empty($features) ? $features : $plan->features,
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Subscription plan {$plan->name} updated.");
    }

    public function offers(): View
    {
        $offers = SubscriptionOffer::latest('id')->get();
        $plans = SubscriptionPlan::orderBy('sort_order')->get();

        return view('super_admin.offers.index', compact('offers', 'plans'));
    }

    public function storeOffer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'coupon_code' => ['nullable', 'string', 'max:50', 'unique:subscription_offers,coupon_code'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'applicable_plan_ids' => ['nullable', 'array'],
            'applicable_plan_ids.*' => ['exists:subscription_plans,id'],
            'is_limited_time' => ['nullable', 'boolean'],
            'banner_text' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        SubscriptionOffer::create([
            'name' => $validated['name'],
            'coupon_code' => ! empty($validated['coupon_code']) ? strtoupper(trim($validated['coupon_code'])) : null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'applicable_plan_ids' => $validated['applicable_plan_ids'] ?? null,
            'is_limited_time' => $request->boolean('is_limited_time'),
            'banner_text' => $validated['banner_text'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Promotional offer created successfully.');
    }

    public function toggleOffer(SubscriptionOffer $offer): RedirectResponse
    {
        $offer->update(['is_active' => ! $offer->is_active]);

        return back()->with('success', "Offer {$offer->name} ".($offer->is_active ? 'enabled' : 'disabled').'.');
    }

    public function destroyOffer(SubscriptionOffer $offer): RedirectResponse
    {
        $offer->delete();

        return back()->with('success', 'Offer deleted.');
    }
}
