<?php

namespace App\Services;

use App\Models\AcceptTheDebt;
use App\Repositories\AcceptTheDebtRepository;

class AcceptTheDebtService
{
    public function __construct(
        protected AcceptTheDebtRepository $repository,
        protected AcceptTheDebtSignatureImageService $signatureImageService
    ) {
    }

    public function getPaginatedList(int $parentId, int $perPage = 20)
    {
        return $this->repository->getPaginatedByParent($parentId, $perPage);
    }

    public function findByIdAndParent(int $id, int $parentId): ?AcceptTheDebt
    {
        return $this->repository->findByIdAndParent($id, $parentId);
    }

    public function create(array $data, array $installments = []): AcceptTheDebt
    {
        $parentId = $data['parent_id'];
        $documentDate = $data['document_date'];
        $year = date('Y', strtotime($documentDate));

        if (empty($data['document_no'])) {
            $data['document_no'] = $this->repository->getNextDocumentNo($parentId, $year);
        }

        $data['status'] = AcceptTheDebt::STATUS_PENDING;

        $record = AcceptTheDebt::create($data);
        $this->saveInstallments($record, $installments);

        return $record;
    }

    public function update(AcceptTheDebt $record, array $data, array $installments = []): AcceptTheDebt
    {
        $record->update($data);
        $this->saveInstallments($record, $installments);

        return $record;
    }

    public function delete(AcceptTheDebt $record): bool
    {
        $this->signatureImageService->deleteAllStoredFiles($record);

        return $record->delete();
    }

    private function saveInstallments(AcceptTheDebt $record, array $items): void
    {
        $record->installments()->delete();

        foreach ($items as $i => $row) {
            $date = $row['installment_date'] ?? null;
            $amount = isset($row['amount']) ? (float) $row['amount'] : 0;
            if (empty($date) && $amount <= 0) {
                continue;
            }

            $record->installments()->create([
                'sort_order' => $i + 1,
                'installment_date' => $date ?: null,
                'amount' => $amount,
            ]);
        }
    }
}
