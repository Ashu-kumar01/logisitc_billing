<?php

namespace Database\Seeders;

use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => '1 Month Plan',
                'slug' => '1-month-plan',
                'duration_months' => 1,
                'original_price' => 1499.00,
                'discounted_price' => 999.00,
                'badge_text' => 'Starter',
                'description' => 'Ideal for single-branch transporters testing full logistics ERP automation.',
                'features' => [
                    'Unlimited Bookings & Multi-Destination Consignments',
                    'Automatic Vendor & Transporter Rate Engine',
                    'PDF Receipts, Dispatch Challans & POD Tracking',
                    'Excel (.xlsx) & PDF Report Exports',
                    'Up to 10 Staff Users & Role-Based Permissions',
                ],
                'is_popular' => false,
                'sort_order' => 1,
            ],
            [
                'name' => '2 Months Plan',
                'slug' => '2-months-plan',
                'duration_months' => 2,
                'original_price' => 2998.00,
                'discounted_price' => 1899.00,
                'badge_text' => 'Short Term',
                'description' => 'Flexible bi-monthly billing with full multi-route P&L analytics.',
                'features' => [
                    'Everything in 1 Month Plan',
                    'Vendor & Transporter Double-Entry Ledgers',
                    'WhatsApp Shareable Receipt Links',
                    'Excel (.xlsx) & PDF Report Exports',
                    'Automated Company Data Backups',
                ],
                'is_popular' => false,
                'sort_order' => 2,
            ],
            [
                'name' => '3 Months Plan',
                'slug' => '3-months-plan',
                'duration_months' => 3,
                'original_price' => 4497.00,
                'discounted_price' => 2699.00,
                'badge_text' => 'Quarterly',
                'description' => 'Quarterly growth plan for expanding freight agencies.',
                'features' => [
                    'Everything in 2 Months Plan',
                    'Unlimited Staff Accounts & Granular RBAC',
                    'Route-wise & Product-wise Profit Analytics',
                    'GST Tax Invoicing & Vendor Statements',
                    'Priority Email & WhatsApp Support',
                ],
                'is_popular' => false,
                'sort_order' => 3,
            ],
            [
                'name' => '6 Months Plan',
                'slug' => '6-months-plan',
                'duration_months' => 6,
                'original_price' => 8994.00,
                'discounted_price' => 4999.00,
                'badge_text' => 'Half-Yearly',
                'description' => 'Save 44% on half-yearly logistics operations & financial automation.',
                'features' => [
                    'Everything in Quarterly Plan',
                    'Full Audit Trail & Rate Override Controls',
                    'All 13 Filterable Reports + Excel/PDF Exports',
                    'Automated Daily Cloud Backups',
                    'Priority Onboarding Assistance',
                ],
                'is_popular' => false,
                'sort_order' => 4,
            ],
            [
                'name' => '1 Year Plan',
                'slug' => '1-year-plan',
                'duration_months' => 12,
                'original_price' => 17988.00,
                'discounted_price' => 8999.00,
                'badge_text' => 'Most Popular',
                'description' => 'Best value annual plan for established transport & logistics companies.',
                'features' => [
                    'All ERP Modules Unlocked (Bookings to P&L)',
                    'Unlimited Staff, Vendors, Vehicles & Dispatches',
                    'Unlimited Excel (.xlsx), CSV & PDF Exports',
                    'Dedicated Tenant Database Isolation & Backups',
                    '50% Annual Savings + Priority Support',
                ],
                'is_popular' => true,
                'sort_order' => 5,
            ],
            [
                'name' => '2 Years Plan',
                'slug' => '2-years-plan',
                'duration_months' => 24,
                'original_price' => 35976.00,
                'discounted_price' => 15999.00,
                'badge_text' => 'Best Enterprise Value',
                'description' => 'Maximum long-term savings with 24 months of uninterrupted SaaS access.',
                'features' => [
                    'Everything in 1 Year Plan for 24 Months',
                    'Maximum 56% Discount Protection',
                    'Multi-Branch & Multi-Warehouse Ready',
                    'On-Demand JSON Tenant Backup & Recovery',
                    'Dedicated Account Manager',
                ],
                'is_popular' => false,
                'sort_order' => 6,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                array_merge($plan, ['is_active' => true])
            );
        }

        // Seed active special offers
        SubscriptionOffer::updateOrCreate(
            ['coupon_code' => 'LAUNCH20'],
            [
                'name' => 'SaaS Launch Special — Extra 20% Off',
                'discount_type' => 'percentage',
                'discount_value' => 20.00,
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addDays(45)->toDateString(),
                'applicable_plan_ids' => null,
                'is_limited_time' => true,
                'banner_text' => 'Limited-Time Offer: Use coupon LAUNCH20 for an extra 20% instant discount on any plan!',
                'is_active' => true,
            ]
        );
    }
}
