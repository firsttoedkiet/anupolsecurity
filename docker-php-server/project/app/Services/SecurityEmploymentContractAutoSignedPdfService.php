<?php

namespace App\Services;

use App\Models\SecurityEmploymentContract;
use App\Services\Marketing\ApproverSignatureService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SecurityEmploymentContractAutoSignedPdfService
{
    private const DISK = 'public';

    public function generateAndAttachSignedPdf(SecurityEmploymentContract $contract): bool
    {
        $contract->refresh();

        // ไฟล์ที่คนอัปโหลดเอง (เช่น ฉบับที่ลูกค้าเซ็นจริง) ห้ามเขียนทับ
        if ($contract->signed_attachment && !str_starts_with(basename($contract->signed_attachment), 'auto-sec-')) {
            return false;
        }

        if (!$this->hasAnyInlineSignature($contract)) {
            $this->removeAutoSignedAttachmentIfPresent($contract);

            return false;
        }

        $contract->load(['items', 'employerClientLocation']);

        $pdf = app(ThaiPdfService::class)->fromView('employment-contract.document-pdf', [
            'contract' => $contract,
        ]);

        $fileName = 'auto-sec-' . $contract->id . '-' . date('YmdHis') . '-' . Str::random(4) . '.pdf';
        $relativePath = 'upload/security_employment_signed/' . $fileName;

        if ($contract->signed_attachment && Storage::disk(self::DISK)->exists($contract->signed_attachment)) {
            Storage::disk(self::DISK)->delete($contract->signed_attachment);
        }

        Storage::disk(self::DISK)->put($relativePath, $pdf->output());

        $contract->signed_attachment = $relativePath;
        $contract->save();

        return true;
    }

    private function hasAnyInlineSignature(SecurityEmploymentContract $contract): bool
    {
        return (bool) (
            $contract->employer_signature
            || $contract->contractor_signature
            || $contract->employer_witness_signature
            || $contract->contractor_witness_signature
            || ApproverSignatureService::contractNameInPlaceOfSignature($contract, 'contractor')
            || ApproverSignatureService::contractNameInPlaceOfSignature($contract, 'contractor_witness')
        );
    }

    private function removeAutoSignedAttachmentIfPresent(SecurityEmploymentContract $contract): void
    {
        $path = $contract->signed_attachment;
        if (!$path || !is_string($path)) {
            return;
        }
        $base = basename($path);
        if (!str_starts_with($base, 'auto-sec-')) {
            return;
        }
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $contract->signed_attachment = null;
        $contract->save();
    }
}
