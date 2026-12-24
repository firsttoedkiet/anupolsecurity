<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'db:backup {--days= : Keep backups for this many days}';

    protected $description = 'Backup MySQL/MariaDB database to storage/backups/database';

    public function handle(DatabaseBackupService $service): int
    {
        $retentionDays = $this->option('days') !== null ? (int) $this->option('days') : null;

        $this->info('Starting database backup...');
        $result = $service->run($retentionDays);

        if (! ($result['ok'] ?? false)) {
            $this->error($result['message'] ?? 'Backup failed.');

            return self::FAILURE;
        }

        $sizeMb = round(($result['size_bytes'] ?? 0) / 1024 / 1024, 2);
        $this->info('Backup saved: '.($result['filename'] ?? '').(! empty($result['encrypted']) ? ' (encrypted)' : ''));
        $this->info('Path: '.($result['path'] ?? ''));
        $this->info('Size: '.$sizeMb.' MB');

        $uploads = $result['uploads'] ?? null;
        if (is_array($uploads)) {
            if (! empty($uploads['ok'])) {
                $uploadMb = round((int) ($uploads['size_bytes'] ?? 0) / 1024 / 1024, 2);
                $this->info('Uploads backup: '.($uploads['filename'] ?? '').' ('.$uploadMb.' MB)');
            } elseif (empty($uploads['skipped'])) {
                $this->warn('Uploads backup: '.($uploads['message'] ?? 'failed'));
            }
        }

        return self::SUCCESS;
    }
}
