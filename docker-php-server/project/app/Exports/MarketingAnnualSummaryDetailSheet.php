<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

class MarketingAnnualSummaryDetailSheet implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStrictNullComparison, WithTitle
{
    private int $no = 0;

    /** @param  Collection<int, array<string, mixed>>  $rows */
    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'รายละเอียดลูกค้า';
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return ['ลำดับ', 'เลขที่ใบเสนอราคา', 'ชื่อลูกค้า/หน่วยงาน', 'ผู้ติดต่อ', 'เดือนที่เสนอราคา', 'วันที่เสนอราคา', 'ช่วงเวลาจัดงาน', 'ผลลัพธ์', 'เลขที่สัญญา', 'มูลค่าสุทธิ (บาท)', 'เหตุผลที่ไม่สำเร็จ/หมายเหตุ', 'รอบแจ้งเตือนปีถัดไป'];
    }

    /** @param  array<string, mixed>  $row */
    public function map($row): array
    {
        $values = [
            ++$this->no, $row['number'], $row['customer'], $row['contact'], $row['month_label'], $row['date_label'], $row['event_label'],
            $row['outcome_label'], $row['contract_no'], $row['value'], $row['reason'], $row['reminder_label'],
        ];

        // ข้อความที่ขึ้นต้นด้วยเครื่องหมายสูตร Excel จะถูกรันเป็นสูตร จึงนำหน้าด้วย '
        return array_map(fn ($value) => is_string($value) && preg_match('/^[=+\-@].+/u', $value) ? "'" . $value : $value, $values);
    }

    public function columnFormats(): array
    {
        return ['J' => '#,##0.00'];
    }
}
