<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'bundle_id',
        'line_type',
        'description',
        'unit',
        'calculated_quantity',
        'quantity',
        'unit_price',
        'original_unit_price',
        'discount_amount',
        'tax_amount',
        'line_total',
        'notes',
        'meta',
    ];

    protected $casts = [
        'calculated_quantity' => 'decimal:3',
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'original_unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
        'meta' => 'array',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Bundle::class);
    }

    public function priceOverrides(): HasMany
    {
        return $this->hasMany(PriceOverride::class);
    }
}
