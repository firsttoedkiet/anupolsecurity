<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\OwnerSharedTenantLinkService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class LinkOwnerSharedTenantCommand extends Command
{
    protected $signature = 'owner:link-shared-tenant
                            {--primary= : Email of the main owner (canonical tenant)}
                            {--mirror= : Email of the second owner account that will see the same data}';

    protected $description = 'Link a second owner login to the same tenant data as the primary owner (sets tenant_root_user_id).';

    public function handle(OwnerSharedTenantLinkService $linkService): int
    {
        $primaryEmail = (string) $this->option('primary');
        $mirrorEmail = (string) $this->option('mirror');

        if ($primaryEmail === '' || $mirrorEmail === '') {
            $this->error('Required: --primary and --mirror (email addresses).');

            return self::FAILURE;
        }

        $primary = User::query()->where('email', $primaryEmail)->first();
        $mirror = User::query()->where('email', $mirrorEmail)->first();

        if ($primary === null || $mirror === null) {
            $this->error('User not found (check --primary / --mirror emails).');

            return self::FAILURE;
        }

        try {
            $linkService->linkMirrorToPrimaryOwner($mirror, $primary);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->info('Linked: ' . $mirrorEmail . ' → tenant root user id ' . $primary->id);

        return self::SUCCESS;
    }
}
