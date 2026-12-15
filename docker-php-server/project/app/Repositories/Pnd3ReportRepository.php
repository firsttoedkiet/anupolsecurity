<?php

namespace App\Repositories;

use App\Models\Pnd3Report;
use Illuminate\Support\Collection;

class Pnd3ReportRepository
{
    public function createOrGet(int $parentId, int $year, int $month): Pnd3Report
    {
        $record = Pnd3Report::where('parent_id', $parentId)
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        if ($record) {
            return $record;
        }

        return Pnd3Report::create([
            'parent_id' => $parentId,
            'year' => $year,
            'month' => $month,
            'signed_attachment' => null,
            'uploaded_by' => \Auth::id(),
        ]);
    }

    public function getForList(int $parentId, ?int $year = null, ?string $signedStatus = null): Collection
    {
        $query = Pnd3Report::with('uploader')
            ->where('parent_id', $parentId)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc');

        if ($year !== null) {
            $query->where('year', $year);
        }

        if ($signedStatus === 'attached') {
            $query->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('signed_attachment')->where('signed_attachment', '!=', '');
                })->orWhere(function ($q2) {
                    $q2->whereNotNull('signatory_signature')->where('signatory_signature', '!=', '');
                });
            });
        } elseif ($signedStatus === 'pending') {
            $query->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNull('signed_attachment')->orWhere('signed_attachment', '');
                })->where(function ($q2) {
                    $q2->whereNull('signatory_signature')->orWhere('signatory_signature', '');
                });
            });
        }

        return $query->get();
    }

    public function getAvailableYears(int $parentId): array
    {
        return Pnd3Report::where('parent_id', $parentId)
            ->selectRaw('DISTINCT year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();
    }
}
