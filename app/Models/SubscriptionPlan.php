<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'duration_months',
        'original_price',
        'discounted_price',
        'badge_text',
        'description',
        'features',
        'is_popular',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'original_price' => 'decimal:2',
            'discounted_price' => 'decimal:2',
            'features' => 'array',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class);
    }

    public function getSavingsAmountAttribute(): string
    {
        return bcsub((string) $this->original_price, (string) $this->discounted_price, 2);
    }

    public function getDiscountPercentageAttribute(): int
    {
        if ((float) $this->original_price <= 0) {
            return 0;
        }

        return (int) round((((float) $this->original_price - (float) $this->discounted_price) / (float) $this->original_price) * 100);
    }

    public function getValidityLabelAttribute(): string
    {
        return $this->duration_months === 1
            ? '30 Days (1 Month)'
            : ($this->duration_months * 30)." Days ({$this->duration_months} Months)";
    }
}
