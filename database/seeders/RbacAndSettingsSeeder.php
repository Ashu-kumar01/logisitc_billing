<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacAndSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure subscription plans exist first
        $this->call(SubscriptionPlanSeeder::class);

        $permissionsData = [
            // Dashboard
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'module' => 'dashboard'],
            // Users & RBAC
            ['slug' => 'users.view', 'name' => 'View Users & Staff', 'module' => 'users'],
            ['slug' => 'users.manage', 'name' => 'Manage Users & Permissions', 'module' => 'users'],
            // Settings & Audit & SaaS
            ['slug' => 'settings.manage', 'name' => 'Manage Company & Tax Settings', 'module' => 'settings'],
            ['slug' => 'subscription.manage', 'name' => 'Manage Company Subscription & Billing', 'module' => 'subscription'],
            ['slug' => 'backup.manage', 'name' => 'Export & Manage Tenant Backups', 'module' => 'subscription'],
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'module' => 'audit'],
            // Masters
            ['slug' => 'masters.view', 'name' => 'View Master Records', 'module' => 'masters'],
            ['slug' => 'masters.manage', 'name' => 'Create/Edit/Delete Master Records', 'module' => 'masters'],
            ['slug' => 'rates.view', 'name' => 'View Rate Masters', 'module' => 'rates'],
            ['slug' => 'rates.manage', 'name' => 'Manage Vendor & Transporter Rates', 'module' => 'rates'],
            // Bookings
            ['slug' => 'bookings.view', 'name' => 'View Bookings & Receipts', 'module' => 'bookings'],
            ['slug' => 'bookings.create', 'name' => 'Create Bookings', 'module' => 'bookings'],
            ['slug' => 'bookings.edit', 'name' => 'Edit Bookings', 'module' => 'bookings'],
            ['slug' => 'bookings.cancel', 'name' => 'Cancel Bookings', 'module' => 'bookings'],
            ['slug' => 'bookings.override_rate', 'name' => 'Override Booking Rates Manually', 'module' => 'bookings'],
            // Dispatches & Deliveries
            ['slug' => 'dispatches.view', 'name' => 'View Dispatches', 'module' => 'dispatches'],
            ['slug' => 'dispatches.manage', 'name' => 'Create & Manage Dispatches', 'module' => 'dispatches'],
            ['slug' => 'deliveries.view', 'name' => 'View Deliveries', 'module' => 'deliveries'],
            ['slug' => 'deliveries.manage', 'name' => 'Record & Update Deliveries / POD', 'module' => 'deliveries'],
            // Finance & Ledgers
            ['slug' => 'payments.view', 'name' => 'View Payments & Collections', 'module' => 'finance'],
            ['slug' => 'payments.manage', 'name' => 'Record Vendor Collections & Refunds', 'module' => 'finance'],
            ['slug' => 'transporter_finance.manage', 'name' => 'Manage Transporter Expenses & Payments', 'module' => 'finance'],
            ['slug' => 'expenses.manage', 'name' => 'Manage Operational Expenses', 'module' => 'finance'],
            ['slug' => 'ledgers.view', 'name' => 'View Vendor & Transporter Ledgers', 'module' => 'finance'],
            // Reports & Exports
            ['slug' => 'reports.view', 'name' => 'View Reports & Profit/Loss', 'module' => 'reports'],
            ['slug' => 'reports.export', 'name' => 'Export Reports (PDF & Excel)', 'module' => 'reports'],
            ['slug' => 'data.export', 'name' => 'Export Bulk Data (CSV/Excel)', 'module' => 'reports'],
        ];

        $permissions = [];
        foreach ($permissionsData as $p) {
            $permissions[$p['slug']] = Permission::updateOrCreate(
                ['slug' => $p['slug']],
                ['name' => $p['name'], 'module' => $p['module']]
            );
        }

        $companyAdminPerms = array_keys($permissions);
        $rolesMatrix = [
            'super_admin' => [
                'name' => 'Super Admin',
                'description' => 'Platform owner with multi-company SaaS oversight, plans, offers, and global controls.',
                'permissions' => $companyAdminPerms,
            ],
            'company_admin' => [
                'name' => 'Company Admin',
                'description' => 'Full company-level operational, staff, subscription, financial, and master data management.',
                'permissions' => $companyAdminPerms,
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'Full operational, financial, master data, and user management access.',
                'permissions' => $companyAdminPerms,
            ],
            'manager' => [
                'name' => 'Manager',
                'description' => 'Operations & finance supervisor with rate override, cancellation, P&L, and approval rights.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'masters.manage', 'rates.view', 'rates.manage',
                    'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.cancel', 'bookings.override_rate',
                    'dispatches.view', 'dispatches.manage', 'deliveries.view', 'deliveries.manage',
                    'payments.view', 'payments.manage', 'transporter_finance.manage', 'expenses.manage',
                    'ledgers.view', 'reports.view', 'reports.export', 'data.export', 'audit.view',
                ],
            ],
            'booking_manager' => [
                'name' => 'Booking Manager',
                'description' => 'Manages bookings, rate overrides, customer receipts, and booking reports.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'rates.view',
                    'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.override_rate',
                    'payments.view', 'reports.view',
                ],
            ],
            'booking_staff' => [
                'name' => 'Booking Staff',
                'description' => 'Receives vendor goods, creates bookings, prints receipts, and views rates.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'rates.view',
                    'bookings.view', 'bookings.create', 'bookings.edit',
                    'payments.view',
                ],
            ],
            'dispatch_staff' => [
                'name' => 'Dispatch Staff',
                'description' => 'Creates dispatches, assigns transporters/vehicles, tracks transit & POD deliveries.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'bookings.view',
                    'dispatches.view', 'dispatches.manage', 'deliveries.view', 'deliveries.manage',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Manages vendor collections, transporter payments, ledgers, expenses, and financial exports.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'rates.view', 'bookings.view',
                    'payments.view', 'payments.manage', 'transporter_finance.manage', 'expenses.manage',
                    'ledgers.view', 'reports.view', 'reports.export', 'data.export',
                ],
            ],
            'accounts_staff' => [
                'name' => 'Accounts Staff',
                'description' => 'Handles vendor collections, transporter payments, expenses, ledgers, and financial reports.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'rates.view', 'bookings.view',
                    'payments.view', 'payments.manage', 'transporter_finance.manage', 'expenses.manage',
                    'ledgers.view', 'reports.view', 'reports.export', 'data.export',
                ],
            ],
            'staff' => [
                'name' => 'Staff',
                'description' => 'Standard operational staff for viewing & daily booking support.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'bookings.view', 'bookings.create',
                ],
            ],
            'viewer' => [
                'name' => 'Viewer',
                'description' => 'Read-only access to dashboards, bookings, dispatches, deliveries, and reports.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'rates.view', 'bookings.view',
                    'dispatches.view', 'deliveries.view', 'payments.view', 'ledgers.view', 'reports.view',
                ],
            ],
        ];

        $roleModels = [];
        foreach ($rolesMatrix as $slug => $cfg) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $cfg['name'],
                    'description' => $cfg['description'],
                    'is_system' => true,
                ]
            );
            $permIds = collect($cfg['permissions'])->map(fn ($s) => $permissions[$s]->id)->all();
            $role->permissions()->sync($permIds);
            $roleModels[$slug] = $role;
        }

        // Create Default Primary Tenant Company (CMP-0001)
        $annualPlan = SubscriptionPlan::where('slug', '1-year-plan')->first();
        $defaultCompany = Company::updateOrCreate(
            ['company_code' => 'CMP-0001'],
            [
                'name' => 'Chhattisgarh Freight & Logistics Co.',
                'slug' => 'chhattisgarh-freight-logistics',
                'email' => 'operations@cgfreightlogistics.local',
                'mobile' => '+91-98261-11220',
                'address' => 'Plot 42, Transport Nagar, Rawabhata, Raipur, Chhattisgarh - 492001',
                'status' => 'active',
                'current_plan_id' => $annualPlan?->id,
                'subscription_status' => 'active',
                'subscription_starts_at' => now()->subDays(15)->toDateString(),
                'subscription_ends_at' => now()->addMonths(11)->toDateString(),
            ]
        );

        if ($annualPlan && ! CompanySubscription::where('company_id', $defaultCompany->id)->exists()) {
            CompanySubscription::create([
                'company_id' => $defaultCompany->id,
                'subscription_plan_id' => $annualPlan->id,
                'starts_at' => $defaultCompany->subscription_starts_at,
                'ends_at' => $defaultCompany->subscription_ends_at,
                'amount_paid' => $annualPlan->discounted_price,
                'status' => 'active',
            ]);
        }

        // Seed documented development accounts
        $devUsers = [
            ['name' => 'Super Admin (Platform)', 'email' => 'superadmin@logisticserp.local', 'username' => 'superadmin', 'role' => 'super_admin', 'phone' => '9826100001', 'company_id' => null, 'is_company_admin' => false],
            ['name' => 'Admin User (Dev)', 'email' => 'admin@logisticserp.local', 'username' => 'admin', 'role' => 'admin', 'phone' => '9826100002', 'company_id' => $defaultCompany->id, 'is_company_admin' => true],
            ['name' => 'Operations Manager', 'email' => 'manager@logisticserp.local', 'username' => 'manager', 'role' => 'manager', 'phone' => '9826100003', 'company_id' => $defaultCompany->id, 'is_company_admin' => false],
            ['name' => 'Booking Counter Staff', 'email' => 'booking@logisticserp.local', 'username' => 'booking', 'role' => 'booking_staff', 'phone' => '9826100004', 'company_id' => $defaultCompany->id, 'is_company_admin' => false],
            ['name' => 'Dispatch Coordinator', 'email' => 'dispatch@logisticserp.local', 'username' => 'dispatch', 'role' => 'dispatch_staff', 'phone' => '9826100005', 'company_id' => $defaultCompany->id, 'is_company_admin' => false],
            ['name' => 'Accounts Executive', 'email' => 'accounts@logisticserp.local', 'username' => 'accounts', 'role' => 'accounts_staff', 'phone' => '9826100006', 'company_id' => $defaultCompany->id, 'is_company_admin' => false],
            ['name' => 'Audit Viewer', 'email' => 'viewer@logisticserp.local', 'username' => 'viewer', 'role' => 'viewer', 'phone' => '9826100007', 'company_id' => $defaultCompany->id, 'is_company_admin' => false],
        ];

        $defaultPassword = env('DEV_ADMIN_PASSWORD', 'Admin@12345');
        foreach ($devUsers as $idx => $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'company_id' => $u['company_id'],
                    'name' => $u['name'],
                    'username' => $u['username'],
                    'staff_code' => $u['company_id'] ? 'STF-'.str_pad((string) ($idx), 4, '0', STR_PAD_LEFT) : null,
                    'role_id' => $roleModels[$u['role']]->id,
                    'phone' => $u['phone'],
                    'password' => Hash::make($defaultPassword),
                    'is_active' => true,
                    'is_company_admin' => $u['is_company_admin'],
                    'email_verified_at' => now(),
                ]
            );
        }

        // Default ERP settings for primary company + platform defaults
        TenantContext::setCompanyId($defaultCompany->id);
        $settings = [
            ['company_name', 'Chhattisgarh Freight & Logistics Co.', 'company', 'string', 'Company Name'],
            ['company_tagline', 'Reliable Multi-City Product Booking & Freight ERP', 'company', 'string', 'Company Tagline'],
            ['company_address', 'Plot 42, Transport Nagar, Rawabhata, Raipur, Chhattisgarh - 492001', 'company', 'string', 'Company Address'],
            ['company_phone', '+91-771-4051200 / +91-98261-11220', 'company', 'string', 'Company Contact Numbers'],
            ['company_email', 'operations@cgfreightlogistics.local', 'company', 'string', 'Company Email'],
            ['company_gstin', '', 'tax', 'string', 'Company GSTIN'],
            ['gst_enabled', '0', 'tax', 'boolean', 'Enable GST Tax Invoicing'],
            ['gst_rate', '18', 'tax', 'string', 'Default GST Rate (%)'],
            ['booking_terms', '1. Goods are transported at owner risk unless insured separately. 2. Freight charges are payable as per agreed payment terms. 3. Verify package count and condition at delivery.', 'billing', 'string', 'Booking Receipt Terms & Conditions'],
            ['authorized_signatory', 'Authorized Signatory', 'billing', 'string', 'Authorized Signatory Label'],
            ['currency_symbol', '₹', 'general', 'string', 'Currency Symbol'],
        ];

        foreach ($settings as [$key, $val, $group, $type, $label]) {
            Setting::setValue($key, $val, $group, $type, $label, $defaultCompany->id);
        }
        TenantContext::reset();
    }
}
