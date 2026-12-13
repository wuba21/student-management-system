<?php

namespace App\Console\Commands;

use App\DatabaseBackup;
use App\DatabaseBackupSetting;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupDeletionService;
use Illuminate\Console\Command;

class PruneDatabaseBackups extends Command
{
    protected $signature = 'backups:prune';

    protected $description = 'Delete database backups older than the configured retention period';

    public function handle(DatabaseBackupDeletionService $deletionService, AuditLogger $auditLogger)
    {
        $retentionDays = DatabaseBackupSetting::current()->retention_days;
        if ($retentionDays === null) {
            $this->info('Automatic backup retention is disabled.');

            return self::SUCCESS;
        }

        $expiredBackups = DatabaseBackup::where('created_at', '<', now()->subDays($retentionDays))
            ->orderBy('id')
            ->get();

        foreach ($expiredBackups as $backup) {
            $deletionService->delete($backup, $auditLogger, 'database_backup.expired');
        }

        $this->info($expiredBackups->count().' expired backup(s) removed.');

        return self::SUCCESS;
    }
}
