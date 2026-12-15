<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\OwnerSharedTenantLinkService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class UnlinkOwnerSharedTenantCommand extends Command
{
    protected $signature = 'owner:unlink-shared-tenant
                            {--mirror= : Email of the linked owner to restore to its own tenant id}';

    protected $description = 'Remove tenant_root_user_id so the owner again uses only their own id as parentId().';

    public function handle(OwnerSharedTenantLinkService $linkService): int
    {
        $mirrorEmail = (string) $this->option('mirror');
        if ($mirrorEmail === '') {
            $this->error('Required: --mirror (email).');

            return self::FAILURE;
        }

        $mirror = User::query()->where('email', $mirrorEmail)->first();
        if ($mirror === null) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        try {
            $linkService->unlinkMirrorOwner($mirror);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->info('Unlinked: ' . $mirrorEmail);

        return self::SUCCESS;
    }
}
