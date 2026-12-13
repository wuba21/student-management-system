<?php

namespace App\Observers;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

class AuditModelObserver
{
    public function created(Model $model): void
    {
        $this->record('created', $model, array_keys($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $fields = array_values(array_diff(array_keys($model->getChanges()), ['updated_at']));
        if ($fields) {
            $this->record('updated', $model, $fields);
        }
    }

    public function deleted(Model $model): void
    {
        $this->record('deleted', $model);
    }

    public function restored(Model $model): void
    {
        $this->record('restored', $model);
    }

    private function record(string $event, Model $model, array $fields = []): void
    {
        if ($model instanceof \App\SystemAuditLog) {
            return;
        }

        $excluded = [
            'password',
            'remember_token',
            'token',
            'secret',
            'two_factor_secret',
            'two_factor_confirmed_at',
            'two_factor_recovery_codes',
            'two_factor_last_used_counter',
            'failed_login_attempts',
            'login_failure_window_started_at',
            'locked_until',
        ];
        $fields = array_values(array_diff($fields, $excluded));

        app(AuditLogger::class)->record(
            strtolower(class_basename($model)).'.'.$event,
            $model,
            $fields ? ['fields' => $fields] : []
        );
    }
}
