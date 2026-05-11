<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseEntry extends Model
{
    protected $fillable = ['user_id', 'entry_date', 'amount', 'category', 'description', 'notes'];

    protected $casts = [
        'entry_date' => 'date',
        'amount'     => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function categories(): array
    {
        return [
            'personal'    => 'Personal Expense',
            'investment'  => 'Business Investment',
            'operational' => 'Operational Cost',
            'other'       => 'Other',
        ];
    }
}
