<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ClientPortalLocationDetailSheetsExport implements WithMultipleSheets
{
    public function __construct(
        private array $payload,
        private string $dateScope
    ) {
    }

    public function sheets(): array
    {
        return [
            new ClientPortalLocationDetailMetaSheet($this->payload, $this->dateScope),
            new ClientPortalLocationDetailSubSitesSheet($this->payload['sub_sites']['items'] ?? []),
            new ClientPortalLocationDetailAttendanceSheet($this->payload['attendances']['items'] ?? []),
            new ClientPortalLocationDetailSpotSheet($this->payload['spot_checks']['items'] ?? []),
        ];
    }
}
