<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'vendor_code',
        'vendor_name',
        'contact_person',
        'mobile',
        'alternate_mobile',
        'email',
        'gst_number',
        'pan_number',
        'state_id',
        'city_id',
        'pin_code',
        'full_address',
        'opening_balance',
        'opening_balance_type',
        'payment_terms',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
        ];
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(VendorRate::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Compute current receivable outstanding from ledger entries or bookings + payments.
     */
    public function getOutstandingBalanceAttribute(): string
    {
        $opening = $this->opening_balance_type === 'credit'
            ? bcmul((string) $this->opening_balance, '-1', 2)
            : (string) $this->opening_balance;

        $debits = (string) LedgerEntry::where('account_type', 'vendor')
            ->where('account_id', $this->id)
            ->sum('debit');
        $credits = (string) LedgerEntry::where('account_type', 'vendor')
            ->where('account_id', $this->id)
            ->sum('credit');

        $hasLedger = LedgerEntry::where('account_type', 'vendor')
            ->where('account_id', $this->id)
            ->exists();

        if ($hasLedger) {
            return bcsub($debits, $credits, 2);
        }

        return $opening;
    }
}
