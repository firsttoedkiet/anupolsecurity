<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class WithdrawMoneyTypedSheet implements FromCollection, WithCustomStartCell, WithEvents, WithHeadings, WithTitle
{
    public function __construct(
        protected Collection $rows,
        protected array $headings,
        protected string $title,
        protected string $headerLine1,
        protected string $headerLine2
    ) {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $lastCol = Coordinate::stringFromColumnIndex(max(1, count($this->headings)));
                $sheet = $event->sheet->getDelegate();
                $sheet->setCellValue('A1', $this->headerLine1);
                $sheet->mergeCells('A1:' . $lastCol . '1');
                $r1 = 'A1:' . $lastCol . '1';
                $sheet->getStyle($r1)->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle($r1)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                $sheet->setCellValue('A2', $this->headerLine2);
                $sheet->mergeCells('A2:' . $lastCol . '2');
                $r2 = 'A2:' . $lastCol . '2';
                $sheet->getStyle($r2)->getFont()->setBold(true)->setSize(11);
                $sheet->getStyle($r2)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
            },
        ];
    }
}
