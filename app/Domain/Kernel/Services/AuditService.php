<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Models\AuditLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request;

class AuditService implements AuditServiceInterface
{
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $meta = [],
        ?int $actorId = null,
    ): AuditLog {
        /** @var AuditLog $entry */
        $entry = AuditLog::query()->create([
            'actor_id'    => $actorId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'ip_address'  => Request::ip(),
            'user_agent'  => Request::userAgent(),
            'meta'        => $meta ?: null,
        ]);

        return $entry;
    }

    public function trail(string $entityType, int $entityId): Collection
    {
        return AuditLog::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->latest()
            ->get();
    }
}
