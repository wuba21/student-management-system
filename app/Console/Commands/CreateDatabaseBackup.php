<?php

namespace App\Console\Commands;

use App\Services\AuditLogger;
use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class CreateDatabaseBackup extends Command
{
    protected $signature = 'backups:create';

    protected $description = 'Create an automated database backup archive';

    public function handle(DatabaseBackupService $backupService, AuditLogger $auditLogger): int
    {
        $backup = $backupService->create(null, $auditLogger);
        $this->info('Created backup: '.$backup->filename);

        return 0;
    }
}
