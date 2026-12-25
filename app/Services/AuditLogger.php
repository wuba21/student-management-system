<?php

namespace App\Services;

use App\SystemAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditLogger
{
    public function record(string $action, ?Model $subject = null, array $metadata = []): void
    {
        if (!Schema::hasTable('system_audit_logs')) {
            return;
        }

        $request = request();
        if (!$request || !$request->route()) {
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

    /**
     * Record an unexpected system exception / failure with full diagnostic context.
     */
    public function recordException(Throwable $exception, array $extra = []): void
    {
        if (!Schema::hasTable('system_audit_logs')) {
            return;
        }

        $request = request();
        if (!$request || !$request->route()) {
            $request = null;
        }
        $basePath = str_replace('\\', '/', base_path()) . '/';
        $file = str_replace('\\', '/', $exception->getFile());
        if (str_starts_with($file, $basePath)) {
            $file = substr($file, strlen($basePath));
        }

        $trace = [];
        foreach (array_slice($exception->getTrace(), 0, 8) as $frame) {
            $frameFile = isset($frame['file']) ? str_replace('\\', '/', $frame['file']) : '[internal]';
            if (str_starts_with($frameFile, $basePath)) {
                $frameFile = substr($frameFile, strlen($basePath));
            }
            $call = ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '');
            $trace[] = $frameFile . ':' . ($frame['line'] ?? 0) . ' ' . $call;
        }

        $metadata = array_merge([
            'exception' => get_class($exception),
            'message' => mb_substr($exception->getMessage(), 0, 1000),
            'file' => $file,
            'line' => $exception->getLine(),
            'code' => $exception->getCode(),
            'method' => $request ? $request->method() : 'CLI',
            'url' => $request ? $request->fullUrl() : null,
            'route' => ($request && $request->route()) ? $request->route()->getName() : null,
            'trace' => $trace,
        ], $extra);

        $this->record('system.exception', null, $metadata);
    }
}
