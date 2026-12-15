<?php

namespace App\Services;

class MeasureRiskLevelSignatureImageService extends AbstractSignatorySignatureImageService
{
    protected function padsStorageDir(): string
    {
        return 'upload/measure-risk-level/pads';
    }

    protected function filePrefix(): string
    {
        return 'mrl';
    }

    protected function signedAttachmentStorageDir(): string
    {
        return 'upload/measure-risk-level';
    }
}
