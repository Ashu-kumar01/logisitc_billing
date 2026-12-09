<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return view('roles.index', compact('roles'));
    }

    public function edit(Role $role): View
    {
        $role->load('permissions');
        $permissionsByModule = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        return view('roles.edit', compact('role', 'permissionsByModule'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $oldPerms = $role->permissions()->pluck('slug')->toArray();

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        if ($role->slug !== 'super_admin') {
            $role->permissions()->sync($validated['permissions'] ?? []);
        }

        $newPerms = $role->permissions()->pluck('slug')->toArray();
        AuditService::log('role_permissions_updated', $role, ['permissions' => $oldPerms], ['permissions' => $newPerms], "Updated permissions for role {$role->name}");

        return redirect()->route('roles.index')->with('success', "Role {$role->name} permissions updated.");
    }
}
