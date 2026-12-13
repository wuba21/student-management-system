<?php

namespace App\Http\Controllers\Backend;

use App\DatabaseBackup;
use App\DatabaseBackupSetting;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupDeletionService;
use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseBackupController extends Controller
{
    public function index()
    {
        $backups = DatabaseBackup::with('creator')->latest()->paginate(25);
        $settings = DatabaseBackupSetting::current();

        return view('backend.system_log.backups', compact('backups', 'settings'));
    }

    public function create(DatabaseBackupService $backupService, AuditLogger $auditLogger)
    {
        $backupService->create(auth()->id(), $auditLogger);

        return redirect()->route('system_log.backups')
            ->with('success', 'Database backup created successfully.');
    }

    public function destroy(
        DatabaseBackup $backup,
        DatabaseBackupDeletionService $deletionService,
        AuditLogger $auditLogger
    ) {
        $deletionService->delete($backup, $auditLogger);

        return redirect()->route('system_log.backups')
            ->with('success', 'Database backup deleted successfully.');
    }

    public function updateSettings(Request $request, AuditLogger $auditLogger)
    {
        $validated = $request->validate([
            'retention_days' => 'nullable|integer|min:1|max:3650',
            'format' => 'required|in:zip,driver_default',
        ]);

        DB::transaction(function () use ($validated, $auditLogger) {
            $settings = DatabaseBackupSetting::current();
            $settings->fill($validated);
            $settings->save();
            $auditLogger->record('database_backup.settings_updated', $settings, [
                'retention_days' => $settings->retention_days,
                'format' => $settings->format,
                'storage' => 'private_local',
                'table_scope' => 'all',
            ]);
        });

        return redirect()->route('system_log.backups')
            ->with('success', 'Backup settings updated successfully.');
    }

    public function download(DatabaseBackup $backup)
    {
        abort_unless(Storage::disk('local')->exists($backup->path), 404);

        return Storage::disk('local')->download($backup->path, $backup->filename);
    }
}
