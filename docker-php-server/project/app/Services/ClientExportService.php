<?php

namespace App\Services;

use App\Exports\ClientListExport;
use App\Models\User;
use App\Repositories\ClientRepository;
use Illuminate\Support\Collection;

class ClientExportService
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters  ชุดกรองเดียวกับหน้า client index (search, contract_status, parameter_zone_id)
     */
    public function createClientListExport(int $parentId, array $filters = []): ClientListExport
    {
        $users = $this->clientRepository->getWithExportRelations($parentId, $filters);

        return new ClientListExport(
            $this->buildClientSheetRows($users),
            $this->buildSiteSheetRows($users)
        );
    }

    /**
     * @return array<int, array<int, string|int|float|null>>
     */
    private function buildClientSheetRows(Collection $users): array
    {
        $rows = [];

        foreach ($users as $user) {
            if (!$user instanceof User) {
                continue;
            }

            $detail = $user->clients;
            $prefix = clientPrefix();
            $clientCode = $detail ? $prefix . $detail->client_id : '';

            $zoneName = $detail?->parameterZone?->name ?? '';

            $rows[] = [
                $clientCode,
                (string) $user->name,
                (string) $user->email,
                $this->dashIfEmpty($user->phone_number),
                $detail ? (string) $detail->address : '',
                $detail ? $this->dashIfEmpty($detail->tax_id) : '',
                $detail ? dateFormat($detail->contract_start_date) : '',
                $detail ? dateFormat($detail->contract_end_date) : '',
                $detail ? (string) ($detail->contract_status ?? '') : '',
                $detail ? (string) ($detail->contract_notes ?? '') : '',
                $detail ? $this->coordCell($detail->latitude) : '',
                $detail ? $this->coordCell($detail->longitude) : '',
                $zoneName,
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string|int|float|null>>
     */
    private function buildSiteSheetRows(Collection $users): array
    {
        $rows = [];

        foreach ($users as $user) {
            if (!$user instanceof User) {
                continue;
            }

            $email = (string) $user->email;
            $detail = $user->clients;
            if ($detail === null) {
                continue;
            }

            foreach ($detail->location ?? [] as $loc) {
                $mainName = (string) ($loc->site_name ?? '');
                $rows[] = [
                    'หลัก',
                    $email,
                    $mainName,
                    '',
                    (string) ($loc->site_instruction ?? ''),
                    $this->coordCell($loc->latitude),
                    $this->coordCell($loc->longitude),
                    $loc->radius !== null ? $loc->radius : '',
                ];

                $subs = is_array($loc->sub_sites) ? $loc->sub_sites : [];
                foreach ($subs as $sub) {
                    if (!is_array($sub)) {
                        continue;
                    }
                    $rows[] = [
                        'ย่อย',
                        $email,
                        $mainName,
                        (string) ($sub['sub_site_name'] ?? ''),
                        (string) ($sub['site_instruction'] ?? ''),
                        $this->coordCell($sub['latitude'] ?? null),
                        $this->coordCell($sub['longitude'] ?? null),
                        isset($sub['radius']) && $sub['radius'] !== '' && $sub['radius'] !== null
                            ? $sub['radius']
                            : '',
                    ];
                }
            }
        }

        return $rows;
    }

    private function dashIfEmpty(?string $value): string
    {
        $v = trim((string) ($value ?? ''));

        return $v === '' ? '-' : $v;
    }

    private function coordCell(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return is_numeric($value) ? (string) $value : (string) $value;
    }
}
