<?php

namespace App\Repositories;

use App\Models\WithdrawMoneyReportSignature;
use Illuminate\Support\Collection;

class WithdrawMoneyReportSignatureRepository
{
    public function getSignaturesForList(
        int $parentId,
        ?int $guardId = null,
        ?string $reportType = null,
        ?string $tier = null,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $signedStatus = null
    ): Collection {
        $query = WithdrawMoneyReportSignature::with(['uploader', 'guardUser'])
            ->where('parent_id', $parentId)
            ->orderBy('created_at', 'desc');

        if ($guardId !== null) {
            $query->where('guard_id', $guardId);
        }

        if ($reportType !== null && $reportType !== '') {
            $query->where('report_type', $reportType);
        }

        if ($tier !== null && $tier !== '') {
            $query->where('tier', $tier);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($startDate !== null) {
            $query->where(function ($q) use ($startDate) {
                $q->where('end_date', '>=', $startDate)->orWhereNull('end_date');
            });
        }

        if ($endDate !== null) {
            $query->where(function ($q) use ($endDate) {
                $q->where('start_date', '<=', $endDate)->orWhereNull('start_date');
            });
        }

        if ($signedStatus === 'attached') {
            $query->whereNotNull('signed_attachment')->where('signed_attachment', '!=', '');
        } elseif ($signedStatus === 'pending') {
            $query->where(function ($q) {
                $q->whereNull('signed_attachment')->orWhere('signed_attachment', '');
            });
        }

        return $query->get();
    }

    public function createOrGetReportRecord(array $data): WithdrawMoneyReportSignature
    {
        $reportType = $data['report_type'] ?? WithdrawMoneyReportSignature::TYPE_DEFAULT;

        $record = WithdrawMoneyReportSignature::where('parent_id', $data['parent_id'])
            ->where('report_type', $reportType)
            ->where('guard_id', $data['guard_id'])
            ->where('tier', $data['tier'] ?? '')
            ->where('status', $data['status'] ?? '')
            ->where('start_date', $data['start_date'])
            ->where('end_date', $data['end_date'])
            ->first();

        if ($record) {
            return $record;
        }

        return WithdrawMoneyReportSignature::create([
            'parent_id' => $data['parent_id'],
            'report_type' => $reportType,
            'guard_id' => $data['guard_id'],
            'tier' => $data['tier'] ?? '',
            'status' => $data['status'] ?? '',
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'signed_attachment' => null,
            'uploaded_by' => $data['uploaded_by'] ?? null,
        ]);
    }
}
