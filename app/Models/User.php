<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const PREMIUM_RESTRICTED_PERMISSIONS = [
        'reports.export',
        'data.export',
        'backup.manage',
    ];

    protected $fillable = [
        'company_id',
        'role_id',
        'name',
        'email',
        'username',
        'staff_code',
        'phone',
        'department',
        'designation',
        'password',
        'is_active',
        'is_company_admin',
        'use_custom_permissions',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'is_company_admin' => 'boolean',
            'use_custom_permissions' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function customPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function hasRole(string|array $roles): bool
    {
        if (! $this->role) {
            return false;
        }
        $roles = (array) $roles;

        return in_array($this->role->slug, $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isCompanyAdmin(): bool
    {
        return $this->is_company_admin || $this->hasRole(['company_admin', 'admin']);
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active || ! $this->role) {
            return false;
        }

        if ($this->role->slug === 'super_admin') {
            return true;
        }

        // Enforce subscription expiry restriction on premium permissions at backend & UI level
        if ($this->company_id && in_array($permissionSlug, self::PREMIUM_RESTRICTED_PERMISSIONS, true)) {
            $company = $this->relationLoaded('company') ? $this->company : $this->company()->first();
            if ($company && $company->isSubscriptionExpired()) {
                return false;
            }
        }

        if ($this->use_custom_permissions) {
            $perms = $this->relationLoaded('customPermissions')
                ? $this->customPermissions
                : $this->customPermissions()->get();

            return $perms->contains('slug', $permissionSlug);
        }

        $permissions = $this->role->relationLoaded('permissions')
            ? $this->role->permissions
            : $this->role->permissions()->get();

        return $permissions->contains('slug', $permissionSlug);
    }

    /**
     * Effective permissions list for display/audit.
     */
    public function effectivePermissionSlugs(): array
    {
        if ($this->isSuperAdmin()) {
            return Permission::pluck('slug')->all();
        }

        $base = $this->use_custom_permissions
            ? $this->customPermissions()->pluck('slug')->all()
            : ($this->role?->permissions()->pluck('slug')->all() ?? []);

        if ($this->company_id && $this->company?->isSubscriptionExpired()) {
            return array_values(array_diff($base, self::PREMIUM_RESTRICTED_PERMISSIONS));
        }

        return $base;
    }
}
