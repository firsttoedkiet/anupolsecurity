<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GuardRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int>|null  $restrictUserIds
     */
    public function paginateForIndex(int $parentId, array $filters, ?array $restrictUserIds, int $perPage): LengthAwarePaginator
    {
        return $this->applyIndexSort(
            $this->queryGuardsForIndex($parentId, $filters, $restrictUserIds)
                ->with($this->indexEagerLoads($parentId)),
            $filters
        )
            ->paginate($perPage)
            ->withQueryString();

    }

    /**
     * TOR SYS-06: เรียงลำดับ server-side ตาม whitelist (filters['sort']/['dir'])
     *
     * @param  \Illuminate\Contracts\Database\Eloquent\Builder|\Illuminate\Database\Eloquent\Builder  $query
     * @param  array<string, mixed>  $filters
     * @return mixed
     */
    private function applyIndexSort($query, array $filters)
    {
        $sortable = ['name', 'email', 'phone_number', 'is_active', 'created_at', 'id'];
        $sort = (string) ($filters['sort'] ?? '');
        $dir = strtolower((string) ($filters['dir'] ?? '')) === 'asc' ? 'asc' : 'desc';

        if (in_array($sort, $sortable, true)) {
            return $query->orderBy($sort, $dir);
        }

        return $query->orderBy('id', 'desc');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int>|null  $restrictUserIds
     * @return Collection<int, User>
     */
    public function listForIndex(int $parentId, array $filters, ?array $restrictUserIds): Collection
    {
        return $this->queryGuardsForIndex($parentId, $filters, $restrictUserIds)
            ->with($this->indexEagerLoads($parentId))
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * พนักงานรักษาความปลอดภัยของ tenant พร้อมข้อมูล guards + ประเภท
     *
     * @param  array<int>|null  $restrictUserIds  ถ้าเป็น array จำกัดเฉพาะ user id เหล่านี้ (เช่น client เห็นเฉพาะที่มีตารางงาน); null = ไม่จำกัด
     * @return Collection<int, User>
     */
    public function securityGuardsForTenant(int $parentId, ?array $restrictUserIds = null): Collection
    {
        return $this->listForIndex($parentId, [], $restrictUserIds);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int>|null  $restrictUserIds
     * @return Builder<User>
     */
    private function queryGuardsForIndex(int $parentId, array $filters, ?array $restrictUserIds): Builder
    {
        $query = User::query()
            ->where('parent_id', $parentId)
            ->whereHas('guards');

        if ($restrictUserIds !== null) {
            $query->whereIn('id', $restrictUserIds);
        }

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone_number', 'like', $like)
                    ->orWhereHas('guards', static function ($g) use ($like): void {
                        $g->where('guard_id', 'like', $like);
                    });
            });
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $query->where('is_active', (int) $filters['is_active']);
        }

        if (! empty($filters['guard_type'])) {
            $typeId = (int) $filters['guard_type'];
            $query->whereHas('guards', static function ($g) use ($typeId): void {
                $g->where('guard_type', $typeId);
            });
        }

        if (! empty($filters['client_id'])) {
            $clientId = (int) $filters['client_id'];
            $query->whereHas('schedulings', static function ($s) use ($parentId, $clientId): void {
                $s->where('parent_id', $parentId)
                    ->where('client', $clientId)
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('end_date', '>=', now());
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function indexEagerLoads(int $parentId): array
    {
        return [
            'guards.types',
            'latestSchedulingAsGuard' => static function ($q) use ($parentId): void {
                $q->where('schedulings.parent_id', $parentId);
            },
            'latestSchedulingAsGuard.clients:id,name',
        ];
    }
}
