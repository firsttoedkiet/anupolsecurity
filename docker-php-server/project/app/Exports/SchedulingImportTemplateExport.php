<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SchedulingImportTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new SchedulingImportDataSheet(),
            new SchedulingImportHelpSheet(),
        ];
    }
}
