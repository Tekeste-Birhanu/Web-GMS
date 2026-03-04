<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(Request $request, string $action, Model|int|null $auditable = null, array $metadata = []): void
    {
        try {
            $auditableType = null;
            $auditableId = null;

            if ($auditable instanceof Model) {
                $auditableType = $auditable::class;
                $auditableId = (int) $auditable->getKey();
            } elseif (is_int($auditable)) {
                $auditableId = $auditable;
            }

            AuditLog::create([
                'actor_id' => $request->user()?->id,
                'action' => $action,
                'auditable_type' => $auditableType,
                'auditable_id' => $auditableId,
                'metadata' => $metadata,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_method' => $request->method(),
                'request_path' => $request->path(),
            ]);
        } catch (\Throwable) {
            // Audit logging must never block main business flow.
        }
    }
}
