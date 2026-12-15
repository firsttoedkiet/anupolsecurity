<?php

namespace App\Repositories;

use App\Models\Client;
use App\Models\ClientLocation;
use Illuminate\Support\Collection;

class ClientLocationRepository
{
    /**
     * ไซต์ของลูกค้า (จาก clients.location) ตาม user id ของลูกค้า
     *
     * @return Collection<int, ClientLocation>
     */
    public function forClientUser(int $clientUserId, int $parentId): Collection
    {
        $client = Client::query()
            ->where('user_id', $clientUserId)
            ->where('parent_id', $parentId)
            ->first();

        if ($client === null) {
            return collect();
        }

        return ClientLocation::query()
            ->where('client_id', $client->id)
            ->orderBy('id')
            ->get();
    }

    public function belongsToClientUser(int $locationId, int $clientUserId, int $parentId): bool
    {
        $client = Client::query()
            ->where('user_id', $clientUserId)
            ->where('parent_id', $parentId)
            ->first();

        if ($client === null) {
            return false;
        }

        return ClientLocation::query()
            ->where('id', $locationId)
            ->where('client_id', $client->id)
            ->exists();
    }

    /**
     * ไซต์หลักทั้งหมดของลูกค้าใน tenant (แถว client_locations ที่ผูก clients.parent_id)
     * สอดคล้องกับ clients > รายละเอียดไซต์ — ไม่รวมไซต์ย่อยใน JSON sub_sites
     *
     * @return Collection<int, ClientLocation>
     */
    public function mainSitesForParent(int $parentId): Collection
    {
        return ClientLocation::query()
            ->join('clients', 'clients.id', '=', 'client_locations.client_id')
            ->where('clients.parent_id', $parentId)
            ->leftJoin('users', 'users.id', '=', 'clients.user_id')
            ->orderBy('users.name')
            ->orderBy('client_locations.site_name')
            ->orderBy('client_locations.location')
            ->orderBy('client_locations.id')
            ->select('client_locations.*')
            ->with(['client.users:id,name'])
            ->get();
    }

    /**
     * ไซต์หลักนี้อยู่ภายใต้ tenant หรือไม่ (ผ่านตาราง clients)
     */
    public function mainSiteBelongsToParent(int $locationId, int $parentId): bool
    {
        return ClientLocation::query()
            ->join('clients', 'clients.id', '=', 'client_locations.client_id')
            ->where('clients.parent_id', $parentId)
            ->where('client_locations.id', $locationId)
            ->exists();
    }

    /**
     * ไซต์หลักตาม id ที่อยู่ภายใต้ tenant (พร้อมลูกค้า / โซน)
     */
    public function findMainSiteForParentWithRelations(int $locationId, int $parentId): ?ClientLocation
    {
        if (! $this->mainSiteBelongsToParent($locationId, $parentId)) {
            return null;
        }

        return ClientLocation::query()
            ->with([
                'client.users:id,name,email',
                'client.parameterZone:id,name',
            ])
            ->where('id', $locationId)
            ->first();
    }
}
