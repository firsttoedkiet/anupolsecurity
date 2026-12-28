<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\ContractAddendum;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\WageRateAgreement;
use App\Services\Marketing\DocumentRevisionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DocumentRevisionController extends Controller
{
    public function __construct(
        protected DocumentRevisionService $revisionService
    ) {
    }

    public function revise(Request $request, string $docType, int $id)
    {
        $model = $this->resolveDocument($docType, $id);
        $reason = trim((string) $request->input('reason', ''));

        $result = $this->revisionService->revise($docType, $model, (int) Auth::id(), $reason ?: null);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'revision_id' => $result['revision_id'],
                'revision_no' => $result['revision_no'],
                'action' => $result['action'],
                'original_document_id' => $result['original_document_id'],
                'document_id' => $result['document_id'],
            ]);
        }

        return $this->redirectBackWithResult($docType, $result['document_id'], __('สร้างฉบับแก้ไข (ฉบับที่ :rev) เรียบร้อยแล้ว', ['rev' => $result['revision_no']]));
    }

    public function void(Request $request, string $docType, int $id)
    {
        $model = $this->resolveDocument($docType, $id);
        $reason = trim((string) $request->input('reason', ''));

        $result = $this->revisionService->void($docType, $model, (int) Auth::id(), $reason ?: null);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'revision_id' => $result['revision_id'],
                'revision_no' => $result['revision_no'],
                'action' => $result['action'],
                'original_document_id' => $result['original_document_id'],
                'document_id' => $result['document_id'],
            ]);
        }

        return $this->redirectBackWithResult($docType, $id, __('ยกเลิกเอกสารเรียบร้อยแล้ว'));
    }

    public function swapDraftAttachment(Request $request, string $docType, int $id)
    {
        $model = $this->resolveDocument($docType, $id);
        $status = (string) ($model->status ?? 'draft');

        if (!in_array($status, ['draft', 'pre_contract_draft'], true)) {
            $msg = __('เปลี่ยนไฟล์แนบได้เฉพาะเอกสารที่ยังเป็นฉบับร่างเท่านั้น');
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->with('error', $msg);
        }

        $request->validate([
            'attachment' => 'required|file|max:' . fileMaxKb('document'),
        ]);

        $path = $request->file('attachment')->store('marketing/draft-attachments/' . $docType, 'public');
        $table = $model->getTable();

        foreach (['signed_attachment', 'signed_document', 'attachment'] as $column) {
            if (Schema::hasColumn($table, $column)) {
                $model->{$column} = $path;
                $model->save();
                break;
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'path' => $path]);
        }

        return redirect()->back()->with('success', __('อัปเดตไฟล์แนบเอกสารฉบับร่างเรียบร้อยแล้ว'));
    }

    private function resolveDocument(string $docType, int $id): Model
    {
        $map = [
            'wage_rate_agreement' => WageRateAgreement::class,
            'contract_addendum' => ContractAddendum::class,
            'quotation' => Quotation::class,
            'security_employment_contract' => SecurityEmploymentContract::class,
        ];

        abort_unless(isset($map[$docType]), 404, __('This document type is not supported.'));

        $class = $map[$docType];

        return $class::where('parent_id', parentId())->findOrFail($id);
    }

    private function redirectBackWithResult(string $docType, int $documentId, string $message)
    {
        if ($docType === 'wage_rate_agreement') {
            return redirect()->route('marketing.wage-rates.show', $documentId)->with('success', $message);
        }

        if ($docType === 'contract_addendum') {
            return redirect()->route('marketing.addendums.show', $documentId)->with('success', $message);
        }

        return redirect()->back()->with('success', $message);
    }
}
