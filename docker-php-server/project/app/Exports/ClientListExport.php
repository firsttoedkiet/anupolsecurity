<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ClientListExport implements WithMultipleSheets
{
    /**
     * @param array<int, array<int, string|int|float|null>> $clientRows
     * @param array<int, array<int, string|int|float|null>> $siteRows
     */
    public function __construct(
        private array $clientRows,
        private array $siteRows
    ) {
    }

    public function sheets(): array
    {
        return [
            new ClientExportClientsSheet($this->clientRows),
            new ClientExportSitesSheet($this->siteRows),
        ];
    }
}
