<?php

namespace App\Models;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['company_id', 'key', 'value', 'group', 'type', 'label'];

    public static function getValue(string $key, mixed $default = null, ?int $companyId = null): mixed
    {
        $cid = $companyId ?? TenantContext::id();
        $cacheKey = 'erp_settings_'.($cid ?? 'platform');

        $settings = Cache::remember($cacheKey, 300, function () use ($cid) {
            $platform = static::query()->whereNull('company_id')->pluck('value', 'key')->toArray();
            if ($cid === null) {
                return $platform;
            }
            $tenant = static::query()->where('company_id', $cid)->pluck('value', 'key')->toArray();

            return array_merge($platform, $tenant);
        });

        return $settings[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string', ?string $label = null, ?int $companyId = null): void
    {
        $cid = $companyId ?? TenantContext::id();

        static::updateOrCreate(
            ['company_id' => $cid, 'key' => $key],
            [
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'group' => $group,
                'type' => $type,
                'label' => $label ?? ucwords(str_replace('_', ' ', $key)),
            ]
        );
        Cache::forget('erp_settings_'.($cid ?? 'platform'));
    }
}
