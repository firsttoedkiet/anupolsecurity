<?php

namespace App\Console\Commands;

use App\Services\RoleDelegationService;
use Illuminate\Console\Command;

class SyncRoleDelegationsCommand extends Command
{
    protected $signature = 'delegations:sync-status';

    protected $description = 'Mark due role delegations active or expired and notify people (#22). Access itself follows the clock, not this command';

    public function handle(RoleDelegationService $delegations): int
    {
        $result = $delegations->syncLifecycleStatuses();
        $this->info("Activated {$result['activated']}, expired {$result['expired']}");

        return self::SUCCESS;
    }
}
