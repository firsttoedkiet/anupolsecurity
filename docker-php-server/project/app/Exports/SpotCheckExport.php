<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class SpotCheckExport implements FromCollection, WithHeadings, WithEvents
{
    public function __construct(
        protected Collection $groupedReport
    ) {
    }

    public function collection(): Collection
    {
        $buffer = [];
        foreach ($this->groupedReport as $group) {
            $shiftTimeRange = $this->getShiftTimeRange($group);

            foreach ($group['points'] ?? [] as $point) {
                $allChecks = $point['all_spot_checks'] ?? [];
                $subSiteName = $point['sub_site_name'] ?? '-';
                $checkCount = count($allChecks);

                foreach ($allChecks as $idx => $check) {
                    $roundNum = $checkCount - $idx;
                    $timePeriod = sprintf(__('Round') . ' %d (%s)', $roundNum, $shiftTimeRange);

                    $incident = trim((string) ($check->notes ?? ''));

                    $photoUrl = $check->photo
                        ? url('storage/upload/spot-check/' . $check->photo)
                        : '';

                    $at = $check->checked_at ? Carbon::parse($check->checked_at) : null;
                    $sortKey = $at
                        ? $at->format('Y-m-d H:i:s').' '.str_pad((string) $check->id, 10, '0', STR_PAD_LEFT)
                        : '9999-12-31 23:59:59 '.str_pad((string) $check->id, 10, '0', STR_PAD_LEFT);

                    $recorderName = $check->guardUser?->name ?? '-';

                    $buffer[] = [
                        'sort' => $sortKey,
                        'row' => [
                            $check->checked_at ? $at->format('d-m-Y H:i:s') : '',
                            $timePeriod,
                            $subSiteName,
                            $incident,
                            $recorderName,
                            $photoUrl,
                        ],
                    ];
                }
            }
        }

        return collect($buffer)->sortBy('sort')->values()->map(fn ($b) => $b['row']);
    }

    public function headings(): array
    {
        return [
            __('Timestamp'),
            __('Time Period'),
            __('Check Point'),
            __('Notes'),
            __('Recorder Name'),
            __('Photo'),
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $data = $this->collection();
                foreach ($data as $rowIdx => $row) {
                    $excelRow = $rowIdx + 2;
                    $url = $row[5] ?? '';
                    if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
                        $sheet->getCell('F' . $excelRow)->getHyperlink()->setUrl($url);
                        $sheet->getCell('F' . $excelRow)->getStyle()->getFont()->setUnderline(true)->getColor()->setARGB('FF0000FF');
                    }
                }
            },
        ];
    }

    private function getShiftTimeRange(array $group): string
    {
        $shiftText = $group['shift_text'] ?? '';
        if ($shiftText === '-') {
            return '-';
        }
        if (preg_match('/\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2}/', $shiftText, $m)) {
            return preg_replace('/\s+/', ' ', trim($m[0]));
        }
        if (preg_match('/\d{1,2}:\d{2}/', $shiftText, $m)) {
            return trim($m[0]);
        }
        return '-';
    }
}
