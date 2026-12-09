<?php

namespace App\Services;

use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SequenceService
{
    /**
     * Generate a guaranteed unique sequential code for a table/column scoped by tenant company.
     */
    public static function next(string $table, string $column, string $prefix, int $pad = 4): string
    {
        $companyId = TenantContext::id();
        $hasCompanyCol = Schema::hasColumn($table, 'company_id');

        $query = DB::table($table)->where($column, 'like', $prefix.'%');
        if ($hasCompanyCol && $companyId !== null) {
            $query->where('company_id', $companyId);
        }

        $latest = $query->orderByDesc('id')->value($column);

        $nextNumber = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, $pad, '0', STR_PAD_LEFT);
            $existsQuery = DB::table($table)->where($column, $candidate);
            if ($hasCompanyCol && $companyId !== null) {
                $existsQuery->where('company_id', $companyId);
            }
            $exists = $existsQuery->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
