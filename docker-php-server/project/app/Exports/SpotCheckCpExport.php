<?php

namespace App\Exports;

use App\Models\SpotCheck;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * รูปแบบ Excel สอดคล้องคอลัมน์ระบบภายนอก (เช่น ซีพี สีคิ้ว)
 */
class SpotCheckCpExport implements FromCollection, WithHeadings, WithEvents
{
    public function __construct(
        protected Collection $groupedReport
    ) {
    }

    public function collection(): Collection
    {
        $buffer = [];
        foreach ($this->groupedReport as $group) {
            foreach ($group['points'] ?? [] as $point) {
                $allChecks = $point['all_spot_checks'] ?? [];
                foreach ($allChecks as $check) {
                    if (! $check instanceof SpotCheck) {
                        continue;
                    }

                    $guardName = $check->guardUser?->name ?? '-';
                    $clientName = $this->clientDisplayName($check);
                    $checkedAt = $check->checked_at ? Carbon::parse($check->checked_at) : null;
                    $dateStr = $checkedAt ? $checkedAt->format('Y-m-d') : '';
                    $timeStr = $checkedAt ? $checkedAt->format('H:i:s') : '';

                    $photoCell = '';
                    if ($check->photo) {
                        $photoCell = url('storage/upload/spot-check/'.$check->photo);
                    }

                    $notes = trim((string) ($check->notes ?? ''));
                    $questionnaire = $this->buildQuestionnaireBlock($check);

                    $buffer[] = [
                        'sort' => $checkedAt ? $checkedAt->getTimestamp() : PHP_INT_MAX,
                        'row' => [
                            (string) $check->id,
                            $clientName,
                            $guardName,
                            $point['sub_site_name'] ?? '-',
                            $clientName,
                            $photoCell,
                            $questionnaire,
                            $notes === '' ? '' : $notes,
                            $dateStr,
                            $timeStr,
                        ],
                    ];
                }
            }
        }

        usort($buffer, function (array $a, array $b): int {
            return $a['sort'] <=> $b['sort'];
        });

        return collect(array_column($buffer, 'row'));
    }

    public function headings(): array
    {
        return [
            'ID',
            'Residence (โครงการ)',
            'Security Guard Staff Name (ชื่อพนักงาน รปภ)',
            'Checkpoint Name (ชื่อจุดตรวจ)',
            'Description (รายละเอียดเพิ่มเติม)',
            'Image (รายละเอียด)',
            'Questionnaire (แบบสอบถาม)',
            'Remark (หมายเหตุ)',
            'Created At Date (สร้างเมื่อวันที่)',
            'Created At Time (สร้างเมื่อเวลา)',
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
                        $sheet->getCell('F'.$excelRow)->getHyperlink()->setUrl($url);
                        $sheet->getCell('F'.$excelRow)->getStyle()->getFont()->setUnderline(true)->getColor()->setARGB('FF0000FF');
                    }
                }
            },
        ];
    }

    private function clientDisplayName(SpotCheck $check): string
    {
        $loc = $check->clientLocation;
        if (! $loc) {
            return '-';
        }
        $client = $loc->client;
        if ($client && $client->users) {
            $name = trim((string) ($client->users->name ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        return trim((string) ($loc->site_name ?? '')) ?: '-';
    }

    private function buildQuestionnaireBlock(SpotCheck $check): string
    {
        $notes = trim((string) ($check->notes ?? ''));
        if ($notes === '') {
            return '';
        }

        return 'REMARK: '.$notes;
    }
}
