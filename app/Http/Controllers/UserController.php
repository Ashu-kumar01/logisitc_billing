<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SequenceService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $companyId = TenantContext::id();
        $query = User::with(['role', 'company'])->orderBy('name');

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('staff_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->query('role_id')) {
            $query->where('role_id', $roleId);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        return view('users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'roles' => $this->availableRoles(),
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => $this->availableRoles(),
            'permissionsByModule' => Permission::orderBy('module')->orderBy('name')->get()->groupBy('module'),
            'nextStaffCode' => SequenceService::next('users', 'staff_code', 'STF-', 4),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $allowedRoleIds = $this->availableRoles()->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'username' => ['nullable', 'string', 'alpha_dash', 'max:80', 'unique:users,username'],
            'staff_code' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:25'],
            'department' => ['nullable', 'string', 'max:80'],
            'designation' => ['nullable', 'string', 'max:80'],
            'role_id' => ['required', Rule::in($allowedRoleIds)],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
            'use_custom_permissions' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $useCustom = $request->boolean('use_custom_permissions');
        $user = User::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => ! empty($validated['username']) ? strtolower($validated['username']) : null,
            'staff_code' => ($validated['staff_code'] ?? null) ?: SequenceService::next('users', 'staff_code', 'STF-', 4),
            'phone' => $validated['phone'] ?? null,
            'department' => $validated['department'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'use_custom_permissions' => $useCustom,
        ]);

        if ($useCustom) {
            $user->customPermissions()->sync($validated['permissions'] ?? []);
        }

        AuditService::log('user_created', $user, null, ['name' => $user->name, 'email' => $user->email, 'role_id' => $user->role_id], "Created staff/user {$user->email}");

        return redirect()->route('users.index')->with('success', "Staff account {$user->name} created successfully.");
    }

    public function show(User $user): View
    {
        $this->authorizeTenantUser($user);
        $user->load(['role.permissions', 'customPermissions', 'company']);
        $recentLogs = $user->auditLogs()->latest('created_at')->take(25)->get();

        return view('users.show', compact('user', 'recentLogs'));
    }

    public function edit(User $user): View
    {
        $this->authorizeTenantUser($user);
        $user->load('customPermissions');

        return view('users.edit', [
            'user' => $user,
            'roles' => $this->availableRoles(),
            'permissionsByModule' => Permission::orderBy('module')->orderBy('name')->get()->groupBy('module'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTenantUser($user);
        $allowedRoleIds = $this->availableRoles()->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'alpha_dash', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'staff_code' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:25'],
            'department' => ['nullable', 'string', 'max:80'],
            'designation' => ['nullable', 'string', 'max:80'],
            'role_id' => ['required', Rule::in($allowedRoleIds)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
            'use_custom_permissions' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $old = ['name' => $user->name, 'email' => $user->email, 'role_id' => $user->role_id, 'is_active' => $user->is_active];
        $useCustom = $request->boolean('use_custom_permissions');

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => ! empty($validated['username']) ? strtolower($validated['username']) : null,
            'staff_code' => $validated['staff_code'] ?? $user->staff_code,
            'phone' => $validated['phone'] ?? null,
            'department' => $validated['department'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'role_id' => $validated['role_id'],
            'is_active' => $user->id === Auth::id() ? true : $request->boolean('is_active'),
            'use_custom_permissions' => $useCustom,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        $user->customPermissions()->sync($useCustom ? ($validated['permissions'] ?? []) : []);

        AuditService::log('user_updated', $user, $old, $updateData, "Updated user {$user->email}");

        return redirect()->route('users.index')->with('success', "Staff account {$user->name} updated.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->authorizeTenantUser($user);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $oldStatus = $user->is_active;
        $user->update(['is_active' => ! $oldStatus]);

        AuditService::log(
            $user->is_active ? 'user_activated' : 'user_deactivated',
            $user,
            ['is_active' => $oldStatus],
            ['is_active' => $user->is_active],
            ($user->is_active ? 'Activated' : 'Deactivated')." user {$user->email}"
        );

        return back()->with('success', "User {$user->name} ".($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeTenantUser($user);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();
        AuditService::log('user_deleted', $user, null, null, "Soft-deleted user {$user->email}");

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    private function availableRoles()
    {
        $query = Role::orderBy('name');
        if (! Auth::user()?->isSuperAdmin()) {
            $query->where('slug', '!=', 'super_admin');
        }

        return $query->get();
    }

    private function authorizeTenantUser(User $target): void
    {
        $companyId = TenantContext::id();
        if ($companyId !== null && (int) $target->company_id !== $companyId) {
            abort(403, 'Cross-company user access denied.');
        }
    }
}
