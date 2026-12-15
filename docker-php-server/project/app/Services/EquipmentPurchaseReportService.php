<?php

namespace App\Services;

use App\Repositories\EquipmentPurchaseReportRepository;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class EquipmentPurchaseReportService
{
    public function __construct(
        private EquipmentPurchaseReportRepository $repository,
        private EquipmentPurchaseReportExportService $exportService
    ) {
    }

    public function buildSpreadsheet(int $parentId, Carbon $from, Carbon $to): Spreadsheet
    {
        $requisitions = $this->repository->requisitionsBetween($parentId, $from, $to);

        return $this->exportService->buildSpreadsheet($requisitions, $from, $to);
    }

    public function suggestFilename(Carbon $from, Carbon $to): string
    {
        return $this->exportService->suggestFilename($from, $to);
    }
}
