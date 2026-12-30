<?php

/** @var array<int, string>|null $fromEnv */
$fromEnv = json_decode((string) env('LINE_MANAGEMENT_NOTICE_USER_TYPES', ''), true);

/** ประเภท users.type (ลูกใต้ parent_id === parentId) ที่รับแจ้งเตือน LINE_CHANNEL_ACCESS_TOKEN */
$defaultNoticeTypes = [
    'owner',
    'manager',
    'ceo',
    'patrol',
    'hr',
    'operations',
    'resource',
    'purchasing',
    'marketing',
    'finance',
    'security guard',
    'security_guard',
    'client',
];

$managementNoticeUserTypes = is_array($fromEnv) && $fromEnv !== [] ? $fromEnv : $defaultNoticeTypes;

$rootFromEnv = json_decode((string) env('LINE_TENANT_ROOT_LINE_NOTICE_TYPES', ''), true);

/** แถวผู้ถือ tenancy (users.id เท่ากับ parentId ของผู้ใช้ในระบบ) ที่ควรได้รับแจ้ง — โดยค่าปกติเป็น owner */
$defaultTenantRootTypes = ['owner'];
$tenantRootTypes = is_array($rootFromEnv) && $rootFromEnv !== [] ? $rootFromEnv : $defaultTenantRootTypes;

/** users.type ที่ผูกกับ OA พนักงาน (SECURITY_GUARD channel) — ที่เหลือใช้โทเคนหลัก */
$sgBotFromEnv = json_decode((string) env('LINE_MANAGEMENT_NOTICE_SECURITY_GUARD_BOT_USER_TYPES', ''), true);
$defaultSecurityGuardBotTypes = ['client', 'security guard', 'security_guard'];
$managementNoticeSecurityGuardBotUserTypes = is_array($sgBotFromEnv) && $sgBotFromEnv !== [] ? $sgBotFromEnv : $defaultSecurityGuardBotTypes;

/** OA หลักเท่านั้น — บทบาทที่ได้รับ multicast แจ้งเตือนฝั่งบริษัท (เหตุ / ลา / วันหยุด / มาสาย ฯลฯ) */
$mainOaFromEnv = json_decode((string) env('LINE_MAIN_OA_LINE_NOTICE_USER_TYPES', ''), true);
$defaultMainOaNoticeTypes = [
    'ceo',
    'patrol',
    'hr',
    'operations',
    'resource',
    'purchasing',
    'marketing',
    'finance',
    'security guard',
    'security_guard',
    'client',
    'manager',
    'owner',
];

$mainOaLineNoticeUserTypes = is_array($mainOaFromEnv) && $mainOaFromEnv !== [] ? $mainOaFromEnv : $defaultMainOaNoticeTypes;

/** OA หลัก — permission ที่เกี่ยวข้องกับแต่ละประเภทแจ้งเตือน (อย่างน้อยหนึ่งอย่าง = ได้รับ) — env เป็น JSON object เช่น {"incident":["manage incident"]} */
$mainOaPermMapFromEnv = json_decode((string) env('LINE_MAIN_OA_LINE_NOTICE_PERMISSION_MAP', ''), true);
$defaultMainOaLineNoticePermissionMap = [
    'incident' => ['manage incident'],
    'leave_request' => ['manage leave'],
    'day_off' => ['manage day off'],
    'shift_attendance_line' => [
        'show attendance late absent report',
        'show attendance missing checkin',
        'manage attendance',
        'edit scheduling',
        'manage scheduling',
    ],
];

$mainOaLineNoticePermissionMap = is_array($mainOaPermMapFromEnv) && $mainOaPermMapFromEnv !== []
    ? $mainOaPermMapFromEnv
    : $defaultMainOaLineNoticePermissionMap;

return [

    /** โทเคน Messaging API ต้องอ่านผ่าน config เพราะ env() คืนค่าว่างเมื่อเปิด config:cache */
    'channel_access_token' => env('LINE_CHANNEL_ACCESS_TOKEN'),
    'channel_access_token_security_guard' => env('LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD'),

    /** ประเภท users.type (หลัง normalize) ให้ใช้ LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD */
    'management_notice_via_security_guard_bot_types' => array_values(array_filter(array_unique(array_map(
        static fn ($t): string => is_string($t) ? trim(mb_strtolower(str_replace('_', ' ', trim($t)))) : '',
        $managementNoticeSecurityGuardBotUserTypes
    )), static fn (string $t): bool => $t !== '')),

    'management_notice_user_types' => array_values(array_filter(array_unique(array_map(
        static fn ($t): string => is_string($t) ? trim(mb_strtolower($t)) : '',
        $managementNoticeUserTypes
    )), static fn (string $t): bool => $t !== '')),

    'tenant_root_line_notice_types' => array_values(array_filter(array_unique(array_map(
        static fn ($t): string => is_string($t) ? trim(mb_strtolower($t)) : '',
        $tenantRootTypes
    )), static fn (string $t): bool => $t !== '')),

    /** ประเภท users.type (หลัง normalize) สำหรับแจ้งเตือน OA หลัก (LINE_CHANNEL_ACCESS_TOKEN) เท่านั้น */
    'main_oa_line_notice_user_types' => array_values(array_filter(array_unique(array_map(
        static fn ($t): string => is_string($t) ? trim(mb_strtolower(str_replace('_', ' ', trim($t)))) : '',
        $mainOaLineNoticeUserTypes
    )), static fn (string $t): bool => $t !== '')),

    /**
     * @var array<string, list<string>> permission name (guard web) — อย่างน้อยหนึ่งอย่าง
     */
    'main_oa_line_notice_permission_map' => array_filter(
        array_map(
            /**
             * @param  mixed  $actions
             * @return array<int, string>
             */
            static function ($actions): array {
                if (! is_array($actions)) {
                    return [];
                }
                $names = [];
                foreach ($actions as $a) {
                    if (! is_string($a)) {
                        continue;
                    }
                    $t = trim($a);
                    if ($t !== '') {
                        $names[] = $t;
                    }
                }

                return array_values(array_unique($names));
            },
            array_filter($mainOaLineNoticePermissionMap, static fn (mixed $_, mixed $key): bool => is_string($key) && trim($key) !== '', ARRAY_FILTER_USE_BOTH)
        ),
        static fn (array $perms): bool => $perms !== []
    ),

    /*
    |--------------------------------------------------------------------------
    | LINE Budget (TOR SYS-15)
    |--------------------------------------------------------------------------
    | ค่าเริ่มต้นระดับระบบ — โดษเฉพาะ tenant ที่ตั้ง line_budgets.parent_id ไว้
    | monthly_limit = จำนวนข้อความ (recipients) ต่อเดือน, NULL = ไม่จำกัด
    */
    'budget' => [
        'monthly_limit' => env('LINE_MONTHLY_MESSAGE_LIMIT') !== null && env('LINE_MONTHLY_MESSAGE_LIMIT') !== ''
            ? (int) env('LINE_MONTHLY_MESSAGE_LIMIT')
            : null,
        'warn_percent' => (int) env('LINE_BUDGET_WARN_PERCENT', 80),
    ],
];
