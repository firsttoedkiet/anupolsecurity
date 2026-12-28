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
        $retentionDays = $retentionDays ?? $this->retentionDays();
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

        if (! $this->commandAvailable('mysqldump')) {
            return ['ok' => false, 'message' => 'mysqldump is not installed in this container.'];
        }

        $timestamp = Carbon::now('Asia/Bangkok')->format('Y-m-d_H-i-s');
        $filename = sprintf('%s_%s.sql.gz', $this->sanitizeFilename($database), $timestamp);

        // TOR SYS-08: ตั้ง BACKUP_ENCRYPTION_KEY แล้ว -> เข้ารหัส aes-256-cbc ต่อท้าย pipeline (ไฟล์ .enc)
        $encrypt = $this->encryptionKey() !== null && $this->commandAvailable('openssl');
        if ($encrypt) {
            $filename .= '.enc';
        }

        $path = $backupDir.DIRECTORY_SEPARATOR.$filename;

        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s --single-transaction --routines --triggers --add-drop-table --default-character-set=utf8mb4 %s | gzip -c%s > %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            $encrypt ? ' | openssl enc -aes-256-cbc -pbkdf2 -iter 100000 -salt -pass env:BACKUP_ENCRYPTION_KEY' : '',
            escapeshellarg($path)
        );

        $process = Process::fromShellCommandline($command, null, [
            'MYSQL_PWD' => $password,
            'BACKUP_ENCRYPTION_KEY' => (string) $this->encryptionKey(),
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
        $uploads = $this->backupUploads($retentionDays);
        $this->copyOffsite($backupDir);

        Log::info('Database backup completed', [
            'path' => $path,
            'size_bytes' => File::size($path),
            'encrypted' => $encrypt,
            'deleted_old' => $deleted,
            'uploads' => $uploads['ok'] ?? false,
        ]);

        return [
            'ok' => true,
            'path' => $path,
            'filename' => $filename,
            'size_bytes' => File::size($path),
            'encrypted' => $encrypt,
            'deleted' => $deleted,
            'uploads' => $uploads,
        ];
    }

    /**
     * สำเนาไฟล์อัปโหลด (storage/app/public) — เปิดด้วย BACKUP_UPLOADS=true
     * @return array{ok: bool, skipped?: bool, path?: string, message?: string}
     */
    public function backupUploads(?int $retentionDays = null): array
    {
        if (! config('database.backup.uploads_enabled')) {
            return ['ok' => false, 'skipped' => true, 'message' => 'BACKUP_UPLOADS ไม่ได้เปิด'];
        }

        $root = (string) config('filesystems.disks.public.root');
        if (! File::isDirectory($root)) {
            return ['ok' => false, 'message' => 'ไม่พบโฟลเดอร์ uploads: '.$root];
        }

        if (! $this->commandAvailable('tar')) {
            return ['ok' => false, 'message' => 'tar is not installed in this container.'];
        }

        $retentionDays = $retentionDays ?? $this->retentionDays();
        $dir = (string) config('database.backup.uploads_directory', storage_path('backups/uploads'));
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0775, true);
        }

        $timestamp = Carbon::now('Asia/Bangkok')->format('Y-m-d_H-i-s');
        $filename = 'uploads_'.$timestamp.'.tar.gz';
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $process = new Process(['tar', '-czf', $path, '-C', $root, '.']);
        $process->setTimeout((int) config('database.backup.timeout_seconds', 3600));
        $process->run();

        $encrypt = $this->encryptionKey() !== null && $this->commandAvailable('openssl');
        if ($encrypt) {
            $encPath = $path.'.enc';
            $enc = Process::fromShellCommandline(
                'openssl enc -aes-256-cbc -pbkdf2 -iter 100000 -salt -in '.escapeshellarg($path).' -out '.escapeshellarg($encPath).' -pass env:BACKUP_ENCRYPTION_KEY',
                null,
                ['BACKUP_ENCRYPTION_KEY' => (string) $this->encryptionKey()]
            );
            $enc->setTimeout((int) config('database.backup.timeout_seconds', 3600));
            $enc->run();
            if ($enc->isSuccessful()) {
                File::delete($path);
                $path = $encPath;
                $filename .= '.enc';
            } else {
                File::delete($encPath);
                Log::warning('Uploads backup encryption failed, kept plaintext', ['error' => trim($enc->getErrorOutput())]);
            }
        }

        if (! File::exists($path) || File::size($path) === 0) {
            File::delete($path);

            return ['ok' => false, 'message' => 'Uploads backup file is empty.'];
        }

        $this->pruneOld($dir, $retentionDays, ['uploads_*.tar.gz', 'uploads_*.tar.gz.enc']);
        $this->copyOffsite($dir);

        return ['ok' => true, 'path' => $path, 'size_bytes' => File::size($path), 'filename' => $filename];
    }

    public function backupDirectory(): string
    {
        return (string) config('database.backup.directory', storage_path('backups/database'));
    }

    private function retentionDays(): int
    {
        return (int) config('database.backup.retention_days', 30);
    }

    private function encryptionKey(): ?string
    {
        $key = (string) config('database.backup.encryption_key', '');

        return $key !== '' ? $key : null;
    }

    /**
     * rclone copy ถ้าตั้ง BACKUP_RCLONE_REMOTE — ล้มเหลวได้ ไม่กระทบ backup หลัก
     */
    private function copyOffsite(string $dir): void
    {
        $remote = (string) config('database.backup.rclone_remote', '');
        if ($remote === '' || ! $this->commandAvailable('rclone')) {
            return;
        }

        $process = new Process(['rclone', 'copy', $dir, $remote, '--max-age', '48h']);
        $process->setTimeout((int) config('database.backup.timeout_seconds', 3600));
        $process->run();

        if (! $process->isSuccessful()) {
            Log::warning('Offsite backup copy failed', ['dir' => $dir, 'error' => trim($process->getErrorOutput())]);
        }
    }

    private function commandAvailable(string $binary): bool
    {
        $process = new Process(['sh', '-c', 'command -v '.escapeshellarg($binary)]);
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
        return $this->pruneOld($backupDir, $retentionDays, ['*.sql.gz', '*.sql.gz.enc']);
    }

    private function pruneOld(string $dir, int $retentionDays, array $patterns): int
    {
        if ($retentionDays <= 0) {
            return 0;
        }

        $cutoff = Carbon::now('Asia/Bangkok')->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach ($patterns as $pattern) {
            foreach (File::glob($dir.DIRECTORY_SEPARATOR.$pattern) ?: [] as $file) {
                if (! is_file($file)) {
                    continue;
                }
                if (filemtime($file) < $cutoff) {
                    File::delete($file);
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
