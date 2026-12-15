<?php

namespace App\Repositories\Training;

use App\Models\Training\TrainingCourse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class TrainingCourseRepository
{
    public function findByIdForParent(int $id, int $parentId): ?TrainingCourse
    {
        return TrainingCourse::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->first();
    }

    public function paginateForParent(int $parentId, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $q = TrainingCourse::query()->where('parent_id', $parentId)->orderByDesc('id');

        if (!empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $q->where(function ($w) use ($s) {
                $w->where('name', 'like', $s)->orWhere('code', 'like', $s);
            });
        }

        return $q->paginate($perPage);
    }

    public function create(array $data): TrainingCourse
    {
        return TrainingCourse::query()->create($data);
    }

    public function update(TrainingCourse $course, array $data): bool
    {
        return $course->update($data);
    }

    public function delete(TrainingCourse $course): bool
    {
        return (bool) $course->delete();
    }

    /**
     * @return Collection<int, TrainingCourse>
     */
    public function publishedForParent(int $parentId): Collection
    {
        return TrainingCourse::query()
            ->where('parent_id', $parentId)
            ->where('status', TrainingCourse::STATUS_PUBLISHED)
            ->orderBy('name')
            ->get();
    }
}
