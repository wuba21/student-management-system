<?php

namespace App\Services;

use App\DatabaseBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DatabaseBackupDeletionService
{
    public function delete(
        DatabaseBackup $backup,
        AuditLogger $auditLogger,
        string $action = 'database_backup.deleted'
    ): void {
        if (
            $backup->filename !== basename($backup->filename)
            || strpos($backup->filename, '\\') !== false
            || $backup->path !== 'backups/'.$backup->filename
        ) {
            throw new RuntimeException('The backup path is invalid.');
        }

        $disk = Storage::disk('local');
        $fileExists = $disk->exists($backup->path);
        $quarantinePath = null;

        if ($fileExists) {
            $quarantinePath = 'backups/.deleting-'.$backup->getKey().'-'.bin2hex(random_bytes(6));
            if (!$disk->move($backup->path, $quarantinePath)) {
                throw new RuntimeException('The backup file could not be moved for deletion.');
            }
        }

        try {
            DB::transaction(function () use ($backup, $auditLogger, $action, $fileExists) {
                $auditLogger->record($action, $backup, [
                    'filename' => $backup->filename,
                    'size' => $backup->size,
                    'driver' => $backup->driver,
                    'file_missing' => !$fileExists,
                ]);

                if (!$backup->delete()) {
                    throw new RuntimeException('The backup history record could not be deleted.');
                }
            });
        } catch (Throwable $exception) {
            if (
                $quarantinePath
                && $disk->exists($quarantinePath)
                && !$disk->move($quarantinePath, $backup->path)
            ) {
                Log::critical('A failed backup deletion could not restore its file.', [
                    'backup_id' => $backup->getKey(),
                ]);
            }

            throw $exception;
        }

        if (
            $quarantinePath
            && $disk->exists($quarantinePath)
            && !$disk->delete($quarantinePath)
        ) {
            Log::error('A deleted backup file remains in private storage.', [
                'backup_id' => $backup->getKey(),
            ]);
            throw new RuntimeException('The backup history was deleted, but its file could not be removed.');
        }
    }
}
