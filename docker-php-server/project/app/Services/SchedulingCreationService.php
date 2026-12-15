<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Scheduling;
use App\Models\User;
use App\Repositories\SchedulingRepository;
use Illuminate\Support\Facades\DB;

class SchedulingCreationService
{
    public function __construct(
        private SchedulingRepository $schedulingRepository,
        private ReplacementGuardAvailabilityService $replacementGuardAvailabilityService,
        private SchedulingRangeExcludingDayOffService $schedulingRangeExcludingDayOffService
    ) {
    }

    /**
     * @param  array<int>  $guardIds
     * @return array{success: bool, message?: string, error?: string, warning?: string|null}
     */
    public function createBulk(
        array $guardIds,
        string $startDate,
        string $endDate,
        int $client,
        int $location,
        int $dutyTime,
        ?string $notes,
        int $parentId
    ): array {
        $guardIds = array_values(array_unique(array_map('intval', $guardIds)));

        $shiftBlockedNames = [];
        $fullyDayOffNames = [];
        $dayOffWarningLines = [];
        $errorMessages = [];
        $createdCount = 0;

        foreach ($guardIds as $guardId) {
            $guardName = User::query()->where('id', $guardId)->value('name') ?: (string) $guardId;
            $segments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
                $parentId,
                $guardId,
                $startDate,
                $endDate
            );
            $dayOffOverlaps = $this->schedulingRangeExcludingDayOffService->overlappingDayOffRangesInScheduleRange(
                $parentId,
                $guardId,
                $startDate,
                $endDate
            );

            if ($segments === []) {
                $fullyDayOffNames[] = $guardName;

                continue;
            }

            $guardCreatedAny = false;
            foreach ($segments as $segment) {
                if ($this->replacementGuardAvailabilityService->guardHasShiftConflictForNewSchedule(
                    $parentId,
                    $guardId,
                    $segment['start'],
                    $segment['end'],
                    $dutyTime
                )) {
                    continue;
                }

                $scheduling = $this->schedulingRepository->create([
                    'guard_id' => $guardId,
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                    'client' => $client,
                    'location' => $location,
                    'duty_time' => $dutyTime,
                    'notes' => $notes !== null && $notes !== '' ? $notes : null,
                    'parent_id' => $parentId,
                ]);

                $this->dispatchSchedulingNotifications($scheduling, $parentId, $errorMessages);
                $guardCreatedAny = true;
                $createdCount++;
            }

            if (! $guardCreatedAny) {
                $shiftBlockedNames[] = $guardName;
            } elseif ($dayOffOverlaps !== []) {
                $dayOffWarningLines[] = $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                    $guardName,
                    $dayOffOverlaps
                );
            }
        }

        if ($createdCount === 0) {
            return [
                'success' => false,
                'error' => $this->buildBulkCreateFailureMessage($fullyDayOffNames, $shiftBlockedNames),
            ];
        }

        $successMessage = __('Scheduling successfully created.');
        if ($createdCount > 1) {
            $successMessage .= ' ('.$createdCount.')';
        }
        $errorSuffix = $errorMessages !== [] ? '</br>'.implode('</br>', array_unique($errorMessages)) : '';

        $out = [
            'success' => true,
            'message' => $successMessage.$errorSuffix,
        ];

        $warningParts = [];
        if ($dayOffWarningLines !== []) {
            $warningParts[] = __('scheduling bulk day off split notice', [
                'details' => implode(' | ', $dayOffWarningLines),
            ]);
        }
        if ($shiftBlockedNames !== []) {
            $warningParts[] = __('scheduling bulk partial shift skipped', [
                'names' => implode(', ', $shiftBlockedNames),
            ]);
        }
        if ($fullyDayOffNames !== []) {
            $warningParts[] = __('scheduling bulk partial day off only skipped', [
                'names' => implode(', ', $fullyDayOffNames),
            ]);
        }
        if ($warningParts !== []) {
            $out['warning'] = implode(' ', $warningParts);
        }

        return $out;
    }

    /**
     * @param  array<int, string>  $fullyDayOffNames
     * @param  array<int, string>  $shiftBlockedNames
     */
    private function buildBulkCreateFailureMessage(array $fullyDayOffNames, array $shiftBlockedNames): string
    {
        $parts = [];
        if ($fullyDayOffNames !== []) {
            $parts[] = __('scheduling bulk all guards day off only', [
                'names' => implode(', ', $fullyDayOffNames),
            ]);
        }
        if ($shiftBlockedNames !== []) {
            $parts[] = __('scheduling bulk all guards shift blocked', [
                'names' => implode(', ', $shiftBlockedNames),
            ]);
        }

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return __('scheduling bulk all guards blocked', ['names' => '']);
    }

    /**
     * แก้ไขตารางงาน — แยกช่วงข้ามวันหยุด (สมมาตรกับ createBulk)
     *
     * @return array{success: bool, message?: string, error?: string, warning?: string|null}
     */
    public function updateWithDayOffSplit(
        int $parentId,
        Scheduling $scheduling,
        int $guardId,
        string $startDate,
        string $endDate,
        int $client,
        int $location,
        int $dutyTime,
        ?string $notes
    ): array {
        $excludeId = (int) $scheduling->id;
        $segments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
            $parentId,
            $guardId,
            $startDate,
            $endDate
        );
        $dayOffOverlaps = $this->schedulingRangeExcludingDayOffService->overlappingDayOffRangesInScheduleRange(
            $parentId,
            $guardId,
            $startDate,
            $endDate
        );

        if ($segments === []) {
            return [
                'success' => false,
                'error' => __('scheduling update day off conflict'),
            ];
        }

        usort($segments, static fn (array $a, array $b): int => strcmp($a['start'], $b['start']));

        $errorMessages = [];
        $appliedCount = 0;
        $updatedExisting = false;

        $copyBase = [
            'guard_id' => $guardId,
            'client' => $client,
            'location' => $location,
            'duty_time' => $dutyTime,
            'notes' => $notes,
            'parent_id' => $parentId,
            'is_replacement' => (bool) ($scheduling->is_replacement ?? false),
            'replaced_guard_id' => $scheduling->replaced_guard_id,
            'replacement_assigned_at' => $scheduling->replacement_assigned_at,
        ];

        DB::transaction(function () use (
            $parentId,
            $scheduling,
            $segments,
            $excludeId,
            $guardId,
            $dutyTime,
            $copyBase,
            &$errorMessages,
            &$appliedCount,
            &$updatedExisting
        ): void {
            foreach ($segments as $segment) {
                if ($this->replacementGuardAvailabilityService->guardHasShiftConflictForReplacementRange(
                    $parentId,
                    $guardId,
                    $excludeId,
                    $segment['start'],
                    $segment['end'],
                    $dutyTime,
                    null
                )) {
                    continue;
                }

                if (! $updatedExisting) {
                    $scheduling->guard_id = $copyBase['guard_id'];
                    $scheduling->start_date = $segment['start'];
                    $scheduling->end_date = $segment['end'];
                    $scheduling->client = $copyBase['client'];
                    $scheduling->location = $copyBase['location'];
                    $scheduling->duty_time = $copyBase['duty_time'];
                    $scheduling->notes = $copyBase['notes'];
                    $scheduling->save();
                    $updatedExisting = true;
                    $appliedCount++;

                    continue;
                }

                $this->createSingleWithNotifications(array_merge($copyBase, [
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                ]), $parentId, $errorMessages);
                $appliedCount++;
            }
        });

        if ($appliedCount === 0) {
            return [
                'success' => false,
                'error' => __('scheduling update shift conflict'),
            ];
        }

        $successMessage = __('Scheduling successfully updated.');
        if ($appliedCount > 1) {
            $successMessage .= ' ('.$appliedCount.')';
        }
        $errorSuffix = $errorMessages !== [] ? '</br>'.implode('</br>', array_unique($errorMessages)) : '';

        $out = [
            'success' => true,
            'message' => $successMessage.$errorSuffix,
        ];

        if ($dayOffOverlaps !== []) {
            $guardName = User::query()->where('id', $guardId)->value('name') ?: (string) $guardId;
            $out['warning'] = __('scheduling update day off split notice', [
                'details' => $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                    $guardName,
                    $dayOffOverlaps
                ),
            ]);
        }

        return $out;
    }

    /**
     * สร้างแถวเดียว + แจ้งเตือน (ใช้จากโฟลว์แทรกงาน)
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, string>  $errorMessages
     */
    public function createSingleWithNotifications(array $attributes, int $parentId, array &$errorMessages): Scheduling
    {
        $scheduling = $this->schedulingRepository->create($attributes);
        $this->dispatchSchedulingNotifications($scheduling, $parentId, $errorMessages);

        return $scheduling;
    }

    /**
     * @param  array<int, string>  $errorMessages
     */
    private function dispatchSchedulingNotifications(Scheduling $scheduling, int $parentId, array &$errorMessages): void
    {
        $this->appendNotificationErrors(
            $scheduling->id,
            'schedule_guard',
            $errorMessages,
            $parentId,
            fn () => $scheduling->clients,
            fn () => $scheduling->clients->email ?? null,
            fn () => $scheduling->clients->phone_number ?? null
        );

        $scheduling->refresh();
        $this->appendNotificationErrors(
            $scheduling->id,
            'assign_guard',
            $errorMessages,
            $parentId,
            fn () => $scheduling->guards,
            fn () => $scheduling->guards->email ?? null,
            fn () => $scheduling->guards->phone_number ?? null
        );
    }

    /**
     * @param  array<int, string>  $errorMessages
     */
    private function appendNotificationErrors(
        int $schedulingId,
        string $module,
        array &$errorMessages,
        int $parentId,
        callable $relationUser,
        callable $email,
        callable $phone
    ): void {
        $notification = Notification::where('parent_id', $parentId)->where('module', $module)->first();
        if (empty($notification)) {
            return;
        }

        $notificationResponse = MessageReplace($notification, $schedulingId);
        $setting = settings();
        $datas = [
            'subject' => $notificationResponse['subject'],
            'message' => $notificationResponse['message'],
            'module' => $module,
            'logo' => $setting['company_logo'],
        ];

        $user = $relationUser();
        if (empty($user)) {
            return;
        }

        if ($notification->enabled_email == 1) {
            $to = $email();
            if (! empty($to)) {
                $response = commonEmailSend($to, $datas);
                if (($response['status'] ?? '') === 'error' && ! empty($response['message'])) {
                    $errorMessages[] = $response['message'];
                }
            }
        }
        if ($notification->enabled_sms == 1) {
            $phoneVal = $phone();
            if (! empty($phoneVal)) {
                $twilioSid = getSettingsValByName('twilio_sid');
                if (! empty($twilioSid)) {
                    send_twilio_msg($phoneVal, $notificationResponse['sms_message']);
                }
            }
        }
    }
}
