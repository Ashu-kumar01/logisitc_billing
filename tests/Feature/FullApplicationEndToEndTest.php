<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Company;
use App\Models\Delivery;
use App\Models\Dispatch;
use App\Models\Expense;
use App\Models\Location;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Transporter;
use App\Models\TransporterExpense;
use App\Models\TransporterRate;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Vendor;
use App\Models\VendorRate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullApplicationEndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_detail_edit_pdf_api_and_saas_get_route_renders_without_error(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@logisticserp.local')->firstOrFail();

        $vendor = Vendor::firstOrFail();
        $product = Product::firstOrFail();
        $location = Location::firstOrFail();
        $transporter = Transporter::firstOrFail();
        $vehicle = Vehicle::firstOrFail();
        $vendorRate = VendorRate::firstOrFail();
        $transporterRate = TransporterRate::firstOrFail();
        $booking = Booking::firstOrFail();
        $receipt = Receipt::firstOrFail();
        $dispatch = Dispatch::firstOrFail();
        $delivery = Delivery::firstOrFail();
        $payment = BookingPayment::firstOrFail();
        $transporterExpense = TransporterExpense::firstOrFail();
        $expense = Expense::firstOrFail();
        $role = Role::where('slug', 'manager')->firstOrFail();
        $staff = User::where('email', 'manager@logisticserp.local')->firstOrFail();

        // Guest auth routes
        foreach (['/login', '/forgot-password', '/plans', '/pricing', '/features', '/signup', '/sitemap.xml', '/robots.txt'] as $uri) {
            $this->get($uri)->assertOk();
        }

        // Tenant Admin detail, edit, PDF, and API routes
        $tenantRoutes = [
            "/",
            "/dashboard",
            "/vendors/{$vendor->id}",
            "/vendors/{$vendor->id}/edit",
            "/vendors/{$vendor->id}/statement-pdf",
            "/products/{$product->id}",
            "/products/{$product->id}/edit",
            "/locations/{$location->id}",
            "/locations/{$location->id}/edit",
            "/transporters/{$transporter->id}",
            "/transporters/{$transporter->id}/edit",
            "/vehicles/{$vehicle->id}",
            "/vehicles/{$vehicle->id}/edit",
            "/vendor-rates/{$vendorRate->id}",
            "/vendor-rates/{$vendorRate->id}/edit",
            "/transporter-rates/{$transporterRate->id}",
            "/transporter-rates/{$transporterRate->id}/edit",
            "/bookings/{$booking->id}",
            "/bookings/{$booking->id}/edit",
            "/receipts/{$receipt->id}",
            "/receipts/{$receipt->id}/pdf",
            "/dispatches/{$dispatch->id}",
            "/dispatches/{$dispatch->id}/challan",
            "/deliveries/{$delivery->id}",
            "/payments/{$payment->id}",
            "/transporter-expenses/{$transporterExpense->id}",
            "/expenses/{$expense->id}",
            "/expenses/{$expense->id}/edit",
            "/users/{$staff->id}",
            "/users/{$staff->id}/edit",
            "/roles/{$role->id}/edit",
            "/subscription/plans",
            "/subscription/billing",
            "/api/bookings/{$booking->id}/destinations",
            "/api/vendors/{$vendor->id}/bookings",
        ];

        $this->actingAs($admin);
        foreach ($tenantRoutes as $uri) {
            $res = $this->get($uri);
            $this->assertTrue(
                $res->isOk(),
                "GET {$uri} returned HTTP {$res->status()} instead of 200"
            );
        }

        // Super Admin routes (with company_id = null)
        $company = Company::firstOrFail();
        $superAdminRoutes = [
            '/super-admin',
            '/super-admin/reports',
            '/super-admin/companies',
            '/super-admin/companies/create',
            "/super-admin/companies/{$company->id}",
            "/super-admin/companies/{$company->id}/edit",
            '/super-admin/plans',
            '/super-admin/offers',
            '/',
            '/dashboard',
        ];

        $this->post('/logout');
        $this->actingAs($superAdmin);
        foreach ($superAdminRoutes as $uri) {
            $res = $this->get($uri);
            $this->assertTrue(
                $res->isOk() || $res->isRedirect(),
                "SuperAdmin GET {$uri} returned unexpected HTTP {$res->status()}"
            );
        }
    }

    public function test_freshly_registered_company_with_zero_records_renders_all_modules_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $plan = SubscriptionPlan::firstOrFail();

        $this->post('/signup', [
            'name' => 'Empty Workspace Logistics',
            'email' => 'empty@logistics.test',
            'mobile' => '9000011111',
            'address' => 'New Delhi',
            'subscription_plan_id' => $plan->id,
            'admin_name' => 'Empty Admin',
            'admin_username' => 'empty_admin',
            'admin_password' => 'Empty@1234',
            'admin_password_confirmation' => 'Empty@1234',
        ])->assertRedirect();

        $emptyAdmin = User::where('username', 'empty_admin')->firstOrFail();
        $this->actingAs($emptyAdmin);

        $emptyTenantPages = [
            '/',
            '/dashboard',
            '/bookings',
            '/bookings/create',
            '/receipts',
            '/dispatches',
            '/dispatches/create',
            '/deliveries',
            '/deliveries/create',
            '/payments',
            '/payments/create',
            '/transporter-expenses',
            '/expenses',
            '/expenses/create',
            '/ledgers/vendors',
            '/ledgers/transporters',
            '/vendors',
            '/vendors/create',
            '/products',
            '/products/create',
            '/locations',
            '/locations/create',
            '/transporters',
            '/transporters/create',
            '/vehicles',
            '/vehicles/create',
            '/vendor-rates',
            '/vendor-rates/create',
            '/transporter-rates',
            '/transporter-rates/create',
            '/profit-loss',
            '/reports',
            '/reports/pdf',
            '/reports/excel',
            '/users',
            '/users/create',
            '/roles',
            '/settings',
            '/audit-logs',
            '/subscription/plans',
            '/subscription/billing',
        ];

        foreach ($emptyTenantPages as $uri) {
            $res = $this->get($uri);
            $status = $res->getStatusCode();
            $this->assertTrue(
                $res->isOk(),
                "Fresh empty tenant GET {$uri} failed with HTTP {$status}"
            );
        }
    }

    public function test_all_crud_mutations_tax_invoice_coupon_preview_and_settings_work(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@logisticserp.local')->firstOrFail();

        $this->actingAs($admin);

        // Quick inline Category, Unit, City creation
        $this->post('/categories', ['name' => 'Electronics Test Cat'])->assertRedirect();
        $this->post('/units', ['name' => 'Pallet', 'short_name' => 'PLT'])->assertRedirect();
        $state = \App\Models\State::firstOrFail();
        $this->post('/cities', ['state_id' => $state->id, 'name' => 'Raigarh Test'])->assertRedirect();

        // Coupon preview JSON endpoint
        $plan = SubscriptionPlan::where('duration_months', 6)->firstOrFail();
        $this->postJson('/subscription/preview-coupon', [
            'plan_id' => $plan->id,
            'coupon_code' => 'LAUNCH20',
        ])->assertOk()->assertJsonStructure(['subtotal', 'discount_amount', 'total_amount', 'offer_name']);

        // Mark notifications read
        $this->post('/notifications/read')->assertRedirect();

        // Update Settings (enable GST) & generate GST Tax Invoice on a booking
        $this->put('/settings', [
            'company_name' => 'Chhattisgarh Freight & Logistics Co.',
            'company_phone' => '9826100001',
            'company_email' => 'info@cgfreight.in',
            'company_address' => 'Raipur, CG',
            'gst_enabled' => '1',
            'gst_number' => '22AABCU9603R1ZM',
            'gst_rate' => '18',
            'booking_terms' => 'Standard terms.',
        ])->assertRedirect();

        $booking = Booking::where('status', '!=', 'cancelled')->where('is_draft', false)->firstOrFail();
        $this->post("/bookings/{$booking->id}/invoice")->assertRedirect();

        // Update Booking metadata
        $this->put("/bookings/{$booking->id}", [
            'expected_dispatch_date' => $booking->booking_date->toDateString(),
            'expected_delivery_date' => $booking->booking_date->addDays(2)->toDateString(),
            'notes' => 'Updated dispatch notes',
        ])->assertRedirect();

        // Dispatch status update
        $dispatch = Dispatch::firstOrFail();
        $this->patch("/dispatches/{$dispatch->id}/status", [
            'status' => 'in_transit',
        ])->assertRedirect();

        // Create & update Operational Expense + Expense delete
        $cat = \App\Models\ExpenseCategory::firstOrFail();
        $this->post('/expenses', [
            'expense_category_id' => $cat->id,
            'expense_date' => now()->toDateString(),
            'amount' => '120.00',
            'payment_mode' => 'cash',
            'description' => 'Toll charges',
        ])->assertRedirect();
        $expense = Expense::latest('id')->firstOrFail();
        $this->put("/expenses/{$expense->id}", [
            'expense_category_id' => $cat->id,
            'expense_date' => now()->toDateString(),
            'amount' => '150.00',
            'payment_mode' => 'upi',
            'description' => 'Toll charges updated',
        ])->assertRedirect();
        $this->delete("/expenses/{$expense->id}")->assertRedirect();

        // Super Admin company upgrade & plan update
        $this->post('/logout');
        $this->actingAs($superAdmin);
        $company = Company::firstOrFail();
        $this->post("/super-admin/companies/{$company->id}/upgrade", [
            'subscription_plan_id' => $plan->id,
        ])->assertRedirect();

        $this->put("/super-admin/plans/{$plan->id}", [
            'name' => $plan->name,
            'original_price' => $plan->original_price,
            'discounted_price' => $plan->discounted_price,
            'badge_text' => 'Best Value',
            'is_active' => 1,
        ])->assertRedirect();
    }
}
