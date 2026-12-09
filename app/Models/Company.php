<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_code',
        'name',
        'slug',
        'logo_path',
        'email',
        'mobile',
        'address',
        'gst_number',
        'status',
        'current_plan_id',
        'subscription_status',
        'subscription_starts_at',
        'subscription_ends_at',
        'last_backup_at',
    ];

    protected function casts(): array
    {
        return [
            'subscription_starts_at' => 'date',
            'subscription_ends_at' => 'date',
            'last_backup_at' => 'datetime',
        ];
    }

    public function currentPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'current_plan_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class);
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(SaasNotification::class);
    }

    public function backups(): HasMany
    {
        return $this->hasMany(CompanyBackup::class);
    }

    public function isSubscriptionActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if (! in_array($this->subscription_status, ['active', 'trial'], true)) {
            return false;
        }

        if ($this->subscription_ends_at && $this->subscription_ends_at->endOfDay()->isPast()) {
            return false;
        }

        return true;
    }

    public function isSubscriptionExpired(): bool
    {
        return ! $this->isSubscriptionActive();
    }

    /**
     * Days remaining until expiry (negative if already expired).
     */
    public function daysUntilExpiry(): ?int
    {
        if (! $this->subscription_ends_at) {
            return null;
        }

        return (int) Carbon::today()->diffInDays($this->subscription_ends_at->copy()->startOfDay(), false);
    }
}
