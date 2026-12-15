<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ClientImportTemplateExport implements WithMultipleSheets
{
    public function __construct(
        private int $parentId
    ) {
    }

    public function sheets(): array
    {
        return [
            new ClientImportClientsSheet($this->parentId),
            new ClientImportSitesSheet(),
        ];
    }
}
