<?php

namespace App\Services;

use App\Models\JobDescription;
use App\Models\JobDescriptionSignature;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JobDescriptionAutoSignedPdfService
{
    private const DISK = 'public';

    private const UPLOAD_DIR = 'upload/job-description';

    private const AUTO_ORIGINAL_PREFIX = 'auto-job-description-';

    public function generateAndAttachSignedSnapshot(JobDescription $jobDescription, int $parentId, ?int $userId): bool
    {
        $jobDescription->refresh();

        if (!$this->hasAnyInlineSignature($jobDescription)) {
            $this->removeAutoSnapshots($jobDescription->id);

            return false;
        }

        $this->removeAutoSnapshots($jobDescription->id);

        $pdf = Pdf::loadView('job-description.document-pdf', ['jobDescription' => $jobDescription]);
        $pdf->setPaper('a4', 'portrait');

        $storedName = 'auto-jd-' . $jobDescription->id . '-' . date('YmdHis') . '-' . Str::random(4) . '.pdf';
        $originalName = self::AUTO_ORIGINAL_PREFIX . $jobDescription->id . '-' . date('YmdHis') . '.pdf';

        Storage::disk(self::DISK)->put(self::UPLOAD_DIR . '/' . $storedName, $pdf->output());

        JobDescriptionSignature::create([
            'job_description_id' => $jobDescription->id,
            'signed_date' => now()->toDateString(),
            'signed_attachment' => $storedName,
            'original_filename' => $originalName,
            'parent_id' => $parentId,
            'uploaded_by' => $userId,
        ]);

        return true;
    }

    private function hasAnyInlineSignature(JobDescription $jobDescription): bool
    {
        return (bool) (
            $jobDescription->prepared_signature
            || $jobDescription->reviewed_signature
            || $jobDescription->approved_signature
            || $jobDescription->acknowledged_signature
        );
    }

    private function removeAutoSnapshots(int $jobDescriptionId): void
    {
        $records = JobDescriptionSignature::query()
            ->where('job_description_id', $jobDescriptionId)
            ->where('original_filename', 'like', self::AUTO_ORIGINAL_PREFIX . '%')
            ->get();

        foreach ($records as $sig) {
            if ($sig->signed_attachment) {
                $path = self::UPLOAD_DIR . '/' . $sig->signed_attachment;
                if (Storage::disk(self::DISK)->exists($path)) {
                    Storage::disk(self::DISK)->delete($path);
                }
            }
            $sig->delete();
        }
    }
}
