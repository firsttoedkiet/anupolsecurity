<?php

namespace App\Exports;

use App\Models\Guard;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GuardImportTemplateExport implements FromArray, WithHeadings, WithEvents
{
    public function array(): array
    {
        return [
            [
                'นาย',
                'สมชาย',
                '',
                'ใจดี',
                'somchai@example.com',
                '0891234567',
                'ชาย',
                '01/01/1990',
                '175',
                '70',
                '01/06/2024',
                '150',
                '0',
                '123',
                '5',
                'สุขุมวิท 15',
                'สุขุมวิท',
                'คลองเตย',
                'วัฒนา',
                'กรุงเทพมหานคร',
                '10110',
                'ไทย',
                'ตัวอย่างข้อมูล',
                'ธนาคารกสิกรไทย',
                '1234567890',
                'สมชาย ใจดี',
                '1234567890123',
                'ไม่หัก',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'คำนำหน้าชื่อ',
            'ชื่อ',
            'ชื่อกลาง',
            'นามสกุล',
            'อีเมล',
            'หมายเลขโทรศัพท์',
            'เพศ',
            'วันเกิด',
            'ส่วนสูง',
            'น้ำหนัก',
            'วันที่เข้าร่วม',
            'จ่ายต่อชั่วโมง',
            'ค่าโอทีต่อวัน',
            'เลขที่',
            'หมู่ที่',
            'ซอย',
            'ถนน',
            'ตำบล',
            'อำเภอ',
            'จังหวัด',
            'รหัสไปรษณีย์',
            'ประเทศ',
            'หมายเหตุ',
            'ชื่อธนาคาร',
            'เลขที่บัญชี',
            'ชื่อเจ้าของบัญชี',
            'เลขประจำตัวผู้เสียภาษีอากร',
            'การหักเงิน',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $sheet->getParent();

                $banks = config('thai_banks.banks', []);
                $validBanks = array_values(array_filter(array_keys($banks), fn ($k) => $k !== ''));
                $bankCount = count($validBanks);

                $namePrefixes = array_values(Guard::$namePrefixes);
                $namePrefixCount = count($namePrefixes);

                $banksSheet = new Worksheet($spreadsheet, 'Banks');
                $spreadsheet->addSheet($banksSheet, 0);
                foreach ($validBanks as $i => $bank) {
                    $banksSheet->setCellValue('A' . ($i + 1), $bank);
                }
                $banksSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                $namePrefixSheet = new Worksheet($spreadsheet, 'NamePrefixes');
                $spreadsheet->addSheet($namePrefixSheet, 1);
                foreach ($namePrefixes as $i => $prefix) {
                    $namePrefixSheet->setCellValue('A' . ($i + 1), $prefix);
                }
                $namePrefixSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
                $spreadsheet->setActiveSheetIndex(2);

                $maxRow = 500;
                $genderFormula = '"ชาย,หญิง"';

                $namePrefixValidation = new DataValidation();
                $namePrefixValidation->setType(DataValidation::TYPE_LIST);
                $namePrefixValidation->setShowDropDown(true);
                $namePrefixValidation->setAllowBlank(true);
                $namePrefixValidation->setFormula1('=NamePrefixes!$A$1:$A$' . $namePrefixCount);
                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('A' . $row, clone $namePrefixValidation);
                }

                $genderValidation = new DataValidation();
                $genderValidation->setType(DataValidation::TYPE_LIST);
                $genderValidation->setShowDropDown(true);
                $genderValidation->setAllowBlank(true);
                $genderValidation->setFormula1($genderFormula);
                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('G' . $row, clone $genderValidation);
                }

                $bankValidation = new DataValidation();
                $bankValidation->setType(DataValidation::TYPE_LIST);
                $bankValidation->setShowDropDown(true);
                $bankValidation->setAllowBlank(true);
                $bankValidation->setFormula1('=Banks!$A$1:$A$' . $bankCount);
                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('X' . $row, clone $bankValidation);
                }

                $deductionFormula = '"หักประกันสังคม,หักภาษีหัก ณ ที่จ่าย,หักทั้งคู่,ไม่หัก"';
                $deductionValidation = new DataValidation();
                $deductionValidation->setType(DataValidation::TYPE_LIST);
                $deductionValidation->setShowDropDown(true);
                $deductionValidation->setAllowBlank(true);
                $deductionValidation->setFormula1($deductionFormula);
                for ($row = 2; $row <= $maxRow; $row++) {
                    $sheet->setDataValidation('AB' . $row, clone $deductionValidation);
                }
            },
        ];
    }
}
