<?php

namespace App\Services;

class SatisfactionAssessmentSignatureImageService extends AbstractSignatorySignatureImageService
{
    protected function padsStorageDir(): string
    {
        return 'upload/satisfaction-assessment/pads';
    }

    protected function filePrefix(): string
    {
        return 'sa';
    }

    protected function signedAttachmentStorageDir(): string
    {
        return 'upload/satisfaction-assessment';
    }
}
