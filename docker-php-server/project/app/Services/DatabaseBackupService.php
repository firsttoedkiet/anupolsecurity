<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    /**
     * @return array{ok: bool, path?: string, filename?: string, size_bytes?: int, deleted?: int, message?: string}
     */
    public function run(?int $retentionDays = null): array
    {
        $retentionDays = $retentionDays ?? (int) config('database.backup.retention_days', 30);
        $backupDir = $this->backupDirectory();

        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0775, true);
        }

        if (! is_writable($backupDir)) {
            return [
                'ok' => false,
                'message' => 'Backup directory is not writable: '.$backupDir,
            ];
        }

        $host = (string) config('database.connections.mysql.host');
        $port = (string) config('database.connections.mysql.port', '3306');
        $database = (string) config('database.connections.mysql.database');
        $username = (string) config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');

        if ($database === '' || $username === '') {
            return ['ok' => false, 'message' => 'Database credentials are not configured.'];
        }

        if (! $this->mysqldumpAvailable()) {
            return ['ok' => false, 'message' => 'mysqldump is not installed in this container.'];
        }

        $timestamp = Carbon::now('Asia/Bangkok')->format('Y-m-d_H-i-s');
        $filename = sprintf('%s_%s.sql.gz', $this->sanitizeFilename($database), $timestamp);
        $path = $backupDir.DIRECTORY_SEPARATOR.$filename;

        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s --single-transaction --routines --triggers --add-drop-table --default-character-set=utf8mb4 %s | gzip -c > %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            escapeshellarg($path)
        );

        $process = Process::fromShellCommandline($command, null, [
            'MYSQL_PWD' => $password,
        ]);
        $process->setTimeout((int) config('database.backup.timeout_seconds', 3600));
        $process->run();

        if (! $process->isSuccessful()) {
            File::delete($path);

            return [
                'ok' => false,
                'message' => trim($process->getErrorOutput()) ?: 'mysqldump failed.',
            ];
        }

        if (! File::exists($path) || File::size($path) === 0) {
            File::delete($path);

            return ['ok' => false, 'message' => 'Backup file is empty.'];
        }

        $deleted = $this->pruneOldBackups($backupDir, $retentionDays);

        Log::info('Database backup completed', [
            'path' => $path,
            'size_bytes' => File::size($path),
            'deleted_old' => $deleted,
        ]);

        return [
            'ok' => true,
            'path' => $path,
            'filename' => $filename,
            'size_bytes' => File::size($path),
            'deleted' => $deleted,
        ];
    }

    public function backupDirectory(): string
    {
        return (string) config('database.backup.directory', storage_path('backups/database'));
    }

    private function mysqldumpAvailable(): bool
    {
        $process = new Process(['sh', '-c', 'command -v mysqldump']);
        $process->run();

        return $process->isSuccessful();
    }

    private function sanitizeFilename(string $name): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $name);

        return $safe !== '' ? $safe : 'database';
    }

    private function pruneOldBackups(string $backupDir, int $retentionDays): int
    {
        if ($retentionDays <= 0) {
            return 0;
        }

        $cutoff = Carbon::now('Asia/Bangkok')->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach (File::glob($backupDir.DIRECTORY_SEPARATOR.'*.sql.gz') ?: [] as $file) {
            if (! is_file($file)) {
                continue;
            }
            if (filemtime($file) < $cutoff) {
                File::delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
