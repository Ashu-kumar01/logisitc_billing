<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'booking_number',
        'booking_date',
        'vendor_id',
        'vendor_mobile',
        'pickup_city_id',
        'pickup_location_id',
        'pickup_address',
        'booking_staff_id',
        'expected_dispatch_date',
        'expected_delivery_date',
        'status',
        'is_draft',
        'total_quantity',
        'subtotal_vendor_charges',
        'extra_charges',
        'tax_amount',
        'total_vendor_amount',
        'estimated_transporter_cost',
        'actual_transporter_cost',
        'allocated_expenses',
        'paid_amount',
        'refunded_amount',
        'balance_amount',
        'notes',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by',
        'share_token',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'expected_dispatch_date' => 'date',
            'expected_delivery_date' => 'date',
            'cancelled_at' => 'datetime',
            'is_draft' => 'boolean',
            'total_quantity' => 'decimal:3',
            'subtotal_vendor_charges' => 'decimal:2',
            'extra_charges' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_vendor_amount' => 'decimal:2',
            'estimated_transporter_cost' => 'decimal:2',
            'actual_transporter_cost' => 'decimal:2',
            'allocated_expenses' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function pickupCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'pickup_city_id');
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    public function bookingStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booking_staff_id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(BookingDestination::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Effective transporter cost: uses actual dispatched/transporter expense cost if dispatches exist,
     * otherwise estimated cost from booking snapshot.
     */
    public function getEffectiveTransporterCostAttribute(): string
    {
        if (bccomp((string) $this->actual_transporter_cost, '0', 2) > 0) {
            return (string) $this->actual_transporter_cost;
        }

        return (string) $this->estimated_transporter_cost;
    }

    public function getGrossProfitAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return '0.00';
        }

        $revenue = bcadd((string) $this->subtotal_vendor_charges, (string) $this->extra_charges, 2);

        return bcsub($revenue, $this->effective_transporter_cost, 2);
    }

    public function getNetProfitAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return bcsub('0.00', (string) $this->allocated_expenses, 2);
        }

        return bcsub($this->gross_profit, (string) $this->allocated_expenses, 2);
    }
}
