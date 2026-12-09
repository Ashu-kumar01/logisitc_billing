<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacAndSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsData = [
            // Dashboard
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'module' => 'dashboard'],
            // Users & RBAC
            ['slug' => 'users.view', 'name' => 'View Users', 'module' => 'users'],
            ['slug' => 'users.manage', 'name' => 'Manage Users & Roles', 'module' => 'users'],
            // Settings & Audit
            ['slug' => 'settings.manage', 'name' => 'Manage Company & Tax Settings', 'module' => 'settings'],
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
            // Reports & P&L
            ['slug' => 'reports.view', 'name' => 'View Reports & Profit/Loss', 'module' => 'reports'],
            ['slug' => 'reports.export', 'name' => 'Export Reports (PDF & Excel)', 'module' => 'reports'],
        ];

        $permissions = [];
        foreach ($permissionsData as $p) {
            $permissions[$p['slug']] = Permission::updateOrCreate(
                ['slug' => $p['slug']],
                ['name' => $p['name'], 'module' => $p['module']]
            );
        }

        $rolesMatrix = [
            'super_admin' => [
                'name' => 'Super Admin',
                'description' => 'Unrestricted system-wide access across all ERP modules and settings.',
                'permissions' => array_keys($permissions),
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'Full operational, financial, master data, and user management access.',
                'permissions' => array_keys($permissions),
            ],
            'manager' => [
                'name' => 'Manager',
                'description' => 'Operations & finance supervisor with rate override, cancellation, P&L, and approval rights.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'masters.manage', 'rates.view', 'rates.manage',
                    'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.cancel', 'bookings.override_rate',
                    'dispatches.view', 'dispatches.manage', 'deliveries.view', 'deliveries.manage',
                    'payments.view', 'payments.manage', 'transporter_finance.manage', 'expenses.manage',
                    'ledgers.view', 'reports.view', 'reports.export', 'audit.view',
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
            'accounts_staff' => [
                'name' => 'Accounts Staff',
                'description' => 'Handles vendor collections, transporter payments, expenses, ledgers, and financial reports.',
                'permissions' => [
                    'dashboard.view', 'masters.view', 'rates.view', 'bookings.view',
                    'payments.view', 'payments.manage', 'transporter_finance.manage', 'expenses.manage',
                    'ledgers.view', 'reports.view', 'reports.export',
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

        // Seed documented development accounts (non-production demo accounts)
        $devUsers = [
            ['name' => 'Super Admin (Dev)', 'email' => 'superadmin@logisticserp.local', 'role' => 'super_admin', 'phone' => '9826100001'],
            ['name' => 'Admin User (Dev)', 'email' => 'admin@logisticserp.local', 'role' => 'admin', 'phone' => '9826100002'],
            ['name' => 'Operations Manager', 'email' => 'manager@logisticserp.local', 'role' => 'manager', 'phone' => '9826100003'],
            ['name' => 'Booking Counter Staff', 'email' => 'booking@logisticserp.local', 'role' => 'booking_staff', 'phone' => '9826100004'],
            ['name' => 'Dispatch Coordinator', 'email' => 'dispatch@logisticserp.local', 'role' => 'dispatch_staff', 'phone' => '9826100005'],
            ['name' => 'Accounts Executive', 'email' => 'accounts@logisticserp.local', 'role' => 'accounts_staff', 'phone' => '9826100006'],
            ['name' => 'Audit Viewer', 'email' => 'viewer@logisticserp.local', 'role' => 'viewer', 'phone' => '9826100007'],
        ];

        $defaultPassword = env('DEV_ADMIN_PASSWORD', 'Admin@12345');
        foreach ($devUsers as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'role_id' => $roleModels[$u['role']]->id,
                    'phone' => $u['phone'],
                    'password' => Hash::make($defaultPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        // Default ERP settings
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
            Setting::setValue($key, $val, $group, $type, $label);
        }
    }
}
