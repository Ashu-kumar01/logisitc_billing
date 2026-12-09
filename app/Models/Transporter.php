<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transporter extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'transporter_code',
        'transporter_name',
        'company_name',
        'mobile',
        'alternate_mobile',
        'email',
        'gst_number',
        'city_id',
        'address',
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

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(TransporterExpense::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TransporterPayment::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(TransporterRate::class);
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
     * Payable balance to transporter (credit - debit).
     */
    public function getOutstandingBalanceAttribute(): string
    {
        $hasLedger = LedgerEntry::where('account_type', 'transporter')
            ->where('account_id', $this->id)
            ->exists();

        if ($hasLedger) {
            $credits = (string) LedgerEntry::where('account_type', 'transporter')
                ->where('account_id', $this->id)
                ->sum('credit');
            $debits = (string) LedgerEntry::where('account_type', 'transporter')
                ->where('account_id', $this->id)
                ->sum('debit');

            return bcsub($credits, $debits, 2);
        }

        return $this->opening_balance_type === 'debit'
            ? bcmul((string) $this->opening_balance, '-1', 2)
            : (string) $this->opening_balance;
    }
}
