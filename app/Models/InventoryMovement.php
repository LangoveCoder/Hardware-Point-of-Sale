<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id',
        'actor_id',
        'source_type',
        'source_id',
        'movement_type',
        'location_code',
        'quantity_delta',
        'quantity_before',
        'quantity_after',
        'unit',
        'unit_cost',
        'reason',
        'meta',
    ];

    protected $casts = [
        'quantity_delta' => 'decimal:3',
        'quantity_before' => 'decimal:3',
        'quantity_after' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'meta' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
