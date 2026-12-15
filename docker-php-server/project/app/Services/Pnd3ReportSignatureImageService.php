<?php

namespace App\Services;

class Pnd3ReportSignatureImageService extends AbstractSignatorySignatureImageService
{
    protected function padsStorageDir(): string
    {
        return 'upload/pnd3-report/pads';
    }

    protected function filePrefix(): string
    {
        return 'pnd3';
    }

    protected function signedAttachmentStorageDir(): string
    {
        return 'upload/pnd3-report';
    }
}
