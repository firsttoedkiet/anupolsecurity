<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\OwnerSharedTenantLinkService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class SyncOwnerMirrorRolesCommand extends Command
{
    protected $signature = 'owner:sync-mirror-roles
                            {--mirror= : Email of the linked owner account}';

    protected $description = 'Copy Spatie roles from the primary owner to a mirror owner (fixes missing menus after tenant link).';

    public function handle(OwnerSharedTenantLinkService $linkService): int
    {
        $email = (string) $this->option('mirror');
        if ($email === '') {
            $this->error('Required: --mirror (email).');

            return self::FAILURE;
        }

        $mirror = User::query()->where('email', $email)->first();
        if ($mirror === null) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        try {
            $linkService->syncMirrorRolesFromTenantRoot($mirror);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->info('Roles synced for: ' . $email);

        return self::SUCCESS;
    }
}
