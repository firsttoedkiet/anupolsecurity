<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permission:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync permissions and assign to roles (run NewPermission)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Syncing permissions...');
        NewPermission();
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info('Done. Permissions synced and cache cleared.');
        return 0;
    }
}
