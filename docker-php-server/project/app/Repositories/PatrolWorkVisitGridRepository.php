<?php

namespace App\Repositories;

use App\Models\PatrolWorkVisit;
use Illuminate\Support\Collection;

class PatrolWorkVisitGridRepository
{
    /**
     * รายการเยี่ยมไซต์ที่เช็คอินและเช็คเอาท์แล้วในช่วงเดือน (ตาม timezone แอป)
     *
     * @return Collection<int, PatrolWorkVisit>
     */
    public function completedVisitsInMonthForParent(int $parentId, string $startYmd, string $endYmd, int $preparedUserId): Collection
    {
        return PatrolWorkVisit::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $preparedUserId)
            ->whereNotNull('check_out_at')
            ->whereDate('check_in_at', '>=', $startYmd)
            ->whereDate('check_in_at', '<=', $endYmd)
            ->with([
                'clientLocation:id,site_name,location,client_id',
                'clientLocation.client.users:id,name',
            ])
            ->orderBy('client_location_id')
            ->orderBy('check_in_at')
            ->get(['id', 'client_location_id', 'check_in_at', 'check_out_at']);
    }
}
