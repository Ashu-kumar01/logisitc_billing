<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\ExpenseCategory;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\SaasNotification;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\Unit;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanyRegistrationService
{
    public function registerCompany(array $data, ?User $actor = null): array
    {
        return DB::transaction(function () use ($data, $actor) {
            $companyCode = SequenceService::next('companies', 'company_code', 'CMP-', 4);
            $baseSlug = Str::slug($data['name']);
            $slug = $baseSlug;
            $suffix = 1;
            while (Company::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $plan = ! empty($data['subscription_plan_id'])
                ? SubscriptionPlan::findOrFail($data['subscription_plan_id'])
                : SubscriptionPlan::where('is_active', true)->orderBy('duration_months')->first();

            $startsAt = ! empty($data['subscription_starts_at'])
                ? $data['subscription_starts_at']
                : now()->toDateString();

            $endsAt = ! empty($data['subscription_ends_at'])
                ? $data['subscription_ends_at']
                : ($plan ? now()->parse($startsAt)->addMonths($plan->duration_months)->toDateString() : now()->addDays(14)->toDateString());

            $subStatus = $data['subscription_status'] ?? ($plan ? 'active' : 'trial');

            $company = Company::create([
                'company_code' => $companyCode,
                'name' => $data['name'],
                'slug' => $slug,
                'logo_path' => $data['logo_path'] ?? null,
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'address' => $data['address'] ?? null,
                'gst_number' => $data['gst_number'] ?? null,
                'status' => $data['status'] ?? 'active',
                'current_plan_id' => $plan?->id,
                'subscription_status' => $subStatus,
                'subscription_starts_at' => $startsAt,
                'subscription_ends_at' => $endsAt,
            ]);

            if ($plan) {
                CompanySubscription::create([
                    'company_id' => $company->id,
                    'subscription_plan_id' => $plan->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'amount_paid' => $data['amount_paid'] ?? $plan->discounted_price,
                    'status' => $subStatus === 'expired' ? 'expired' : 'active',
                ]);
            }

            // Initialize tenant-isolated master defaults for the new company
            $this->seedTenantDefaults($company);

            // Create Company Admin user account
            $adminRole = Role::where('slug', 'company_admin')->first()
                ?? Role::where('slug', 'admin')->firstOrFail();

            $adminEmail = $data['admin_email'] ?? $data['email'];
            $adminUsername = $data['admin_username'] ?? strtolower(str_replace('-', '', $companyCode)).'_admin';
            $plainPassword = ! empty($data['admin_password']) ? $data['admin_password'] : Str::password(12);

            $adminUser = User::create([
                'company_id' => $company->id,
                'role_id' => $adminRole->id,
                'name' => $data['admin_name'] ?? "{$company->name} Admin",
                'email' => $adminEmail,
                'username' => $adminUsername,
                'staff_code' => 'STF-0001',
                'phone' => $data['mobile'],
                'department' => 'Administration',
                'designation' => 'Company Admin',
                'password' => Hash::make($plainPassword),
                'is_active' => true,
                'is_company_admin' => true,
                'email_verified_at' => now(),
            ]);

            SaasNotification::create([
                'company_id' => $company->id,
                'user_id' => $adminUser->id,
                'type' => 'success',
                'title' => 'Welcome to Logistics & Transport SaaS ERP',
                'message' => "Company {$company->name} ({$company->company_code}) has been initialized with isolated workspace & {$plan?->name} subscription.",
                'action_url' => route('dashboard'),
            ]);

            AuditService::log(
                'company_registered',
                $company,
                null,
                $company->toArray(),
                "Registered company {$company->name} ({$company->company_code})",
                $actor?->id
            );

            return [
                'company' => $company->fresh('currentPlan'),
                'admin_user' => $adminUser,
                'generated_password' => $plainPassword,
            ];
        });
    }

    public function seedTenantDefaults(Company $company): void
    {
        $prevTenant = TenantContext::id();
        TenantContext::setCompanyId($company->id);

        try {
            $units = [
                ['Piece', 'pcs', false],
                ['Box', 'box', false],
                ['Bag', 'bag', false],
                ['Kilogram', 'kg', true],
                ['Ton', 'ton', true],
                ['Carton', 'ctn', false],
            ];
            foreach ($units as [$name, $code, $dec]) {
                Unit::firstOrCreate(
                    ['company_id' => $company->id, 'short_code' => $code],
                    ['name' => $name, 'allows_decimal' => $dec, 'is_active' => true]
                );
            }

            foreach (['FMCG & Grocery', 'Hardware & Electrical', 'Pharmaceuticals', 'Textiles', 'Agri & Grains', 'General Cargo'] as $cat) {
                ProductCategory::firstOrCreate(
                    ['company_id' => $company->id, 'name' => $cat],
                    ['description' => "{$cat} category", 'is_active' => true]
                );
            }

            foreach (['Loading', 'Unloading', 'Labour', 'Packaging', 'Fuel', 'Toll & Parking', 'Other Operational Expenses'] as $ec) {
                ExpenseCategory::firstOrCreate(
                    ['company_id' => $company->id, 'name' => $ec],
                    ['is_active' => true]
                );
            }

            Setting::setValue('company_name', $company->name, 'company', 'string', 'Company Name', $company->id);
            Setting::setValue('company_address', $company->address ?? '', 'company', 'string', 'Company Address', $company->id);
            Setting::setValue('company_phone', $company->mobile, 'company', 'string', 'Company Phone', $company->id);
            Setting::setValue('company_email', $company->email, 'company', 'string', 'Company Email', $company->id);
            Setting::setValue('company_gstin', $company->gst_number ?? '', 'tax', 'string', 'Company GSTIN', $company->id);
            Setting::setValue('gst_enabled', $company->gst_number ? '1' : '0', 'tax', 'boolean', 'Enable GST', $company->id);
            Setting::setValue('gst_rate', '18', 'tax', 'string', 'GST Rate', $company->id);
        } finally {
            TenantContext::setCompanyId($prevTenant);
        }
    }
}
