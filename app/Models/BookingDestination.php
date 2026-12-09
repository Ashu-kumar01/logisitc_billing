<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingDestination extends Model
{
    protected $fillable = [
        'booking_id',
        'destination_city_id',
        'destination_location_id',
        'destination_address',
        'receiver_name',
        'receiver_mobile',
        'expected_delivery_date',
        'vendor_charge_subtotal',
        'transporter_cost_subtotal',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'expected_delivery_date' => 'date',
            'vendor_charge_subtotal' => 'decimal:2',
            'transporter_cost_subtotal' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function destinationCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'destination_city_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class);
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }
}
