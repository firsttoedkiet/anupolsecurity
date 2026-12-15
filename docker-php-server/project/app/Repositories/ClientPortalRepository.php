<?php

namespace App\Repositories;

use App\Models\Client;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use Illuminate\Support\Collection;

class ClientPortalRepository
{
    public function findClientRowForUser(int $clientUserId, int $parentId): ?Client
    {
        return Client::query()
            ->where('user_id', $clientUserId)
            ->where('parent_id', $parentId)
            ->first();
    }

    /**
     * สัญญาว่าจ้างรักษาความปลอดภัยที่เผยแพร่แล้วทั้งหมด ตามไซต์ (ClientLocation) ของลูกค้า (เรียงวันที่สัญญา/เลขที่ล่าสุดก่อน)
     *
     * @return Collection<int, SecurityEmploymentContract>
     */
    public function publishedSecurityEmploymentContractsForClientUser(int $clientUserId, int $parentId): Collection
    {
        $client = $this->findClientRowForUser($clientUserId, $parentId);
        if ($client === null) {
            return collect();
        }

        $locationIds = $client->location()->pluck('id');
        if ($locationIds->isEmpty()) {
            return collect();
        }

        return SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->whereIn('employer_client_location_id', $locationIds)
            ->where('status', SecurityEmploymentContract::STATUS_PUBLISHED)
            ->orderByDesc('contract_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, Scheduling>
     */
    public function schedulesForClientInDateRange(
        int $clientUserId,
        int $parentId,
        string $fromDate,
        string $toDate
    ): Collection {
        return Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('client', $clientUserId)
            ->whereDate('start_date', '<=', $toDate)
            ->whereDate('end_date', '>=', $fromDate)
            ->with([
                'guards:id,name',
                'locationes:id,site_name,location',
                'dutys:id,title',
            ])
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();
    }

    public function findSchedulingForClient(int $scheduleId, int $clientUserId, int $parentId): ?Scheduling
    {
        return Scheduling::query()
            ->where('id', $scheduleId)
            ->where('parent_id', $parentId)
            ->where('client', $clientUserId)
            ->with([
                'guards:id,name,phone_number,profile',
                'locationes:id,site_name,location,site_instruction,latitude,longitude,radius,sub_sites',
                'dutys:id,title',
            ])
            ->first();
    }
}
