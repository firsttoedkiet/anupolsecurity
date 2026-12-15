<?php

namespace App\Services;

class WithdrawMoneyReportSignatureImageService extends AbstractSignatorySignatureImageService
{
    protected function padsStorageDir(): string
    {
        return 'upload/withdraw-money-report/pads';
    }

    protected function filePrefix(): string
    {
        return 'wm-report';
    }

    protected function signedAttachmentStorageDir(): string
    {
        return 'upload/withdraw-money-report';
    }
}
