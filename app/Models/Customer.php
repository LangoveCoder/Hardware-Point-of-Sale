<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'address', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class)->orderByDesc('entry_date');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function getBalanceAttribute(): float
    {
        $debit  = (float) $this->ledgerEntries()->where('entry_type', 'debit')->sum('amount');
        $credit = (float) $this->ledgerEntries()->where('entry_type', 'credit')->sum('amount');
        return round($debit - $credit, 2);
    }
}
