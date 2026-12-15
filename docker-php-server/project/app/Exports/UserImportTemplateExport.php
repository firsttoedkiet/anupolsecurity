<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UserImportTemplateExport implements FromArray, WithHeadings, WithEvents
{
    /**
     * @param  list<string>  $roleNames
     */
    public function __construct(
        private array $roleNames = []
    ) {
    }

    public function array(): array
    {
        $first = $this->roleNames[0] ?? 'manager';
        $second = $this->roleNames[1] ?? $first;

        return [
            [
                'สมชาย ใจดี',
                'user1@example.com',
                'ChangeMe123',
                '0812345678',
                $first,
                '1234567890',
                'สมชาย ใจดี',
                'ไม่หัก',
                'ใช้งาน',
            ],
            [
                'สมหญิง รักงาน',
                'user2@example.com',
                '',
                '0899998888',
                $second,
                '',
                '',
                'ไม่หัก',
                'ใช้งาน',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'ชื่อ',
            'อีเมล',
            'รหัสผ่าน',
            'หมายเลขโทรศัพท์',
            'บทบาท',
            'เลขที่บัญชี',
            'ชื่อเจ้าของบัญชี',
            'การหักเงิน',
            'สถานะ',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $sheet->getParent();
                $roleNames = array_values(array_filter($this->roleNames, fn ($n) => $n !== '' && $n !== null));
                $roleCount = count($roleNames);

                if ($roleCount === 0) {
                    return;
                }

                $rolesSheet = new Worksheet($spreadsheet, 'Roles');
                $spreadsheet->addSheet($rolesSheet, 0);
                foreach ($roleNames as $i => $name) {
                    $rolesSheet->setCellValue('A' . ($i + 1), (string) $name);
                }
                $rolesSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                $spreadsheet->setActiveSheetIndex(1);

                $maxRow = 500;
                $roleValidation = new DataValidation();
                $roleValidation->setType(DataValidation::TYPE_LIST);
                $roleValidation->setShowDropDown(true);
                $roleValidation->setAllowBlank(false);
                $roleValidation->setFormula1('=Roles!$A$1:$A$' . $roleCount);

                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('E' . $row, clone $roleValidation);
                }

                $deductionFormula = '"หักประกันสังคม,หักภาษีหัก ณ ที่จ่าย,หักทั้งคู่,ไม่หัก"';
                $deductionValidation = new DataValidation();
                $deductionValidation->setType(DataValidation::TYPE_LIST);
                $deductionValidation->setShowDropDown(true);
                $deductionValidation->setAllowBlank(true);
                $deductionValidation->setFormula1($deductionFormula);
                $statusFormula = '"ใช้งาน,ระงับ"';
                $statusValidation = new DataValidation();
                $statusValidation->setType(DataValidation::TYPE_LIST);
                $statusValidation->setShowDropDown(true);
                $statusValidation->setAllowBlank(true);
                $statusValidation->setFormula1($statusFormula);
                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('H' . $row, clone $deductionValidation);
                    $sheet->setDataValidation('I' . $row, clone $statusValidation);
                }
            },
        ];
    }
}
