<?php

namespace App\Http\Controllers\Backend;

use App\DatabaseBackup;
use App\DatabaseBackupSetting;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class DatabaseBackupController extends Controller
{
    public function index()
    {
        $backups = DatabaseBackup::with('creator')->latest()->paginate(25);
        $settings = DatabaseBackupSetting::current();

        return view('backend.system_log.backups', compact('backups', 'settings'));
    }

    public function create(AuditLogger $auditLogger)
    {
        $driver = DB::connection()->getDriverName();
        $dumpFilename = 'database-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));
        $settings = DatabaseBackupSetting::current();
        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $filename = $dumpFilename.($settings->format === 'zip' ? '.zip' : '.'.$extension);
        $relativePath = 'backups/'.$filename;
        $absolutePath = Storage::disk('local')->path($relativePath);
        $dumpAbsolutePath = $settings->format === 'zip'
            ? Storage::disk('local')->path('backups/.'.$dumpFilename.'.'.$extension)
            : $absolutePath;
        $directory = dirname($absolutePath);

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('The secure backup directory could not be created.');
        }

        $complete = false;
        try {
            if ($driver === 'sqlite') {
                $databasePath = config('database.connections.'.DB::getDefaultConnection().'.database');
                if (!$databasePath || $databasePath === ':memory:' || !is_file($databasePath)) {
                    throw new RuntimeException('A file-backed SQLite database is required to create a backup.');
                }

                $quotedPath = DB::connection()->getPdo()->quote($dumpAbsolutePath);
                DB::connection()->getPdo()->exec('VACUUM INTO '.$quotedPath);
            } elseif ($driver === 'mysql' || $driver === 'pgsql') {
                $connection = config('database.connections.'.DB::getDefaultConnection());
                $command = $driver === 'mysql'
                    ? $this->mysqlDumpCommand($connection, $dumpAbsolutePath)
                    : $this->postgresDumpCommand($connection, $dumpAbsolutePath);
                $environment = $this->processEnvironment($driver, $connection['password'] ?? '');

                $process = new Process($command, base_path(), $environment);
                $process->setTimeout(600);
                try {
                    $process->mustRun();
                } catch (ProcessFailedException $exception) {
                    Log::error('Database backup process failed.', [
                        'driver' => $driver,
                        'exit_code' => $process->getExitCode(),
                        'error_output' => mb_substr(trim($process->getErrorOutput()), 0, 2000),
                    ]);

                    throw $exception;
                }
            } else {
                throw new RuntimeException('Database backups are not supported for the configured driver.');
            }

            if (!is_file($dumpAbsolutePath) || filesize($dumpAbsolutePath) === 0) {
                throw new RuntimeException('The database backup command completed without producing a backup file.');
            }

            if ($settings->format === 'zip') {
                if (!class_exists(\ZipArchive::class)) {
                    throw new RuntimeException('ZIP backups require the PHP Zip extension.');
                }

                $archive = new \ZipArchive();
                $openResult = $archive->open($absolutePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
                if ($openResult !== true) {
                    throw new RuntimeException('The ZIP backup archive could not be created.');
                }

                $added = $archive->addFile($dumpAbsolutePath, $dumpFilename.'.'.$extension);
                $closed = $archive->close();
                if (!$added || !$closed) {
                    throw new RuntimeException('The database dump could not be added to the ZIP archive.');
                }

                if (!unlink($dumpAbsolutePath)) {
                    throw new RuntimeException('The temporary database dump could not be removed.');
                }
            }

            if (!is_file($absolutePath) || filesize($absolutePath) === 0) {
                throw new RuntimeException('The database backup command completed without producing a backup file.');
            }

            chmod($absolutePath, 0600);
            DB::transaction(function () use ($auditLogger, $absolutePath, $driver, $relativePath) {
                $backup = DatabaseBackup::create([
                    'created_by' => auth()->id(),
                    'filename' => basename($absolutePath),
                    'path' => $relativePath,
                    'size' => filesize($absolutePath),
                    'driver' => $driver,
                ]);
                $auditLogger->record('database_backup.created', $backup, [
                    'filename' => $backup->filename,
                    'size' => $backup->size,
                    'driver' => $driver,
                ]);
            });
            $complete = true;
        } finally {
            if (!$complete) {
                foreach (array_unique([$absolutePath, $dumpAbsolutePath]) as $partialPath) {
                    if (is_file($partialPath) && !unlink($partialPath)) {
                        Log::error('A partial database backup file could not be removed.', [
                            'path' => $partialPath,
                        ]);
                    }
                }
            }
        }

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

    private function mysqlDumpCommand(array $connection, string $path): array
    {
        return array_values(array_filter([
            $this->resolveMySqlDumpBinary($connection),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--host='.$connection['host'],
            '--port='.$connection['port'],
            '--user='.$connection['username'],
            '--result-file='.$path,
            $connection['database'],
        ], function ($argument) {
            return $argument !== null;
        }));
    }

    private function resolveMySqlDumpBinary(array $connection): string
    {
        $configuredBinary = $connection['dump_binary'] ?? null;
        if ($configuredBinary) {
            if (!is_file($configuredBinary)) {
                throw new RuntimeException('The configured mysqldump executable was not found.');
            }

            return $configuredBinary;
        }

        $server = DB::selectOne('SELECT @@basedir AS basedir');
        $serverBaseDirectory = $server->basedir ?? null;
        if (is_string($serverBaseDirectory) && $serverBaseDirectory !== '') {
            $executableName = DIRECTORY_SEPARATOR === '\\' ? 'mysqldump.exe' : 'mysqldump';
            $serverBinary = rtrim($serverBaseDirectory, "\\/")
                .DIRECTORY_SEPARATOR.'bin'
                .DIRECTORY_SEPARATOR.$executableName;

            if (is_file($serverBinary)) {
                return $serverBinary;
            }
        }

        $pathBinary = (new ExecutableFinder())->find('mysqldump');
        if ($pathBinary) {
            return $pathBinary;
        }

        throw new RuntimeException(
            'MySQL backups require mysqldump. Set DB_MYSQLDUMP_PATH or install it alongside MySQL or on PATH.'
        );
    }

    private function processEnvironment(string $driver, ?string $password): array
    {
        $environment = [];
        if (DIRECTORY_SEPARATOR === '\\') {
            foreach (['PATH', 'SystemRoot', 'WINDIR', 'TEMP', 'TMP', 'COMSPEC', 'PATHEXT'] as $variable) {
                $value = getenv($variable);
                if ($value === false && isset($_SERVER[$variable])) {
                    $value = $_SERVER[$variable];
                }
                if (is_string($value) && $value !== '') {
                    $environment[$variable] = $value;
                }
            }
        }

        $environment[$driver === 'mysql' ? 'MYSQL_PWD' : 'PGPASSWORD'] = $password ?? '';

        return $environment;
    }

    private function postgresDumpCommand(array $connection, string $path): array
    {
        return array_values(array_filter([
            'pg_dump',
            '--no-password',
            '--host='.$connection['host'],
            '--port='.$connection['port'],
            '--username='.$connection['username'],
            '--file='.$path,
            $connection['database'],
        ], function ($argument) {
            return $argument !== null;
        }));
    }
}
