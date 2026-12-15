<?php

namespace App\Exports;

use App\Services\GuardPayrollIndexExportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class GuardPayrollIndexExport implements FromCollection, WithCustomStartCell, WithEvents, WithHeadings
{
    private const HEADER_ROW = 3;

    /** คอลัมน์ที่มีพื้นหลังตามแบบฟอร์ม (1-based) */
    private const COL_GROSS_8H = 10;

    private const COL_OT_PAY = 11;

    private const COL_POSITION = 12;

    private const COL_ADMIN = 13;

    private const COL_SUM_INCOME = 17;

    /** หัวข้อตัวอักษรสีแดง */
    private const RED_HEADER_COLS = [22, 27, 28];

    public function __construct(
        protected Collection $rows,
        protected array $totals,
        protected string $titleLine,
        protected string $filterLine,
    ) {
    }

    public function collection(): Collection
    {
        $data = $this->rows->map(fn (array $row) => $row);

        if ($this->rows->isNotEmpty()) {
            $data->push($this->buildTotalsRow());
        }

        return $data;
    }

    public function headings(): array
    {
        return GuardPayrollIndexExportService::HEADINGS;
    }

    public function startCell(): string
    {
        return 'A'.self::HEADER_ROW;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $colCount = count(GuardPayrollIndexExportService::HEADINGS);
                $lastCol = Coordinate::stringFromColumnIndex($colCount);

                $sheet->setCellValue('A1', $this->titleLine);
                $sheet->mergeCells('A1:'.$lastCol.'1');
                $sheet->getStyle('A1:'.$lastCol.'1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1:'.$lastCol.'1')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue('A2', $this->filterLine);
                $sheet->mergeCells('A2:'.$lastCol.'2');
                $sheet->getStyle('A2:'.$lastCol.'2')->getFont()->setBold(true)->setSize(11);
                $sheet->getStyle('A2:'.$lastCol.'2')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setWrapText(true);

                $headerRange = 'A'.self::HEADER_ROW.':'.$lastCol.self::HEADER_ROW;
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                foreach (self::RED_HEADER_COLS as $colIndex) {
                    $cell = Coordinate::stringFromColumnIndex($colIndex).self::HEADER_ROW;
                    $sheet->getStyle($cell)->getFont()->getColor()->setARGB('FFFF0000');
                }

                $this->applyHeaderBackgrounds($sheet, $lastCol);

                $firstDataRow = self::HEADER_ROW + 1;
                $lastDataRow = self::HEADER_ROW + $this->rows->count();
                if ($this->rows->isNotEmpty()) {
                    $sheet->setAutoFilter('A'.self::HEADER_ROW.':'.$lastCol.$lastDataRow);

                    $numRange = 'D'.$firstDataRow.':'.$lastCol.$lastDataRow;
                    $sheet->getStyle($numRange)->getNumberFormat()->setFormatCode('#,##0.00');

                    $summaryRow = $lastDataRow + 1;
                    $sheet->getStyle('A'.$summaryRow.':'.$lastCol.$summaryRow)->getFont()->setBold(true);
                    $sheet->getStyle('A'.$summaryRow.':'.$lastCol.$summaryRow)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFE2E3E5');
                }

                for ($c = 1; $c <= $colCount; $c++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
                }
            },
        ];
    }

    private function applyHeaderBackgrounds(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $lastCol): void
    {
        $row = (string) self::HEADER_ROW;
        $fills = [
            self::COL_GROSS_8H => 'FFC6EFCE',
            self::COL_OT_PAY => 'FFFCE4D6',
            self::COL_POSITION => 'FFFFFFCC',
            self::COL_ADMIN => 'FFFFFFCC',
            self::COL_SUM_INCOME => 'FFBDD7EE',
        ];
        foreach ($fills as $col => $color) {
            $cell = Coordinate::stringFromColumnIndex($col).$row;
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB($color);
        }
        foreach ($fills as $col => $color) {
            $cell = Coordinate::stringFromColumnIndex($col).$row;
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB($color);
        }
    }

    /**
     * @return array<int, float|int|string>
     */
    private function buildTotalsRow(): array
    {
        $t = $this->totals;

        return [
            '',
            '',
            __('Total amount'),
            '',
            '',
            '',
            round($t['work_days'], 2),
            round($t['overtime_labor'], 2),
            round($t['total_labor'], 2),
            round($t['gross_8h'], 2),
            round($t['ot_pay'], 2),
            round($t['position'], 2),
            round($t['admin'], 2),
            round($t['ot_hours'], 2),
            round($t['ot_pay'], 2),
            round($t['holiday'], 2),
            round($t['sum_income'], 2),
            round($t['social_security'], 2),
            round($t['tax'], 2),
            round($t['background_check'], 2),
            round($t['card_fee'], 2),
            round($t['student_loan'], 2),
            round($t['advance_withdraw'], 2),
            round($t['uniform'], 2),
            round($t['housing'], 2),
            round($t['company_rule'], 2),
            round($t['emergency_withdraw'], 2),
            round($t['bank_fee'], 2),
            round($t['mobile_fee'], 2),
            round($t['deduction_7'], 2),
            round($t['deduction_12'], 2),
            round($t['others'], 2),
            round($t['sum_deduction'], 2),
            round($t['net_pay'], 2),
        ];
    }
}
