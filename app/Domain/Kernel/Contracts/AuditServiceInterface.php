<?php

namespace App\Domain\Kernel\Contracts;

use App\Models\AuditLog;
use Illuminate\Support\Collection;

interface AuditServiceInterface
{
    /**
     * Write a single audit log entry.
     *
     * @param array<string, mixed> $meta  Arbitrary context (old/new values, IP, etc.)
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $meta = [],
        ?int $actorId = null,
    ): AuditLog;

    /**
     * Return the full audit trail for a given entity, newest first.
     *
     * @return Collection<int, AuditLog>
     */
    public function trail(string $entityType, int $entityId): Collection;
}
