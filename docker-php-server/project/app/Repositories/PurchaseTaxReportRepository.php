<?php

namespace App\Repositories;

use App\Models\PurchaseTaxReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PurchaseTaxReportRepository
{
    public function paginateForParent(int $parentId, int $perPage = 15): LengthAwarePaginator
    {
        return PurchaseTaxReport::query()
            ->where('parent_id', $parentId)
            ->withCount('lines')
            ->orderByDesc('report_year')
            ->orderByDesc('report_month')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentWithLinesOrFail(int $id, int $parentId): PurchaseTaxReport
    {
        return PurchaseTaxReport::query()
            ->with(['lines'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function existsPeriod(int $parentId, int $year, int $month, ?int $exceptId = null): bool
    {
        $q = PurchaseTaxReport::query()
            ->where('parent_id', $parentId)
            ->where('report_year', $year)
            ->where('report_month', $month);
        if ($exceptId !== null) {
            $q->where('id', '!=', $exceptId);
        }

        return $q->exists();
    }

    public function create(array $attributes): PurchaseTaxReport
    {
        return PurchaseTaxReport::query()->create($attributes);
    }

    public function update(PurchaseTaxReport $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(PurchaseTaxReport $model): ?bool
    {
        return $model->delete();
    }
}
