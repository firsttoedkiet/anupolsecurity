<?php

namespace App\Services;

class ThirdPartyRecordSignatureImageService extends AbstractSignatorySignatureImageService
{
    protected function padsStorageDir(): string
    {
        return 'upload/third-party-record/pads';
    }

    protected function filePrefix(): string
    {
        return 'tpr';
    }

    protected function signedAttachmentStorageDir(): string
    {
        return 'upload/third-party-record';
    }
}
