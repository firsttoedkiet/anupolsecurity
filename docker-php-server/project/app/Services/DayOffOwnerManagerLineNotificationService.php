<?php

namespace App\Services;

use App\Models\UserDayOffEntry;
use Illuminate\Support\Facades\Log;

class DayOffOwnerManagerLineNotificationService
{
    public function __construct(
        private LineMessageTemplateService $lineMessageTemplateService,
        private LineManagementMulticastRecipientService $lineManagementMulticastRecipientService,
        private LineMessagingService $lineMessagingService,
    ) {
    }

    /**
     * แจ้งเตือนวันหยุดผ่าน OA หลัก — ตามประเภทผู้ใช้ + permission `manage day off` (และที่กำหนดใน config)
     */
    public function notifyOwnersAndManagers(int $parentId, UserDayOffEntry $entry, string $assigneeName, bool $isUpdate): void
    {
        try {
            $message = $this->lineMessageTemplateService->getDayOffNotifyMessage($entry, $assigneeName, $isUpdate);
            $targets = $this->lineManagementMulticastRecipientService->mainOaMulticastLineUserIds(
                $parentId,
                LineManagementMulticastRecipientService::MAIN_OA_CONTEXT_DAY_OFF
            );
            if ($targets === []) {
                return;
            }
            $this->lineMessagingService->multicast($targets, $message, null, 'day_off');
        } catch (\Throwable $e) {
            Log::error('Line day-off notification (main OA): '.$e->getMessage(), [
                'parent_id' => $parentId,
                'entry_id' => $entry->id,
            ]);
        }
    }
}
