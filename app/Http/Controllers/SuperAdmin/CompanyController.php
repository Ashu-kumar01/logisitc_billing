<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyBackup;
use App\Models\CompanySubscription;
use App\Models\SubscriptionPlan;
use App\Services\AuditService;
use App\Services\CompanyBackupService;
use App\Services\CompanyRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $query = Company::with('currentPlan')->withCount('users')->latest('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($subStatus = $request->query('subscription_status')) {
            $query->where('subscription_status', $subStatus);
        }

        return view('super_admin.companies.index', [
            'companies' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('super_admin.companies.create', [
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, CompanyRegistrationService $registrationService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:150', 'unique:companies,email', 'unique:users,email'],
            'mobile' => ['required', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'subscription_starts_at' => ['required', 'date'],
            'subscription_ends_at' => ['required', 'date', 'after_or_equal:subscription_starts_at'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'admin_username' => ['nullable', 'string', 'alpha_dash', 'max:60', 'unique:users,username'],
            'admin_password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo_path'] = $request->file('logo')->store('companies/logos', 'public');
        }

        $result = $registrationService->registerCompany($validated, Auth::user());

        return redirect()->route('super-admin.companies.show', $result['company'])
            ->with('success', "Company {$result['company']->name} ({$result['company']->company_code}) registered! Admin Login: {$result['admin_user']->username} / {$result['admin_user']->email} | Initial Password: {$result['generated_password']}");
    }

    public function show(Company $company): View
    {
        $company->load(['currentPlan', 'users.role', 'subscriptions.plan', 'subscriptionPayments.plan', 'backups']);
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();

        return view('super_admin.companies.show', compact('company', 'plans'));
    }

    public function edit(Company $company): View
    {
        return view('super_admin.companies.edit', [
            'company' => $company,
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:150', Rule::unique('companies', 'email')->ignore($company->id)],
            'mobile' => ['required', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'subscription_status' => ['required', Rule::in(['trial', 'active', 'expired', 'cancelled'])],
            'subscription_starts_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo_path'] = $request->file('logo')->store('companies/logos', 'public');
        }

        $company->update($validated);
        AuditService::log('company_updated', $company, null, $validated, "Updated company {$company->name}");

        return redirect()->route('super-admin.companies.show', $company)->with('success', 'Company details updated.');
    }

    public function toggleStatus(Company $company): RedirectResponse
    {
        $next = $company->status === 'active' ? 'suspended' : 'active';
        $company->update(['status' => $next]);
        AuditService::log('company_status_changed', $company, null, ['status' => $next], "Changed company {$company->name} status to {$next}");

        return back()->with('success', "Company {$company->name} is now {$next}.");
    }

    public function upgradePlan(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'subscription_ends_at' => ['nullable', 'date'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $startsAt = now()->toDateString();
        $endsAt = $validated['subscription_ends_at'] ?? now()->addMonths($plan->duration_months)->toDateString();

        CompanySubscription::where('company_id', $company->id)->where('status', 'active')->update(['status' => 'expired']);
        CompanySubscription::create([
            'company_id' => $company->id,
            'subscription_plan_id' => $plan->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'amount_paid' => $plan->discounted_price,
            'status' => 'active',
        ]);

        $company->update([
            'status' => 'active',
            'current_plan_id' => $plan->id,
            'subscription_status' => 'active',
            'subscription_starts_at' => $startsAt,
            'subscription_ends_at' => $endsAt,
        ]);

        AuditService::log('company_plan_upgraded', $company, null, ['plan' => $plan->name, 'ends_at' => $endsAt], "Upgraded {$company->name} to {$plan->name}");

        return back()->with('success', "Company upgraded to {$plan->name} until {$endsAt}.");
    }

    public function createBackup(Company $company, CompanyBackupService $backupService): RedirectResponse
    {
        $backup = $backupService->createBackup($company, Auth::user());

        return back()->with('success', "Backup {$backup->file_name} generated for {$company->name}.");
    }

    public function downloadBackup(Company $company, CompanyBackup $backup)
    {
        if ($backup->company_id !== $company->id) {
            abort(403);
        }

        return Storage::disk('local')->download($backup->file_path, $backup->file_name);
    }
}
