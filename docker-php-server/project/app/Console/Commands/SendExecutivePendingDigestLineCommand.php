<?php

namespace App\Console\Commands;

use App\Models\GeneralSetting;
use App\Services\ExecutiveLineAlertService;
use Illuminate\Console\Command;

class SendExecutivePendingDigestLineCommand extends Command
{
    protected $signature = 'line:executive-digest';

    protected $description = 'Send executives a LINE digest of documents waiting for approval (#30, off by default)';

    public function handle(ExecutiveLineAlertService $alerts): int
    {
        $companies = GeneralSetting::query()->where('parent_id', '>', 0)->whereNotNull('executive_line_alert_config')->distinct()->pluck('parent_id');
        foreach ($companies as $parentId) {
            $pending = $alerts->sendDigest((int) $parentId);
            if ($pending > 0) {
                $this->info("Company {$parentId}: {$pending} pending");
            }
        }

        return self::SUCCESS;
    }
}
