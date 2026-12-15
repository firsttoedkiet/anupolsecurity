<?php

namespace App\Repositories;

use App\Models\JobDescription;

class JobDescriptionRepository
{
    public function findForParent(int $id, int $parentId): ?JobDescription
    {
        return JobDescription::where('id', $id)->where('parent_id', $parentId)->first();
    }

    public function update(JobDescription $jobDescription, array $attributes): void
    {
        $jobDescription->update($attributes);
    }
}
