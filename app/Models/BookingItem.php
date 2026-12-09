<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingItem extends Model
{
    protected $fillable = [
        'booking_id',
        'booking_destination_id',
        'product_id',
        'unit_id',
        'description',
        'quantity',
        'dispatched_quantity',
        'delivered_quantity',
        'vendor_rate_id',
        'transporter_rate_id',
        'vendor_rate_type',
        'vendor_rate_amount',
        'vendor_minimum_charge',
        'vendor_charge',
        'transporter_rate_type',
        'transporter_rate_amount',
        'transporter_minimum_charge',
        'transporter_cost',
        'is_vendor_rate_overridden',
        'is_transporter_rate_overridden',
        'override_reason',
        'overridden_by',
        'item_profit',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'dispatched_quantity' => 'decimal:3',
            'delivered_quantity' => 'decimal:3',
            'vendor_rate_amount' => 'decimal:2',
            'vendor_minimum_charge' => 'decimal:2',
            'vendor_charge' => 'decimal:2',
            'transporter_rate_amount' => 'decimal:2',
            'transporter_minimum_charge' => 'decimal:2',
            'transporter_cost' => 'decimal:2',
            'item_profit' => 'decimal:2',
            'is_vendor_rate_overridden' => 'boolean',
            'is_transporter_rate_overridden' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(BookingDestination::class, 'booking_destination_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function vendorRate(): BelongsTo
    {
        return $this->belongsTo(VendorRate::class);
    }

    public function transporterRate(): BelongsTo
    {
        return $this->belongsTo(TransporterRate::class);
    }

    public function overriddenByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function dispatchItems(): HasMany
    {
        return $this->hasMany(DispatchItem::class);
    }

    public function getRemainingToDispatchAttribute(): string
    {
        return bcsub((string) $this->quantity, (string) $this->dispatched_quantity, 3);
    }
}
