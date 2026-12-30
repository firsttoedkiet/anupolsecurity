<?php

namespace App\Services\Marketing;

use App\Models\ContractAddendum;
use App\Models\WageRateAgreement;
use Illuminate\Database\Eloquent\Model;
use App\Models\Quotation;
use App\Services\ThaiPdfService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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

    /**
     * เก็บใบเสนอราคาฉบับที่อนุมัติแล้วไว้เป็นหลักฐาน ก่อนมีการแก้หมายเหตุหรือให้ส่วนลด
     *
     * เก็บทั้งข้อมูลและไฟล์ PDF เพราะการล้างการอนุมัติจะลบไฟล์ลายเซ็นของฉบับเดิมด้วย
     */
    public function snapshotQuotation(Quotation $quotation, int $userId, string $reason): int
    {
        $quotation->loadMissing(['items', 'equipmentItems']);
        $nextRevisionNo = 1 + (int) $this->quotationSnapshotQuery($quotation)->max('revision_no');
        $pdf = app(ThaiPdfService::class)
            ->fromView('quotation.document-pdf', ['quotation' => $quotation, 'settings' => settings(), 'isPdf' => true])
            ->output();
        $path = 'document-revisions/quotation-' . $quotation->id . '-' . $nextRevisionNo . '-' . bin2hex(random_bytes(6)) . '.pdf';
        Storage::disk('local')->put($path, $pdf);

        return (int) DB::table('document_revisions')->insertGetId([
            'parent_id' => (int) $quotation->parent_id,
            'document_type' => 'quotation',
            'document_id' => (int) $quotation->id,
            'revision_no' => $nextRevisionNo,
            'action' => 'revise',
            'original_document_id' => (int) $quotation->id,
            'reason' => $reason,
            'snapshot' => json_encode([
                'quotation' => $quotation->getAttributes(),
                'items' => $quotation->items->map->getAttributes()->all(),
                'equipment_items' => $quotation->equipmentItems->map->getAttributes()->all(),
                'grand_total' => $quotation->grand_total,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'snapshot_pdf_path' => $path,
            'acted_by' => $userId,
            'acted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @return Collection<int, object> ฉบับเดิมของใบเสนอราคา ล่าสุดก่อน */
    public function quotationSnapshots(Quotation $quotation): Collection
    {
        return $this->quotationSnapshotQuery($quotation)
            ->leftJoin('users', 'users.id', '=', 'document_revisions.acted_by')
            ->orderByDesc('document_revisions.id')
            ->get(['document_revisions.id', 'document_revisions.revision_no', 'reason', 'snapshot', 'snapshot_pdf_path', 'acted_at', 'users.name as actor_name'])
            ->each(fn ($row) => $row->snapshot = json_decode((string) $row->snapshot, true) ?: []);
    }

    private function quotationSnapshotQuery(Quotation $quotation): \Illuminate\Database\Query\Builder
    {
        return DB::table('document_revisions')
            ->where('document_revisions.parent_id', (int) $quotation->parent_id)
            ->where('document_type', 'quotation')
            ->where('document_id', (int) $quotation->id);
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
