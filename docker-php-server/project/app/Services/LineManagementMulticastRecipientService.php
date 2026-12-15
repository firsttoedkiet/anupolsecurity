<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * รายชื่อผู้รับประกาศฝั่งบริษัท (เหตุ / ใบลา / วันหยุด / มาสาย ฯลฯ): ผูก line_user_id แล้ว
 * แล้วแยกช่อง — OA หลัก (LINE_CHANNEL_ACCESS_TOKEN) กับ OA พนักงาน (LINE_CHANNEL_ACCESS_TOKEN_SECURITY_GUARD)
 */
final class LineManagementMulticastRecipientService
{
    /** OA หลัก — mapping ใน config main_oa_line_notice_permission_map */
    public const MAIN_OA_CONTEXT_INCIDENT = 'incident';

    public const MAIN_OA_CONTEXT_LEAVE_REQUEST = 'leave_request';

    public const MAIN_OA_CONTEXT_DAY_OFF = 'day_off';

    public const MAIN_OA_CONTEXT_SHIFT_ATTENDANCE_LINE = 'shift_attendance_line';

    private const PERMISSION_GUARD = 'web';

    public static function normalizeRoleType(?string $type): string
    {
        if ($type === null || trim($type) === '') {
            return '';
        }

        return mb_strtolower(str_replace('_', ' ', trim($type)));
    }

    /**
     * @return Collection<int, User>
     */
    public function usersEligibleForNotice(int $parentId): Collection
    {
        $childTypes = config('line.management_notice_user_types', ['owner', 'manager']);
        if (! is_array($childTypes)) {
            $childTypes = ['owner', 'manager'];
        }
        $childTypes = array_values(array_unique(array_filter(
            array_map(static fn ($t) => is_string($t) ? trim($t) : '', $childTypes),
            static fn (string $t): bool => $t !== ''
        )));

        $rootTypes = config('line.tenant_root_line_notice_types', ['owner']);
        if (! is_array($rootTypes)) {
            $rootTypes = ['owner'];
        }
        $rootTypes = array_values(array_unique(array_filter(
            array_map(static fn ($t) => is_string($t) ? trim($t) : '', $rootTypes),
            static fn (string $t): bool => $t !== ''
        )));

        return User::query()
            ->where(function ($query) use ($parentId, $rootTypes, $childTypes): void {
                $query->where(function ($q) use ($parentId, $rootTypes): void {
                    $q->whereKey($parentId)->whereIn('type', $rootTypes);
                })->orWhere(function ($q) use ($parentId, $childTypes): void {
                    $q->where('parent_id', $parentId)->whereIn('type', $childTypes);
                });
            })
            ->whereNotNull('line_user_id')
            ->where('line_user_id', '!=', '')
            ->get()
            ->unique('line_user_id')
            ->values();
    }

    /**
     * @return array{main_channel: list<string>, security_guard_channel: list<string>}
     */
    public function partitionedLineUserIdsForNotice(int $parentId): array
    {
        $users = $this->usersEligibleForNotice($parentId);

        /** @var array<int, mixed> */
        $sgTypesRaw = config('line.management_notice_via_security_guard_bot_types', []);
        $sgSet = [];

        foreach ((is_array($sgTypesRaw) ? $sgTypesRaw : []) as $t) {
            if (! is_string($t)) {
                continue;
            }
            $n = self::normalizeRoleType($t);
            if ($n !== '') {
                $sgSet[$n] = true;
            }
        }

        $mainIds = [];
        $sgIds = [];

        foreach ($users as $u) {
            $lineId = trim((string) ($u->line_user_id ?? ''));
            if ($lineId === '') {
                continue;
            }

            $normalized = self::normalizeRoleType($u->type);
            if ($normalized !== '' && isset($sgSet[$normalized])) {
                $sgIds[] = $lineId;

                continue;
            }

            $mainIds[] = $lineId;
        }

        return [
            'main_channel' => array_values(array_unique($mainIds)),
            'security_guard_channel' => array_values(array_unique($sgIds)),
        ];
    }

    /**
     * OA หลักเท่านั้น — line_user_id: type จาก main_oa_line_notice_user_types + (เมื่อมี context) อย่างน้อยหนึ่ง permission ตามแผนที่
     *
     * @return list<string>
     */
    public function mainOaMulticastLineUserIds(int $parentId, ?string $context = null): array
    {
        /** @var array<int, mixed> */
        $mainRaw = config('line.main_oa_line_notice_user_types', ['owner', 'manager']);
        if (! is_array($mainRaw)) {
            $mainRaw = ['owner', 'manager'];
        }

        $roleWhitelist = [];
        foreach ($mainRaw as $t) {
            if (! is_string($t)) {
                continue;
            }
            $n = self::normalizeRoleType($t);
            if ($n !== '') {
                $roleWhitelist[$n] = true;
            }
        }

        if ($roleWhitelist === []) {
            return [];
        }

        $permissionNames = $this->permissionNamesForContext($context);

        $users = User::query()
            ->where(static function (\Illuminate\Database\Eloquent\Builder $q) use ($parentId): void {
                $q->whereKey($parentId)->orWhere('parent_id', $parentId);
            })
            ->whereNotNull('line_user_id')
            ->where('line_user_id', '!=', '')
            ->get()
            ->unique('line_user_id')
            ->values();

        $ids = [];
        foreach ($users as $u) {
            $normalized = self::normalizeRoleType($u->type);
            if ($normalized === '' || ! isset($roleWhitelist[$normalized])) {
                continue;
            }
            if ($permissionNames !== [] && ! $this->userHasAnyWebPermission($u, $permissionNames)) {
                continue;
            }
            $lineId = trim((string) ($u->line_user_id ?? ''));
            if ($lineId === '') {
                continue;
            }
            $ids[] = $lineId;
        }

        return array_values(array_unique($ids));
    }

    /**
     * ผู้ใช้ (PK)ใต้ tenant + type จาก main_oa + permission ตาม context (เหมือน multicast)
     *
     * @return list<int>
     */
    public function mainOaEligibleUserIds(int $parentId, ?string $context = null): array
    {
        /** @var array<int, mixed> */
        $mainRaw = config('line.main_oa_line_notice_user_types', ['owner', 'manager']);
        if (! is_array($mainRaw)) {
            $mainRaw = ['owner', 'manager'];
        }

        $roleWhitelist = [];
        foreach ($mainRaw as $t) {
            if (! is_string($t)) {
                continue;
            }
            $n = self::normalizeRoleType($t);
            if ($n !== '') {
                $roleWhitelist[$n] = true;
            }
        }

        if ($roleWhitelist === []) {
            return [];
        }

        $permissionNames = $this->permissionNamesForContext($context);

        $ids = [];
        $users = User::query()
            ->where(static function (\Illuminate\Database\Eloquent\Builder $q) use ($parentId): void {
                $q->whereKey($parentId)->orWhere('parent_id', $parentId);
            })
            ->get(['id', 'type']);

        foreach ($users as $u) {
            $normalized = self::normalizeRoleType($u->type);
            if ($normalized === '' || ! isset($roleWhitelist[$normalized])) {
                continue;
            }
            if ($permissionNames !== [] && ! $this->userHasAnyWebPermission($u, $permissionNames)) {
                continue;
            }
            $ids[] = (int) $u->id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<string>
     */
    private function permissionNamesForContext(?string $context): array
    {
        $contextKey = trim((string) ($context ?? ''));
        if ($contextKey === '') {
            return [];
        }

        /** @var mixed */
        $map = config('line.main_oa_line_notice_permission_map', []);
        if (! is_array($map) || ! isset($map[$contextKey]) || ! is_array($map[$contextKey])) {
            return [];
        }

        $names = [];
        foreach ($map[$contextKey] as $a) {
            if (! is_string($a)) {
                continue;
            }
            $t = trim($a);
            if ($t !== '') {
                $names[] = $t;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function userHasAnyWebPermission(User $user, array $permissionNames): bool
    {
        foreach ($permissionNames as $name) {
            try {
                if ($user->hasPermissionTo($name, self::PERMISSION_GUARD)) {
                    return true;
                }
            } catch (PermissionDoesNotExist) {
                continue;
            }
        }

        return false;
    }
}