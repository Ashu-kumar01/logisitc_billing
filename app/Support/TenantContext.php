<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    private static ?int $explicitCompanyId = null;

    private static bool $bypass = false;

    public static function setCompanyId(?int $companyId): void
    {
        self::$explicitCompanyId = $companyId;
    }

    public static function bypass(bool $state = true): void
    {
        self::$bypass = $state;
    }

    public static function isBypassed(): bool
    {
        return self::$bypass;
    }

    public static function id(): ?int
    {
        if (self::$bypass) {
            return null;
        }

        if (self::$explicitCompanyId !== null) {
            return self::$explicitCompanyId;
        }

        if (Auth::hasUser()) {
            $user = Auth::user();
            if ($user->company_id) {
                return (int) $user->company_id;
            }
        }

        return null;
    }

    public static function company(): ?Company
    {
        $id = self::id();

        return $id ? Company::with('currentPlan')->find($id) : null;
    }

    public static function reset(): void
    {
        self::$explicitCompanyId = null;
        self::$bypass = false;
    }
}
