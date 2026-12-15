<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ClientRepository
{
    /**
     * ลูกค้า (User type client) พร้อมข้อมูลสัญญา โซน และไซต์ — สำหรับส่งออก Excel (ใช้ชุดกรองเดียวกับหน้า index)
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, User>
     */
    public function getWithExportRelations(int $parentId, array $filters = []): Collection
    {
        return $this->queryClientsForIndex($parentId, $filters)
            ->with([
                'clients.parameterZone',
                'clients.location' => static function ($q): void {
                    $q->orderBy('id');
                },
            ])
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * รายการลูกค้า (User type client) พร้อมกรองและแบ่งหน้า — หน้า client index
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateForIndex(int $parentId, array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->queryClientsForIndex($parentId, $filters)
            ->with('clients.parameterZone')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * ลูกค้าในโซนที่กำหนด — หน้า parameter-zone.show (พร้อมไซต์)
     */
    public function paginateForParameterZoneShow(int $parentId, int $parameterZoneId, int $perPage): LengthAwarePaginator
    {
        $filters = ['parameter_zone_id' => $parameterZoneId];

        return $this->queryClientsForIndex($parentId, $filters)
            ->with([
                'clients.parameterZone',
                'clients.location' => static function ($q): void {
                    $q->orderBy('id');
                },
                'schedulingsAsClient' => static function ($q) use ($parentId): void {
                    $q->where('parent_id', $parentId)
                        ->with(['guards', 'locationes'])
                        ->orderByDesc('start_date')
                        ->orderByDesc('id');
                },
            ])
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryClientsForIndex(int $parentId, array $filters): Builder
    {
        $query = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client');

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone_number', 'like', $like);
            });
        }

        if (!empty($filters['contract_status'])) {
            $status = (string) $filters['contract_status'];
            $query->whereHas('clients', static function ($q) use ($status): void {
                $q->where('contract_status', $status);
            });
        }

        if (!empty($filters['parameter_zone_id'])) {
            $zoneId = (int) $filters['parameter_zone_id'];
            $query->whereHas('clients', static function ($q) use ($zoneId): void {
                $q->where('parameter_zone_id', $zoneId);
            });
        }

        return $query;
    }
}
