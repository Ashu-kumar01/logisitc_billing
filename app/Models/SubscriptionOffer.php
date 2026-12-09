<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionOffer extends Model
{
    protected $fillable = [
        'name',
        'coupon_code',
        'discount_type',
        'discount_value',
        'start_date',
        'end_date',
        'applicable_plan_ids',
        'is_limited_time',
        'banner_text',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'applicable_plan_ids' => 'array',
            'is_limited_time' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeCurrentlyValid($query)
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);
    }

    public function appliesToPlan(int $planId): bool
    {
        if (empty($this->applicable_plan_ids)) {
            return true;
        }

        return in_array($planId, array_map('intval', $this->applicable_plan_ids), true);
    }

    public function calculateDiscount(string $basePrice): string
    {
        if ($this->discount_type === 'percentage') {
            $disc = bcdiv(bcmul($basePrice, (string) $this->discount_value, 4), '100', 2);
        } else {
            $disc = bcadd((string) $this->discount_value, '0', 2);
        }

        return bccomp($disc, $basePrice, 2) > 0 ? $basePrice : $disc;
    }
}
