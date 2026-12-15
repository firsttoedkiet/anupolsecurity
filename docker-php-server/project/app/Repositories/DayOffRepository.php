<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\UserDayOffEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DayOffRepository
{
    private const ASSIGNABLE_TYPES_EXCLUDED = ['client', 'tenant', 'maintainer'];

    /**
     * ประเภทผู้ใช้ที่มีจริงในกลุ่มมอบหมายได้ (สำหรับฟิลเตอร์ dropdown)
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function distinctAssignableUserTypes(int $parentId): \Illuminate\Support\Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->values();
    }

    /**
     * @param  array{q?: string, type?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateAssignableUsers(int $parentId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';
        $type = isset($filters['type']) ? trim((string) $filters['type']) : '';

        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
            ->when($q !== '', static function (\Illuminate\Database\Eloquent\Builder $query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(static function (\Illuminate\Database\Eloquent\Builder $inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($type !== '', static function (\Illuminate\Database\Eloquent\Builder $query) use ($type): void {
                $query->where('type', $type);
            })
            ->withCount(['userDayOffEntries' => static function ($q) use ($parentId): void {
                $q->where('parent_id', $parentId);
            }])
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findAssignableUserOrFail(int $parentId, int $userId): User
    {
        /** @var User $user */
        $user = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
            ->whereKey($userId)
            ->firstOrFail();

        return $user;
    }

    /**
     * ค้นจากอีเมล (มี @) หรือเบอร์โทร (เทียบเลขล้วน / 9 หลักท้าย)
     */
    public function findAssignableUserByEmailOrPhoneNormalized(int $parentId, string $ref): ?User
    {
        $ref = trim($ref);
        if ($ref === '') {
            return null;
        }

        if (str_contains($ref, '@')) {
            /** @var User|null $user */
            $user = User::query()
                ->where('parent_id', $parentId)
                ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
                ->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower($ref)])
                ->first();

            return $user;
        }

        $users = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
            ->get();

        foreach ($users as $u) {
            if ($this->phonesMatch($ref, (string) ($u->phone_number ?? ''))) {
                return $u;
            }
        }

        return null;
    }

    private function phonesMatch(string $input, string $stored): bool
    {
        $a = preg_replace('/\D+/', '', $input);
        $b = preg_replace('/\D+/', '', $stored);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        $ta = strlen($a) >= 9 ? substr($a, -9) : $a;
        $tb = strlen($b) >= 9 ? substr($b, -9) : $b;

        return $ta === $tb;
    }

    /**
     * @param  array{entry_type?: string|null, date_from?: string|null, date_to?: string|null}  $filters
     * @return LengthAwarePaginator<int, UserDayOffEntry>
     */
    public function paginateEntriesForUser(int $parentId, int $userId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = UserDayOffEntry::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId);

        $entryType = isset($filters['entry_type']) ? (string) $filters['entry_type'] : '';
        if (in_array($entryType, [UserDayOffEntry::ENTRY_SINGLE, UserDayOffEntry::ENTRY_RANGE], true)) {
            $query->where('entry_type', $entryType);
        }

        $dateFrom = isset($filters['date_from']) && $filters['date_from'] !== '' && $filters['date_from'] !== null
            ? CarbonImmutable::parse((string) $filters['date_from'])->toDateString()
            : null;
        $dateTo = isset($filters['date_to']) && $filters['date_to'] !== '' && $filters['date_to'] !== null
            ? CarbonImmutable::parse((string) $filters['date_to'])->toDateString()
            : null;

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $query->when($dateFrom !== null && $dateTo !== null, static function (\Illuminate\Database\Eloquent\Builder $q) use ($dateFrom, $dateTo): void {
            $q->where(static function (\Illuminate\Database\Eloquent\Builder $outer) use ($dateFrom, $dateTo): void {
                $outer->where(static function (\Illuminate\Database\Eloquent\Builder $s) use ($dateFrom, $dateTo): void {
                    $s->where('entry_type', UserDayOffEntry::ENTRY_SINGLE)
                        ->whereDate('off_date', '>=', $dateFrom)
                        ->whereDate('off_date', '<=', $dateTo);
                })->orWhere(static function (\Illuminate\Database\Eloquent\Builder $r) use ($dateFrom, $dateTo): void {
                    $r->where('entry_type', UserDayOffEntry::ENTRY_RANGE)
                        ->whereDate('range_start', '<=', $dateTo)
                        ->whereDate('range_end', '>=', $dateFrom);
                });
            });
        })->when($dateFrom !== null && $dateTo === null, static function (\Illuminate\Database\Eloquent\Builder $q) use ($dateFrom): void {
            $q->where(static function (\Illuminate\Database\Eloquent\Builder $outer) use ($dateFrom): void {
                $outer->where(static function (\Illuminate\Database\Eloquent\Builder $s) use ($dateFrom): void {
                    $s->where('entry_type', UserDayOffEntry::ENTRY_SINGLE)
                        ->whereDate('off_date', '>=', $dateFrom);
                })->orWhere(static function (\Illuminate\Database\Eloquent\Builder $r) use ($dateFrom): void {
                    $r->where('entry_type', UserDayOffEntry::ENTRY_RANGE)
                        ->whereDate('range_end', '>=', $dateFrom);
                });
            });
        })->when($dateFrom === null && $dateTo !== null, static function (\Illuminate\Database\Eloquent\Builder $q) use ($dateTo): void {
            $q->where(static function (\Illuminate\Database\Eloquent\Builder $outer) use ($dateTo): void {
                $outer->where(static function (\Illuminate\Database\Eloquent\Builder $s) use ($dateTo): void {
                    $s->where('entry_type', UserDayOffEntry::ENTRY_SINGLE)
                        ->whereDate('off_date', '<=', $dateTo);
                })->orWhere(static function (\Illuminate\Database\Eloquent\Builder $r) use ($dateTo): void {
                    $r->where('entry_type', UserDayOffEntry::ENTRY_RANGE)
                        ->whereDate('range_start', '<=', $dateTo);
                });
            });
        });

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /**
     * @return array<int, UserDayOffEntry>
     */
    public function entriesForUserExcludingId(int $parentId, int $userId, ?int $excludeEntryId = null): array
    {
        $q = UserDayOffEntry::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId);

        if ($excludeEntryId !== null) {
            $q->whereKeyNot($excludeEntryId);
        }

        return $q->get()->all();
    }

    public function findEntryForParentOrFail(int $entryId, int $parentId, int $userId): UserDayOffEntry
    {
        return UserDayOffEntry::query()
            ->whereKey($entryId)
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): UserDayOffEntry
    {
        return UserDayOffEntry::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(UserDayOffEntry $entry, array $attributes): bool
    {
        return $entry->update($attributes);
    }

    public function delete(UserDayOffEntry $entry): ?bool
    {
        return $entry->delete();
    }

    /**
     * Normalize to inclusive range as [CarbonImmutable start, CarbonImmutable end].
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function entryToRange(UserDayOffEntry $entry): array
    {
        if ($entry->entry_type === UserDayOffEntry::ENTRY_SINGLE) {
            $d = CarbonImmutable::parse($entry->off_date)->startOfDay();

            return [$d, $d];
        }

        $start = CarbonImmutable::parse($entry->range_start)->startOfDay();
        $end = CarbonImmutable::parse($entry->range_end)->startOfDay();

        return [$start, $end];
    }
}
