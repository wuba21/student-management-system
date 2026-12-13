<?php

namespace App\Services;

use App\SystemAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditLogger
{
    public function record(string $action, ?Model $subject = null, array $metadata = []): void
    {
        if (!Schema::hasTable('system_audit_logs')) {
            return;
        }

        $request = request();
        if (!$request->route()) {
            $request = null;
        }

        SystemAuditLog::create([
            'actor_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject ? (string) $subject->getKey() : null,
            'ip_address' => $request ? $request->ip() : null,
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 1000) : null,
            'metadata' => $metadata ?: null,
        ]);
    }
}
