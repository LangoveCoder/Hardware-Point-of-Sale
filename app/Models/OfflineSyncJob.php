<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineSyncJob extends Model
{
    protected $fillable = [
        'client_id',
        'direction',
        'status',
        'client_reference',
        'payload',
        'conflict_data',
        'synced_at',
        'resolved_sale_id',
        'resolved_at',
        'resolved_by',
        'resolution_action',
        'retry_count',
    ];

    protected $casts = [
        'payload'       => 'array',
        'conflict_data' => 'array',
        'synced_at'     => 'datetime',
        'resolved_at'   => 'datetime',
    ];

    public function resolvedSale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'resolved_sale_id');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
