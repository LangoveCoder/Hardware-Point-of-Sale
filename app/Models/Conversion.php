<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Conversion extends Model
{
    protected $table = 'product_conversions';

    protected $fillable = [
        'product_id',
        'from_unit',
        'to_unit',
        'factor',
        'rounding_mode',
        'is_default_sale_unit',
        'notes',
    ];

    protected $casts = [
        'factor' => 'decimal:6',
        'is_default_sale_unit' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
