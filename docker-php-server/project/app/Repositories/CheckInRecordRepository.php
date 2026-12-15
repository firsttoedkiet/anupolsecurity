<?php

namespace App\Repositories;

use App\Models\CheckInRecord;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CheckInRecordRepository
{
    public function hasCheckedInToday(int $locationId, int $userId): bool
    {
        $today = Carbon::now()->toDateString();

        return CheckInRecord::where('check_in_location_id', $locationId)
            ->where('user_id', $userId)
            ->where('check_in_date', $today)
            ->exists();
    }

    public function create(array $data): CheckInRecord
    {
        return CheckInRecord::create($data);
    }

    public function getRecordsByParentAndDate(int $parentId, string $dateFrom, string $dateTo): Collection
    {
        return CheckInRecord::with(['checkInLocation', 'user'])
            ->where('parent_id', $parentId)
            ->whereDate('check_in_date', '>=', $dateFrom)
            ->whereDate('check_in_date', '<=', $dateTo)
            ->orderBy('check_in_date')
            ->orderBy('check_in_time')
            ->get();
    }

    public function getRecordsByUserAndDate(int $userId, string $date): Collection
    {
        return CheckInRecord::with(['checkInLocation', 'user'])
            ->where('user_id', $userId)
            ->where('check_in_date', $date)
            ->orderBy('check_in_time')
            ->get();
    }

    public function findById(int $id, ?int $parentId = null): ?CheckInRecord
    {
        $query = CheckInRecord::where('id', $id);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        return $query->first();
    }

    public function delete(CheckInRecord $record): bool
    {
        return $record->delete();
    }
}
