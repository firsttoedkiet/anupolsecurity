<?php

namespace App\Services;

use App\Models\ContractSetting;
use App\Models\ContractUser;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContractUserAutoSignedPdfService
{
    private const DISK = 'public';

    public function generateAndAttachSignedPdf(ContractUser $contractUser, int $parentId): bool
    {
        $contractUser->refresh();

        if (!$this->hasAnyInlineSignature($contractUser)) {
            $this->removeAutoSignedAttachmentIfPresent($contractUser);

            return false;
        }

        $contractSetting = ContractSetting::with('clauseItems')
            ->where('parent_id', $parentId)
            ->orderByRaw('is_default DESC')
            ->first();

        $employeeSignaturePath = app(ContractUserEmployeeSignatureResolverService::class)
            ->resolveEmployeeSignaturePath($contractUser);

        $pdf = Pdf::loadView('contract-user.document-pdf', [
            'contractUser' => $contractUser,
            'contractSetting' => $contractSetting,
            'employeeSignaturePath' => $employeeSignaturePath,
        ]);
        $pdf->setPaper('a4', 'portrait');

        $fileName = 'auto-contract-' . $contractUser->id . '-' . date('YmdHis') . '-' . Str::random(4) . '.pdf';
        $relativePath = 'upload/contract_signed/' . $fileName;

        if ($contractUser->signed_attachment && Storage::disk(self::DISK)->exists($contractUser->signed_attachment)) {
            Storage::disk(self::DISK)->delete($contractUser->signed_attachment);
        }

        Storage::disk(self::DISK)->put($relativePath, $pdf->output());

        $contractUser->signed_attachment = $relativePath;
        $contractUser->save();

        return true;
    }

    private function hasAnyInlineSignature(ContractUser $contractUser): bool
    {
        return (bool) (
            app(ContractUserEmployeeSignatureResolverService::class)->hasResolvableEmployeeSignature($contractUser)
            || $contractUser->employer_signature
            || $contractUser->witness1_signature
            || $contractUser->witness2_signature
        );
    }

    private function removeAutoSignedAttachmentIfPresent(ContractUser $contractUser): void
    {
        $path = $contractUser->signed_attachment;
        if (!$path || !is_string($path)) {
            return;
        }
        $base = basename($path);
        if (!str_starts_with($base, 'auto-contract-')) {
            return;
        }
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
        $contractUser->signed_attachment = null;
        $contractUser->save();
    }
}
