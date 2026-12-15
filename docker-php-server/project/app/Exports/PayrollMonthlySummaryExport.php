<?php

namespace App\Exports;

use App\Services\PayrollMonthlySummaryExportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PayrollMonthlySummaryExport implements FromCollection, WithCustomStartCell, WithEvents, WithHeadings
{
    private const HEADER_ROW = 3;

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
        return PayrollMonthlySummaryExportService::HEADINGS;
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
                $colCount = count(PayrollMonthlySummaryExportService::HEADINGS);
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

                $firstDataRow = self::HEADER_ROW + 1;
                $lastDataRow = self::HEADER_ROW + $this->rows->count();
                if ($this->rows->isNotEmpty()) {
                    $sheet->setAutoFilter('A'.self::HEADER_ROW.':'.$lastCol.$lastDataRow);

                    $numRange = 'H'.$firstDataRow.':N'.$lastDataRow;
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
            '',
            round($t['gross'] ?? 0, 2),
            round($t['ot'] ?? 0, 2),
            round($t['sum_income'] ?? 0, 2),
            round($t['social_security'] ?? 0, 2),
            round($t['tax'] ?? 0, 2),
            round($t['sum_ded'] ?? 0, 2),
            round($t['net_pay'] ?? 0, 2),
            '',
        ];
    }
}
