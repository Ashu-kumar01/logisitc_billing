<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DispatchItem extends Model
{
    protected $fillable = [
        'dispatch_id',
        'booking_item_id',
        'dispatched_quantity',
        'delivered_quantity',
        'unit_transport_cost',
        'line_transport_cost',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_quantity' => 'decimal:3',
            'delivered_quantity' => 'decimal:3',
            'unit_transport_cost' => 'decimal:2',
            'line_transport_cost' => 'decimal:2',
        ];
    }

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(Dispatch::class);
    }

    public function bookingItem(): BelongsTo
    {
        return $this->belongsTo(BookingItem::class);
    }

    public function deliveryItems(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function getPendingQuantityAttribute(): string
    {
        return bcsub((string) $this->dispatched_quantity, (string) $this->delivered_quantity, 3);
    }
}
