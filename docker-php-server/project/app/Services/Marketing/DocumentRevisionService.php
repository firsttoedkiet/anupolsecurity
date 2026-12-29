<?php

namespace App\Services\Marketing;

use App\Models\ContractAddendum;
use App\Models\WageRateAgreement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentRevisionService
{
    /**
     * Create a revision record (and clone draft copy for supported document types).
     */
    public function revise(string $docType, Model $model, int $userId, ?string $reason = null): array
    {
        return DB::transaction(function () use ($docType, $model, $userId, $reason): array {
            $parentId = (int) ($model->parent_id ?? 0);
            $originalId = (int) $model->getKey();

            $latestRev = (int) DB::table('document_revisions')
                ->where('parent_id', $parentId)
                ->where('document_type', $docType)
                ->where(function ($q) use ($originalId) {
                    $q->where('original_document_id', $originalId)
                        ->orWhere('document_id', $originalId);
                })
                ->max('revision_no');

            $nextRevisionNo = $latestRev + 1;
            $newModel = null;
            $documentId = $originalId;

            if ($this->supportsAutoClone($model)) {
                $newModel = $model->replicate();
                $table = $model->getTable();
                if (Schema::hasColumn($table, 'status')) {
                    $newModel->status = 'draft';
                }
                if (Schema::hasColumn($table, 'approved_by')) {
                    $newModel->approved_by = null;
                }
                if (Schema::hasColumn($table, 'approved_at')) {
                    $newModel->approved_at = null;
                }
                if (Schema::hasColumn($table, 'agreement_no') && !empty($model->agreement_no)) {
                    $baseNo = preg_replace('/-R\d+$/', '', (string) $model->agreement_no);
                    $newModel->agreement_no = $baseNo . '-R' . $nextRevisionNo;
                }
                if (Schema::hasColumn($table, 'addendum_no') && !empty($model->addendum_no)) {
                    $baseNo = preg_replace('/-R\d+$/', '', (string) $model->addendum_no);
                    $newModel->addendum_no = $baseNo . '-R' . $nextRevisionNo;
                }
                if (Schema::hasColumn($table, 'invoice_new_id')) {
                    $newModel->invoice_new_id = null;
                }
                if (Schema::hasColumn($table, 'created_by')) {
                    $newModel->created_by = $userId;
                }
                $newModel->save();
                $documentId = (int) $newModel->getKey();

                if (Schema::hasColumn($table, 'status')) {
                    $model->status = 'superseded';
                    $model->save();
                }
            }

            $revisionId = DB::table('document_revisions')->insertGetId([
                'parent_id' => $parentId,
                'document_type' => $docType,
                'document_id' => $documentId,
                'revision_no' => $nextRevisionNo,
                'action' => 'revise',
                'original_document_id' => $originalId,
                'reason' => $reason,
                'acted_by' => $userId,
                'acted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'revision_id' => $revisionId,
                'revision_no' => $nextRevisionNo,
                'action' => 'revise',
                'original_document_id' => $originalId,
                'document_id' => $documentId,
                'document' => $newModel ?? $model,
            ];
        });
    }

    /**
     * Void a document and record the audit entry in document_revisions.
     */
    public function void(string $docType, Model $model, int $userId, ?string $reason = null): array
    {
        return DB::transaction(function () use ($docType, $model, $userId, $reason): array {
            $parentId = (int) ($model->parent_id ?? 0);
            $originalId = (int) $model->getKey();

            $latestRev = (int) DB::table('document_revisions')
                ->where('parent_id', $parentId)
                ->where('document_type', $docType)
                ->where(function ($q) use ($originalId) {
                    $q->where('original_document_id', $originalId)
                        ->orWhere('document_id', $originalId);
                })
                ->max('revision_no');

            $nextRevisionNo = $latestRev + 1;

            if ($this->restorableFromVoidManage($model)) {
                // เก็บสถานะเดิมไว้ เพื่อให้กู้คืนจากหน้าจัดการรายการที่ถูกยกเลิกได้ครบ (TOR SYS-03)
                $model->void($reason, $userId);
            } elseif (Schema::hasColumn($model->getTable(), 'status')) {
                $model->status = 'void';
                $model->save();
            }

            $revisionId = DB::table('document_revisions')->insertGetId([
                'parent_id' => $parentId,
                'document_type' => $docType,
                'document_id' => $originalId,
                'revision_no' => $nextRevisionNo,
                'action' => 'void',
                'original_document_id' => $originalId,
                'reason' => $reason,
                'acted_by' => $userId,
                'acted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'revision_id' => $revisionId,
                'revision_no' => $nextRevisionNo,
                'action' => 'void',
                'original_document_id' => $originalId,
                'document_id' => $originalId,
                'document' => $model,
            ];
        });
    }

    public function restorableFromVoidManage(Model $model): bool
    {
        return $model instanceof WageRateAgreement || $model instanceof ContractAddendum;
    }

    private function supportsAutoClone(Model $model): bool
    {
        $table = $model->getTable();

        return in_array($table, ['wage_rate_agreements', 'contract_addendums'], true);
    }
}
