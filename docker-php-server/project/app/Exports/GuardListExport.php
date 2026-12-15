<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GuardListExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string|int|float|null>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return 'พนักงานรักษาความปลอดภัย';
    }

    public function array(): array
    {
        return $this->rows;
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
            'รหัสพนักงาน',
            'ประเภทพนักงาน',
            __('Organization'),
            'สถานะการใช้งาน',
            'ชื่อไฟล์เอกสาร',
            'ภาษา',
            __('City'),
            __('State'),
        ];
    }
}
