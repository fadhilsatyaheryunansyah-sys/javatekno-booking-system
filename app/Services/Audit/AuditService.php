<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditService
{
    public function record(
        Request $request,
        string $action,
        string $entity,
        int|string|null $entityId,
        ?array $before = null,
        ?array $after = null
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $request->user()?->id,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => is_numeric($entityId) ? (int) $entityId : null,
            'before' => $before,
            'after' => $after,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
