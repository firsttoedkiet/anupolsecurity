<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

class MarketingAnnualSummaryMonthlySheet implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStrictNullComparison, WithTitle
{
    /** @param  Collection<int, array<string, mixed>>  $monthly แถวสุดท้ายเป็นยอดรวมทั้งปี */
    public function __construct(private Collection $monthly)
    {
    }

    public function title(): string
    {
        return 'สรุปรายเดือน';
    }

    public function collection(): Collection
    {
        return $this->monthly->map(fn (array $row) => [
            $row['label'], $row['total'], $row['won'], $row['lost'], $row['in_progress'],
            $row['win_rate'], $row['won_value'], $row['lost_value'],
        ]);
    }

    public function headings(): array
    {
        return ['เดือนที่เสนอราคา', 'จำนวนเสนอราคาทั้งหมด', 'ทำสัญญาสำเร็จ (ราย)', 'ไม่สำเร็จ (ราย)', 'รอดำเนินการ (ราย)', 'อัตราสำเร็จ (%)', 'มูลค่าสำเร็จ (บาท)', 'มูลค่าไม่สำเร็จ (บาท)'];
    }

    public function columnFormats(): array
    {
        return ['F' => '0.0', 'G' => '#,##0.00', 'H' => '#,##0.00'];
    }
}
