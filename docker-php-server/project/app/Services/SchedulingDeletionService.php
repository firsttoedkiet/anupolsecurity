<?php

namespace App\Services;

use App\Repositories\SchedulingRepository;

class SchedulingDeletionService
{
    public function __construct(
        private SchedulingRepository $schedulingRepository
    ) {
    }

    /**
     * @param  array<int, string>  $encryptedIds
     */
    public function bulkDelete(array $encryptedIds, int $parentId): int
    {
        $ids = [];
        foreach ($encryptedIds as $enc) {
            try {
                $ids[] = (int) decrypt($enc);
            } catch (\Throwable) {
                throw new \InvalidArgumentException('Invalid scheduling id.');
            }
        }

        $ids = array_values(array_unique(array_filter($ids, fn (int $id) => $id > 0)));

        if ($ids === []) {
            return 0;
        }

        return $this->schedulingRepository->deleteManyForParent($ids, $parentId);
    }
}
