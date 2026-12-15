<?php

namespace App\Exports;

use App\Models\ParameterZone;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClientImportClientsSheet implements FromArray, WithHeadings, WithEvents, WithTitle
{
    public function __construct(
        private int $parentId
    ) {
    }

    public function title(): string
    {
        return 'ลูกค้า';
    }

    public function array(): array
    {
        return [
            [
                'บริษัท ตัวอย่าง จำกัด',
                'client@example.com',
                '022345678',
                '123 ถนนตัวอย่าง แขวงตัวอย่าง เขตตัวอย่าง กรุงเทพมหานคร 10000',
                '1234567890123',
                '01/01/2024',
                '31/12/2024',
                'สัญญาบริการรักษาความปลอดภัย',
                '13.7563',
                '100.5018',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'ชื่อ',
            'อีเมล',
            'หมายเลขโทรศัพท์',
            'ที่อยู่',
            'เลขประจำตัวผู้เสียภาษี',
            'วันที่เริ่มสัญญา',
            'วันที่สิ้นสุดสัญญา',
            'บันทึกสัญญา',
            'ละติจูด',
            'ลองจิจูด',
            'โซน',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $sheet->getParent();

                $zones = ParameterZone::where('parent_id', $this->parentId)->orderBy('name')->pluck('name')->values()->all();
                $zoneCount = count($zones);

                if ($zoneCount === 0) {
                    return;
                }

                $zonesSheet = new Worksheet($spreadsheet, 'Zones');
                $spreadsheet->addSheet($zonesSheet, 0);
                foreach ($zones as $i => $name) {
                    $zonesSheet->setCellValue('A' . ($i + 1), (string) $name);
                }
                $zonesSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
                $spreadsheet->setActiveSheetIndex(1);

                $maxRow = 500;
                $zoneValidation = new DataValidation();
                $zoneValidation->setType(DataValidation::TYPE_LIST);
                $zoneValidation->setShowDropDown(true);
                $zoneValidation->setAllowBlank(true);
                $zoneValidation->setFormula1('=Zones!$A$1:$A$' . $zoneCount);

                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('K' . $row, clone $zoneValidation);
                }
            },
        ];
    }
}
