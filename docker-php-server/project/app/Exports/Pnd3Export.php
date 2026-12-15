<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class Pnd3Export implements FromCollection, WithHeadings
{
    public function __construct(
        protected Collection $rows
    ) {
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn ($row) => [
            $row['seq'],
            $row['tax_id'],
            $row['branch'],
            $row['name_prefix'],
            $row['first_name'],
            $row['middle_name'],
            $row['last_name'],
            $row['address_no'],
            $row['address_moo'],
            $row['address_soi'],
            $row['address_road'],
            $row['subdistrict'],
            $row['district'],
            $row['province'],
            $row['zip_code'],
            $row['payment_date'],
            $row['income_type'],
            $row['tax_rate_4_2'],
            $row['tax_rate_15_2'],
            $row['withheld_amount'],
            $row['condition'],
        ]);
    }

    public function headings(): array
    {
        return [
            'ลำดับที่',
            'เลขประจำตัวผู้เสียภาษีอากร (ผู้มีเงินได้)',
            'สาขาที่',
            'คำนำหน้าชื่อ',
            'ชื่อ (100)',
            'ชื่อกลาง (100)',
            'ชื่อสกุล (100)',
            'เลขที่',
            'หมู่ที่',
            'ซอย',
            'ถนน',
            'ตำบล',
            'อำเภอ',
            'จังหวัด',
            'รหัสไปรษณีย์',
            'วันเดือนปีที่จ่าย',
            'ประเภทเงินได้ (200)',
            'อัตราภาษี (4 2)',
            'อัตราภาษี (15 2)',
            'จำนวนเงินที่หัก (15 2)',
            'เงื่อนไข',
        ];
    }
}
