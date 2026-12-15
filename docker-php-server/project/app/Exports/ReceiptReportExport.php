<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ReceiptReportExport implements FromCollection, WithHeadings, WithCustomStartCell, WithEvents
{
    public function __construct(
        protected Collection $rows,
        protected object $totals,
        protected string $title
    ) {
    }

    public function collection(): Collection
    {
        $data = $this->rows->map(function ($row) {
            return [
                $row->no ?? '',
                $row->bill_no ?? '-',
                $row->receipt ?? '-',
                $row->bill_status ?? '-',
                $row->transfer_date ?? '-',
                $row->payment_status ?? '-',
                $row->payment_received_date ?? '-',
                $row->department ?? '-',
                is_numeric($row->guard ?? null) ? $row->guard : '-',
                is_numeric($row->labor_cost ?? null) ? number_format((float) $row->labor_cost, 2) : '-',
                is_numeric($row->full_amount ?? null) ? number_format((float) $row->full_amount, 2) : '-',
                is_numeric($row->deduction ?? null) ? number_format((float) $row->deduction, 2) : '-',
                is_numeric($row->income ?? null) ? number_format((float) $row->income, 2) : '-',
                is_numeric($row->tax_7 ?? null) ? number_format((float) $row->tax_7, 2) : '-',
                is_numeric($row->total ?? null) ? number_format((float) $row->total, 2) : '-',
                is_numeric($row->deduction_3 ?? null) ? number_format((float) $row->deduction_3, 2) : '-',
                is_numeric($row->net_receive ?? null) ? number_format((float) $row->net_receive, 2) : '-',
                is_numeric($row->actual_received_amount ?? null) ? number_format((float) $row->actual_received_amount, 2) : '-',
                is_numeric($row->fee ?? null) ? number_format((float) $row->fee, 2) : '-',
                $row->remark ?? '-',
                $row->follow_up_status ?? '-',
            ];
        });

        $t = $this->totals;
        $data->push([
            '', '', '', '', '', '', 'รายได้', '',
            $t->guard ?? 0,
            number_format((float) ($t->labor_cost ?? 0), 2),
            number_format((float) ($t->full_amount ?? 0), 2),
            number_format((float) ($t->deduction ?? 0), 2),
            number_format((float) ($t->income ?? 0), 2),
            number_format((float) ($t->tax_7 ?? 0), 2),
            number_format((float) ($t->total ?? 0), 2),
            number_format((float) ($t->deduction_3 ?? 0), 2),
            number_format((float) ($t->net_receive ?? 0), 2),
            number_format((float) ($t->actual_received_amount ?? 0), 2),
            number_format((float) ($t->fee ?? 0), 2),
            '',
            '',
        ]);

        return $data;
    }

    public function headings(): array
    {
        return [
            'ลำดับ',
            'เลขที่บิล',
            'ใบเสร็จ',
            'วางบิล',
            '(วันที่โอน)',
            'รับเงิน',
            'รับเงินวันที่',
            'หน่วยงาน',
            'รปภ.',
            'ค่าแรง',
            'ยอดเต็ม',
            'หัก',
            'รายรับ',
            'ภาษี 7 %',
            'รวม',
            'หัก 3%',
            'รับสุทธิ',
            'ยอดเงินรับจริง',
            'ค่าธรรมเนียม',
            'หมายเหตุ',
            'สถานะการติดตาม',
        ];
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setCellValue('A1', $this->title);
                $sheet->mergeCells('A1:U1');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $lastRow = 4 + $this->rows->count();
                if ($this->rows->isNotEmpty()) {
                    $summaryRange = 'A' . $lastRow . ':U' . $lastRow;
                    $sheet->getStyle($summaryRange)->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFD4EDDA');
                    $sheet->getStyle($summaryRange)->getFont()->setBold(true);
                }
            },
        ];
    }
}
