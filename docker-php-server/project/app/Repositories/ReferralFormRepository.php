<?php

namespace App\Repositories;

use App\Models\ReferralForm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReferralFormRepository
{
    public function findForParent(int $id, int $parentId): ?ReferralForm
    {
        return ReferralForm::query()
            ->where('parent_id', $parentId)
            ->with(['employees', 'recipientClient', 'attachments', 'contacts'])
            ->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, ReferralForm>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return ReferralForm::query()
            ->where('parent_id', $parentId)
            ->with(['employees', 'recipientClient', 'attachments', 'contacts'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
