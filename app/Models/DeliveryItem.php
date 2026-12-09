<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryItem extends Model
{
    protected $fillable = [
        'delivery_id',
        'dispatch_item_id',
        'delivered_quantity',
        'damaged_quantity',
        'returned_quantity',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'delivered_quantity' => 'decimal:3',
            'damaged_quantity' => 'decimal:3',
            'returned_quantity' => 'decimal:3',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function dispatchItem(): BelongsTo
    {
        return $this->belongsTo(DispatchItem::class);
    }
}
