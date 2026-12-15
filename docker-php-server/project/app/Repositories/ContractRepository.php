<?php

namespace App\Repositories;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ContractRepository
{
    /**
     * ประเภทผู้ใช้ระดับระบบที่ไม่ควรผูกสัญญา (ฝั่งเจ้าหน้าที่/พนักงาน)
     *
     * @return array<int, string>
     */
    public function staffContractExcludedUserTypes(): array
    {
        return ['tenant', 'maintainer', 'super admin'];
    }

    /**
     * @param  array<int, string>  $userTypes
     * @return Collection<int, Contract>
     */
    public function listByUserTypesForParent(int $parentId, array $userTypes): Collection
    {
        return Contract::query()
            ->where('parent_id', $parentId)
            ->whereHas('usedData', static function ($q) use ($userTypes): void {
                $q->whereIn('type', $userTypes);
            })
            ->with('usedData')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<int, string>  $userTypes
     * @return Collection<int, User>
     */
    public function usersByTypesForParent(int $parentId, array $userTypes): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereIn('type', $userTypes)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Contract>
     */
    public function listClientContractsForParent(int $parentId): Collection
    {
        return $this->listByUserTypesForParent($parentId, ['client']);
    }

    public function paginateClientContractsForParent(int $parentId): LengthAwarePaginator
    {
        return $this->paginateByUserTypesForParent($parentId, ['client']);
    }

    /**
     * สัญญาที่ผูกกับผู้ใช้ที่ไม่ใช่ลูกค้า (เช่น รปภ. HR)
     *
     * @return Collection<int, Contract>
     */
    public function listStaffContractsForParent(int $parentId): Collection
    {
        $excluded = $this->staffContractExcludedUserTypes();

        return Contract::query()
            ->where('parent_id', $parentId)
            ->whereHas('usedData', static function ($q) use ($excluded): void {
                $q->where('type', '!=', 'client')
                    ->whereNotIn('type', $excluded);
            })
            ->with('usedData')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<int, string>  $userTypes
     */
    public function paginateByUserTypesForParent(int $parentId, array $userTypes): LengthAwarePaginator
    {
        return Contract::query()
            ->where('parent_id', $parentId)
            ->whereHas('usedData', static function ($q) use ($userTypes): void {
                $q->whereIn('type', $userTypes);
            })
            ->with('usedData')
            ->orderByDesc('id')
            ->paginate(datatableListPerPage())
            ->withQueryString();
    }

    public function paginateStaffContractsForParent(int $parentId): LengthAwarePaginator
    {
        $excluded = $this->staffContractExcludedUserTypes();

        return Contract::query()
            ->where('parent_id', $parentId)
            ->whereHas('usedData', static function ($q) use ($excluded): void {
                $q->where('type', '!=', 'client')
                    ->whereNotIn('type', $excluded);
            })
            ->with('usedData')
            ->orderByDesc('id')
            ->paginate(datatableListPerPage())
            ->withQueryString();
    }

    /**
     * @return Collection<int, User>
     */
    public function usersForClientContractSelect(int $parentId): Collection
    {
        return $this->usersByTypesForParent($parentId, ['client']);
    }

    /**
     * @return Collection<int, User>
     */
    public function usersForStaffContractSelect(int $parentId): Collection
    {
        $excluded = $this->staffContractExcludedUserTypes();

        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', '!=', 'client')
            ->whereNotIn('type', $excluded)
            ->orderBy('name')
            ->get();
    }

    public function findContractForParentOrFail(int $id, int $parentId): Contract
    {
        return Contract::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->firstOrFail();
    }

    public function findUserForParent(int $userId, int $parentId): ?User
    {
        return User::query()
            ->where('id', $userId)
            ->where('parent_id', $parentId)
            ->first();
    }

    public function findContractWithUsedDataForParentOrFail(int $id, int $parentId): Contract
    {
        return Contract::query()
            ->with('usedData')
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->firstOrFail();
    }
}
