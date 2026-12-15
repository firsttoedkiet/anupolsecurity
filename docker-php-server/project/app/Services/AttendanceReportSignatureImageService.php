<?php

namespace App\Services;

class AttendanceReportSignatureImageService extends AbstractSignatorySignatureImageService
{
    protected function padsStorageDir(): string
    {
        return 'upload/attendance-report/pads';
    }

    protected function filePrefix(): string
    {
        return 'attendance-report';
    }

    protected function signedAttachmentStorageDir(): string
    {
        return 'upload/attendance-report';
    }
}
