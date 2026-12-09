<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\SaasNotification;
use App\Models\State;
use App\Models\SubscriptionOffer;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RbacAndSettingsSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasSubscriptionAndMultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $companyAAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RbacAndSettingsSeeder::class,
            SubscriptionPlanSeeder::class,
            MasterDataSeeder::class,
        ]);

        $this->superAdmin = User::where('email', 'superadmin@logisticserp.local')->firstOrFail();
        $this->companyAAdmin = User::where('email', 'admin@logisticserp.local')->firstOrFail();
    }

    public function test_public_seo_pages_sitemap_robots_and_private_noindex(): void
    {
        $this->get('/plans')
            ->assertOk()
            ->assertSee('1 Month Plan')
            ->assertSee('2 Years Plan')
            ->assertSee('LAUNCH20')
            ->assertSee('application/ld+json', false);

        $this->get('/pricing')->assertOk();
        $this->get('/features')->assertOk();
        $this->get('/signup')->assertOk();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/plans', false)
            ->assertSee('/features', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /super-admin', false)
            ->assertSee('Disallow: /login', false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('noindex, nofollow', false);
    }

    public function test_company_registration_and_strict_multi_tenant_isolation(): void
    {
        $plan = SubscriptionPlan::where('duration_months', 3)->firstOrFail();

        $response = $this->post('/signup', [
            'name' => 'Apex Cargo Solutions',
            'email' => 'owner@apexcargo.test',
            'mobile' => '9876543210',
            'address' => 'Raipur Industrial Area',
            'gst_number' => '22AAAAA0000A1Z5',
            'subscription_plan_id' => $plan->id,
            'admin_name' => 'Apex Admin',
            'admin_username' => 'apexadmin',
            'admin_password' => 'Password@123',
            'admin_password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect(route('subscription.plans', ['plan' => $plan->id]));

        $companyB = Company::where('email', 'owner@apexcargo.test')->firstOrFail();
        $this->assertEquals('CMP-0002', $companyB->company_code);
        $this->assertEquals('trial', $companyB->subscription_status);

        $companyBAdmin = User::where('username', 'apexadmin')->firstOrFail();
        $this->assertEquals($companyB->id, $companyBAdmin->company_id);

        // Company B creates its own isolated vendor
        $state = State::firstOrFail();
        $city = City::firstOrFail();

        $this->actingAs($companyBAdmin);
        $this->post('/vendors', [
            'vendor_code' => 'VND-B001',
            'vendor_name' => 'Tenant B Exclusive Vendor',
            'contact_person' => 'Apex Contact',
            'mobile' => '9111122222',
            'state_id' => $state->id,
            'city_id' => $city->id,
            'opening_balance' => '0',
            'opening_balance_type' => 'debit',
            'payment_terms' => '7 Days',
            'status' => 'active',
        ])->assertRedirect();

        $vendorB = Vendor::withoutGlobalScopes()->where('vendor_name', 'Tenant B Exclusive Vendor')->firstOrFail();
        $this->assertEquals($companyB->id, $vendorB->company_id);

        // Logout Company B so session flash does not carry over, then log in as Company A
        $this->post('/logout');

        // Company A must NOT see or access Company B's vendor
        $this->actingAs($this->companyAAdmin);
        $this->get('/vendors')
            ->assertOk()
            ->assertDontSee('Tenant B Exclusive Vendor');

        $this->get("/vendors/{$vendorB->id}")->assertNotFound();
    }

    public function test_company_admin_staff_creation_username_login_and_custom_permissions(): void
    {
        $staffRole = Role::where('slug', 'booking_staff')->firstOrFail();
        $permIds = Permission::whereIn('slug', ['bookings.view', 'bookings.create', 'reports.view'])->pluck('id')->all();

        $this->actingAs($this->companyAAdmin)
            ->post('/users', [
                'name' => 'Rohan Booking Staff',
                'email' => 'rohan.staff@logisticserp.local',
                'username' => 'rohan_bk01',
                'department' => 'Operations',
                'designation' => 'Senior Booking Clerk',
                'role_id' => $staffRole->id,
                'password' => 'StaffPass@123',
                'password_confirmation' => 'StaffPass@123',
                'is_active' => 1,
                'use_custom_permissions' => 1,
                'permissions' => $permIds,
            ])
            ->assertRedirect();

        $staff = User::where('username', 'rohan_bk01')->firstOrFail();
        $this->assertEquals($this->companyAAdmin->company_id, $staff->company_id);
        $this->assertStringStartsWith('STF-', (string) $staff->staff_code);

        // Logout admin and log in using username instead of email
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'rohan_bk01',
            'password' => 'StaffPass@123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($staff);

        // Allowed route
        $this->get('/bookings/create')->assertOk();
        $this->get('/reports')->assertOk();

        // Denied by custom permissions
        $this->get('/expenses')->assertForbidden();
        $this->get('/users')->assertForbidden();
    }

    public function test_expiry_notifications_and_graceful_restriction_on_expired_subscription(): void
    {
        $companyA = Company::findOrFail($this->companyAAdmin->company_id);

        // 1. 7-day, 3-day, and 1-day expiry notifications
        $companyA->update([
            'subscription_status' => 'active',
            'subscription_ends_at' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($this->companyAAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Your subscription plan will expire in 3 days');

        $this->assertDatabaseHas('saas_notifications', [
            'company_id' => $companyA->id,
            'type' => 'warning',
            'dedupe_key' => 'expiry_3_'.now()->addDays(3)->toDateString(),
        ]);

        // 2. Expired subscription allows essential ERP workflow, restricts exports & backups
        $companyA->update([
            'subscription_status' => 'expired',
            'subscription_ends_at' => now()->subDays(2)->toDateString(),
        ]);

        $this->companyAAdmin->refresh();
        $this->assertFalse($this->companyAAdmin->hasPermission('reports.export'));
        $this->assertFalse($this->companyAAdmin->hasPermission('backup.manage'));
        $this->assertTrue($this->companyAAdmin->hasPermission('bookings.create'));
        $this->assertTrue($this->companyAAdmin->hasPermission('reports.view'));

        $this->actingAs($this->companyAAdmin);
        $this->get('/dashboard')->assertOk()->assertSee('Expired');
        $this->get('/bookings/create')->assertOk();
        $this->get('/reports')->assertOk();

        // Draft booking + confirm still works on expired subscription
        $vendor = Vendor::firstOrFail();
        $city1 = City::where('name', 'Raipur')->firstOrFail();
        $city2 = City::where('name', 'Durg')->firstOrFail();
        $product = Product::firstOrFail();
        $unit = Unit::firstOrFail();

        $draftRes = $this->post('/bookings', [
            'booking_date' => now()->toDateString(),
            'vendor_id' => $vendor->id,
            'vendor_mobile' => $vendor->mobile,
            'pickup_city_id' => $city1->id,
            'pickup_address' => 'Raipur Yard',
            'is_draft' => 1,
            'destinations' => [[
                'destination_city_id' => $city2->id,
                'destination_address' => 'Durg Hub',
                'receiver_name' => 'Receiver',
                'receiver_mobile' => '9876500000',
                'items' => [[
                    'product_id' => $product->id,
                    'unit_id' => $unit->id,
                    'quantity' => 2,
                ]],
            ]],
        ]);
        $draftRes->assertRedirect();

        $draftBooking = Booking::latest('id')->firstOrFail();
        $this->assertTrue($draftBooking->is_draft);

        $this->post(route('bookings.confirm-draft', $draftBooking))->assertRedirect();
        $this->assertFalse($draftBooking->fresh()->is_draft);

        // Restricted exports must NOT download files when expired
        $this->get('/reports/excel')
            ->assertRedirect()
            ->assertSessionHas('subscription_restricted');

        $this->get('/reports/pdf')
            ->assertRedirect()
            ->assertSessionHas('subscription_restricted');

        $this->getJson('/reports/excel')
            ->assertStatus(402)
            ->assertJson(['subscription_expired' => true]);

        $this->post('/company/backup')
            ->assertRedirect()
            ->assertSessionHas('subscription_restricted');
    }

    public function test_razorpay_checkout_verification_webhook_and_permission_restoration(): void
    {
        $companyA = Company::findOrFail($this->companyAAdmin->company_id);
        $companyA->update([
            'subscription_status' => 'expired',
            'subscription_ends_at' => now()->subDays(5)->toDateString(),
        ]);

        $plan = SubscriptionPlan::where('duration_months', 6)->firstOrFail();

        $this->actingAs($this->companyAAdmin);

        // 1. Checkout with valid coupon LAUNCH20 (20% off)
        $this->post('/subscription/checkout', [
            'subscription_plan_id' => $plan->id,
            'coupon_code' => 'LAUNCH20',
        ])->assertRedirect();

        $payment = SubscriptionPayment::latest('id')->firstOrFail();
        $this->assertEquals('pending', $payment->status);
        $this->assertGreaterThan(0, (float) $payment->discount_amount);

        // 2. Invalid HMAC signature must fail and keep subscription expired
        $this->post("/subscription/verify/{$payment->id}", [
            'razorpay_payment_id' => 'pay_invalid_1',
            'razorpay_signature' => 'invalid_sig_xyz',
        ])->assertSessionHasErrors('payment');

        $this->assertEquals('expired', $companyA->fresh()->subscription_status);

        // 3. Payment failure keeps subscription expired
        $this->post("/subscription/fail/{$payment->id}", ['reason' => 'Card declined'])
            ->assertRedirect(route('subscription.plans'));
        $this->assertEquals('failed', $payment->fresh()->status);
        $this->assertEquals('expired', $companyA->fresh()->subscription_status);

        // 4. Webhook activation on fresh checkout order
        $this->post('/subscription/checkout', [
            'subscription_plan_id' => $plan->id,
        ])->assertRedirect();
        $paidAttempt = SubscriptionPayment::latest('id')->firstOrFail();

        $webhookBody = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_webhook_999',
                        'order_id' => $paidAttempt->gateway_order_id,
                    ],
                ],
            ],
        ]);
        $webhookSig = hash_hmac('sha256', $webhookBody, (string) config('services.razorpay.webhook_secret'));

        $this->withHeaders(['X-Razorpay-Signature' => $webhookSig])
            ->postJson('/webhooks/razorpay', json_decode($webhookBody, true))
            ->assertOk()
            ->assertJson(['handled' => true]);

        $companyA->refresh();
        $this->assertEquals('active', $companyA->subscription_status);
        $this->assertEquals('paid', $paidAttempt->fresh()->status);

        // Permissions automatically restored!
        $this->companyAAdmin->refresh();
        $this->assertTrue($this->companyAAdmin->hasPermission('reports.export'));
        $this->assertTrue($this->companyAAdmin->hasPermission('backup.manage'));

        $this->get('/reports/excel')->assertOk();
        $this->get("/subscription/invoice/{$paidAttempt->id}/pdf")->assertOk();
        $this->post('/company/backup')->assertRedirect()->assertSessionHas('success');
    }

    public function test_super_admin_platform_management_and_access_control(): void
    {
        // Regular company admin cannot access /super-admin
        $this->actingAs($this->companyAAdmin)
            ->get('/super-admin')
            ->assertForbidden();

        $this->actingAs($this->superAdmin);
        $this->get('/super-admin')->assertOk();
        $this->get('/super-admin/reports')->assertOk();
        $this->get('/super-admin/companies')->assertOk();
        $this->get('/super-admin/plans')->assertOk();
        $this->get('/super-admin/offers')->assertOk();

        // Register a new company from Super Admin panel
        $plan = SubscriptionPlan::where('duration_months', 12)->firstOrFail();
        $this->post('/super-admin/companies', [
            'name' => 'Metro Freight Movers',
            'email' => 'ops@metrofreight.test',
            'mobile' => '9988776655',
            'address' => 'Durg Road',
            'subscription_plan_id' => $plan->id,
            'subscription_starts_at' => now()->toDateString(),
            'subscription_ends_at' => now()->addYear()->toDateString(),
            'status' => 'active',
            'admin_name' => 'Metro Admin',
            'admin_username' => 'metro_admin',
            'admin_password' => 'Metro@1234',
            'admin_password_confirmation' => 'Metro@1234',
        ])->assertRedirect();

        $metro = Company::where('email', 'ops@metrofreight.test')->firstOrFail();

        // Create and download company backup
        $this->post("/super-admin/companies/{$metro->id}/backup")
            ->assertRedirect()
            ->assertSessionHas('success');

        $backup = $metro->backups()->firstOrFail();
        $this->get("/super-admin/companies/{$metro->id}/backup/{$backup->id}")->assertOk();

        // Create and toggle promotional offer
        $this->post('/super-admin/offers', [
            'name' => 'Festival 1500 Off',
            'coupon_code' => 'FEST1500',
            'discount_type' => 'fixed',
            'discount_value' => 1500,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'is_limited_time' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $offer = SubscriptionOffer::where('coupon_code', 'FEST1500')->firstOrFail();
        $this->assertTrue($offer->is_active);
        $this->patch("/super-admin/offers/{$offer->id}/toggle")->assertRedirect();
        $this->assertFalse($offer->fresh()->is_active);

        // Suspending company blocks its users from accessing workspace
        $this->patch("/super-admin/companies/{$metro->id}/toggle-status")->assertRedirect();
        $this->assertEquals('suspended', $metro->fresh()->status);

        $metroAdmin = User::where('username', 'metro_admin')->firstOrFail();
        $this->actingAs($metroAdmin)
            ->get('/dashboard')
            ->assertRedirect('/login');
    }
}
