<?php

namespace App\Services;

use App\Models\SpotCheck;
use App\Repositories\SpotCheckRepository;
use Carbon\Carbon;

class SpotCheckManageService
{
    public function __construct(
        protected SpotCheckRepository $repository
    ) {
    }

    /**
     * @param  array{checked_at: string, status: string, notes?: string|null}  $data
     */
    public function updateSpotCheck(int $id, int $parentId, array $data): SpotCheck
    {
        $spotCheck = $this->repository->findForParentOrFail($id, $parentId);

        $notes = isset($data['notes']) ? trim(strip_tags((string) $data['notes'])) : null;
        if ($notes === '') {
            $notes = null;
        }

        $spotCheck->update([
            'checked_at' => Carbon::parse($data['checked_at']),
            'status' => $data['status'],
            'notes' => $notes,
        ]);

        return $spotCheck->fresh();
    }
}
