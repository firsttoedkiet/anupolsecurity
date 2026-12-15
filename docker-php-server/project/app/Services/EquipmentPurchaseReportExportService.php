<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\StockRequisition;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * รายงานการซื้ออุปกรณ์ — แผ่นเดียว
 * หัวคอลัมน์รายการสินค้ามาจาก StockItem ที่ปรากฏในใบเบิกช่วงที่เลือก (ลำดับตามการพบครั้งแรก)
 * คอลัมน์งวด (วันที่ 1 / 16): ใส่ยอดการซื้อของใบเบิกในช่วงครึ่งเดือนนั้น (วันที่ 1–15 → คอลัมน์วันที่ 1, วันที่ 16 ขึ้นไป → คอลัมน์วันที่ 16)
 */
class EquipmentPurchaseReportExportService
{
    private const HEADER_GREEN = 'FFC6E0B4';

    private const HEADER_PEACH = 'FFF8CBAD';

    private const ROW_ALT_BLUE = 'FFDDEBF7';

    /** แถวรวมท้ายตาราง (ส้มอ่อน / amber) */
    private const TOTAL_ROW_FILL = 'FFFFE082';

    private const BASE_COL_COUNT = 5;

    private const SUMMARY_COL_COUNT = 4;

    /**
     * @param  Collection<int, StockRequisition>  $requisitions
     */
    public function buildSpreadsheet(Collection $requisitions, Carbon $from, Carbon $to): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->sheetTitle(__('รายงานการซื้ออุปกรณ์')));
        $this->fillSheet($sheet, $requisitions, $from, $to);

        return $spreadsheet;
    }

    private function sheetTitle(string $title): string
    {
        return mb_substr($title, 0, 31);
    }

    public function suggestFilename(Carbon $from, Carbon $to): string
    {
        return 'equipment-purchase-report_'
            . $from->format('Y-m-d') . '_'
            . $to->format('Y-m-d') . '.xlsx';
    }

    /**
     * StockItem ที่ไม่ซ้ำ เรียงตามลำดับที่ปรากฏในใบเบิก (บรรทัดรายการ)
     *
     * @param  Collection<int, StockRequisition>  $requisitions
     * @return Collection<int, StockItem>
     */
    private function stockItemsFromRequisitions(Collection $requisitions): Collection
    {
        $ordered = collect();
        $seen = [];

        foreach ($requisitions as $req) {
            foreach ($req->items as $line) {
                $item = $line->stockItem;
                if (!$item) {
                    continue;
                }
                $id = $item->id;
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $ordered->push($item);
            }
        }

        return $ordered;
    }

    /**
     * @param  Collection<int, StockRequisition>  $requisitions
     */
    private function fillSheet(Worksheet $sheet, Collection $requisitions, Carbon $from, Carbon $to): void
    {
        $itemColumns = $this->stockItemsFromRequisitions($requisitions);
        $itemCount = $itemColumns->count();
        $idToIndex = [];
        foreach ($itemColumns->values() as $idx => $item) {
            $idToIndex[$item->id] = $idx;
        }

        $installmentLabels = $this->installmentDateLabels($from, $to);
        $installCount = count($installmentLabels);
        $lastCol = self::BASE_COL_COUNT + $itemCount + 1 + $installCount + self::SUMMARY_COL_COUNT;
        $lastLetter = Coordinate::stringFromColumnIndex($lastCol);

        $sheet->setCellValue('A1', __('รายงานการซื้ออุปกรณ์'));
        $sheet->mergeCells('A1:' . $lastLetter . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', $this->periodSubtitle($from, $to));
        $sheet->mergeCells('A2:' . $lastLetter . '2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);

        $headerRow = 4;
        $dataStart = 5;

        $this->writeHeaders($sheet, $headerRow, $lastCol, $itemColumns, $installmentLabels);
        $this->styleHeaderRow($sheet, $headerRow, $lastCol, $itemCount, $installCount);

        $row = $dataStart;
        $no = 1;
        $priceCol = self::BASE_COL_COUNT + $itemCount + 1;
        $installStartCol = $priceCol + 1;
        $summaryStartCol = $installStartCol + $installCount;

        $sumQtyByItem = array_fill(0, $itemCount, 0);
        $sumPrice = 0.0;
        $sumInstall = array_fill(0, $installCount, 0.0);
        $sumTotalDeduction = 0.0;
        $sumRemaining = 0.0;
        $sumDeductible = 0.0;

        foreach ($requisitions as $req) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(1) . $row, $no);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(2) . $row, $this->employeeCode($req));
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(3) . $row, $req->requester_name ?? '');
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(4) . $row, $req->requester_affiliation ?? '');
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(5) . $row, $this->formatBeDate($this->reportDate($req)));

            $qtyByItemCol = array_fill(0, $itemCount, 0);
            foreach ($req->items as $line) {
                $item = $line->stockItem;
                if (!$item || !isset($idToIndex[$item->id])) {
                    continue;
                }
                $idx = $idToIndex[$item->id];
                $qtyByItemCol[$idx] += (int) $line->quantity;
            }

            for ($i = 0; $i < $itemCount; $i++) {
                $c = Coordinate::stringFromColumnIndex(self::BASE_COL_COUNT + 1 + $i);
                $q = $qtyByItemCol[$i];
                $sheet->setCellValue($c . $row, $q > 0 ? $q : '');
                $sumQtyByItem[$i] += $q;
            }

            $totalMoney = $this->requisitionTotalAmount($req);
            $roundedTotal = $totalMoney > 0 ? round($totalMoney, 2) : 0.0;
            $sumPrice += $roundedTotal;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($priceCol) . $row, $totalMoney > 0 ? $roundedTotal : '');
            $sheet->getStyle(Coordinate::stringFromColumnIndex($priceCol) . $row)->getNumberFormat()->setFormatCode('#,##0.00');

            for ($k = 0; $k < $installCount; $k++) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($installStartCol + $k) . $row, '');
            }

            $periodIdx = $this->installmentColumnIndexForReportDate($this->reportDate($req), $from, $to);
            $inPeriod = $periodIdx !== null
                && $periodIdx >= 0
                && $periodIdx < $installCount
                && $roundedTotal > 0;
            $periodPurchase = $inPeriod ? $roundedTotal : 0.0;
            if ($inPeriod) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($installStartCol + $periodIdx) . $row, $periodPurchase);
                $sumInstall[$periodIdx] += $periodPurchase;
            }
            if ($installCount > 0) {
                $sheet->getStyle(
                    Coordinate::stringFromColumnIndex($installStartCol) . $row . ':'
                    . Coordinate::stringFromColumnIndex($installStartCol + $installCount - 1) . $row
                )->getNumberFormat()->setFormatCode('#,##0.00');
            }

            $totalDeduction = $periodPurchase > 0 ? $periodPurchase : '';
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol) . $row, $totalDeduction);
            $rowRemaining = $roundedTotal > 0 ? round($roundedTotal - $periodPurchase, 2) : null;
            if ($roundedTotal > 0) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 1) . $row, $rowRemaining);
            } else {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 1) . $row, '');
            }
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 2) . $row, $totalDeduction);
            $sumTotalDeduction += $periodPurchase;
            $sumRemaining += $rowRemaining ?? 0.0;
            $sumDeductible += $periodPurchase;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 3) . $row, $this->requisitionRemark($req));

            $sheet->getStyle(Coordinate::stringFromColumnIndex($summaryStartCol) . $row . ':' . Coordinate::stringFromColumnIndex($summaryStartCol + 2) . $row)
                ->getNumberFormat()->setFormatCode('#,##0.00');

            if ($no % 2 === 0) {
                $sheet->getStyle('A' . $row . ':' . $lastLetter . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::ROW_ALT_BLUE);
            }

            $no++;
            $row++;
        }

        $dataEndRow = $row - 1;
        $tableEndRow = max($headerRow, $dataEndRow);
        if ($dataEndRow >= $dataStart) {
            $footerRow = $dataEndRow + 1;
            $this->writeTotalFooterRow(
                $sheet,
                $footerRow,
                $lastCol,
                $itemCount,
                $sumQtyByItem,
                $sumPrice,
                $priceCol,
                $installStartCol,
                $installCount,
                $sumInstall,
                $summaryStartCol,
                $sumTotalDeduction,
                $sumRemaining,
                $sumDeductible
            );
            $tableEndRow = $footerRow;
        }

        $sheet->getStyle('A' . $headerRow . ':' . $lastLetter . $tableEndRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A' . $dataStart . ':' . $lastLetter . $tableEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        if ($dataEndRow >= $dataStart) {
            $sheet->getStyle('B' . $dataStart . ':D' . $dataEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle(Coordinate::stringFromColumnIndex($summaryStartCol + 3) . $dataStart . ':' . Coordinate::stringFromColumnIndex($summaryStartCol + 3) . $dataEndRow)
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        }

        $freezeCol = Coordinate::stringFromColumnIndex(min(6, $lastCol));
        $sheet->freezePane($freezeCol . $dataStart);
        $this->applyColumnWidths($sheet, $lastCol, $priceCol, $summaryStartCol);
    }

    /**
     * แถวรวมท้ายตาราง (พื้นหลังสีส้มอ่อน)
     *
     * @param  array<int, int>  $sumQtyByItem
     * @param  array<int, float>  $sumInstall
     */
    private function writeTotalFooterRow(
        Worksheet $sheet,
        int $footerRow,
        int $lastCol,
        int $itemCount,
        array $sumQtyByItem,
        float $sumPrice,
        int $priceCol,
        int $installStartCol,
        int $installCount,
        array $sumInstall,
        int $summaryStartCol,
        float $sumTotalDeduction,
        float $sumRemaining,
        float $sumDeductible
    ): void {
        $lastLetter = Coordinate::stringFromColumnIndex($lastCol);

        $sheet->setCellValue('A' . $footerRow, __('รวม'));
        $sheet->getStyle('A' . $footerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        for ($i = 0; $i < $itemCount; $i++) {
            $c = Coordinate::stringFromColumnIndex(self::BASE_COL_COUNT + 1 + $i) . $footerRow;
            $v = $sumQtyByItem[$i];
            $sheet->setCellValue($c, $v > 0 ? $v : '-');
        }

        $priceCell = Coordinate::stringFromColumnIndex($priceCol) . $footerRow;
        $sheet->setCellValue($priceCell, $sumPrice > 0 ? round($sumPrice, 2) : '-');
        $sheet->getStyle($priceCell)->getNumberFormat()->setFormatCode('#,##0.00');

        for ($k = 0; $k < $installCount; $k++) {
            $c = Coordinate::stringFromColumnIndex($installStartCol + $k) . $footerRow;
            $v = $sumInstall[$k];
            $sheet->setCellValue($c, $v > 0 ? round($v, 2) : '-');
            $sheet->getStyle($c)->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol) . $footerRow, $sumTotalDeduction > 0 ? round($sumTotalDeduction, 2) : '-');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 1) . $footerRow, round($sumRemaining, 2));
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 2) . $footerRow, $sumDeductible > 0 ? round($sumDeductible, 2) : '-');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStartCol + 3) . $footerRow, '');

        $sheet->getStyle(
            Coordinate::stringFromColumnIndex($summaryStartCol) . $footerRow . ':'
            . Coordinate::stringFromColumnIndex($summaryStartCol + 2) . $footerRow
        )->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle('A' . $footerRow . ':' . $lastLetter . $footerRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::TOTAL_ROW_FILL);
        $sheet->getStyle('A' . $footerRow . ':' . $lastLetter . $footerRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $footerRow . ':' . $lastLetter . $footerRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getStyle('A' . $footerRow . ':' . $lastLetter . $footerRow)->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
    }

    /**
     * @param  Collection<int, StockItem>  $itemColumns
     * @param  array<int, string>  $installmentLabels
     */
    private function writeHeaders(Worksheet $sheet, int $headerRow, int $lastCol, Collection $itemColumns, array $installmentLabels): void
    {
        $labels = [
            __('ที่'),
            __('รหัสพนักงาน'),
            __('ผู้เบิก'),
            __('หน่วยงาน'),
            __('วันที่เบิกชุด'),
        ];
        foreach ($labels as $i => $text) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(1 + $i) . $headerRow, $text);
        }

        foreach ($itemColumns->values() as $i => $item) {
            $sheet->setCellValue(
                Coordinate::stringFromColumnIndex(self::BASE_COL_COUNT + 1 + $i) . $headerRow,
                $this->stockItemColumnLabel($item)
            );
        }

        $itemCount = $itemColumns->count();
        $priceCol = self::BASE_COL_COUNT + $itemCount + 1;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($priceCol) . $headerRow, __('ราคา'));

        $installStart = $priceCol + 1;
        foreach ($installmentLabels as $k => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($installStart + $k) . $headerRow, $label);
        }

        $summaryStart = $installStart + count($installmentLabels);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStart) . $headerRow, __('รวมหัก'));
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStart + 1) . $headerRow, __('คงเหลือ'));
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStart + 2) . $headerRow, __('หักได้'));
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($summaryStart + 3) . $headerRow, __('หมายเหตุ'));

        $sheet->getStyle('A' . $headerRow . ':' . Coordinate::stringFromColumnIndex($lastCol) . $headerRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $headerRow . ':' . Coordinate::stringFromColumnIndex($lastCol) . $headerRow)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }

    private function stockItemColumnLabel(StockItem $item): string
    {
        $name = trim((string) ($item->name ?? ''));
        $size = trim((string) ($item->size ?? ''));
        $base = $name . ($size !== '' ? ' (' . $size . ')' : '');
        $code = trim((string) ($item->equipment_code ?? ''));

        return $code !== '' ? $base . ' [' . $code . ']' : $base;
    }

    private function styleHeaderRow(Worksheet $sheet, int $headerRow, int $lastCol, int $itemCount, int $installCount): void
    {
        $priceCol = self::BASE_COL_COUNT + $itemCount + 1;
        $installStart = $priceCol + 1;
        $summaryStart = $installStart + $installCount;
        $itemEnd = 5 + $itemCount;

        $green = function (int $c1, int $c2) use ($sheet, $headerRow) {
            $L1 = Coordinate::stringFromColumnIndex($c1);
            $L2 = Coordinate::stringFromColumnIndex($c2);
            $sheet->getStyle($L1 . $headerRow . ':' . $L2 . $headerRow)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_GREEN);
        };
        $peach = function (int $c1, int $c2) use ($sheet, $headerRow) {
            $L1 = Coordinate::stringFromColumnIndex($c1);
            $L2 = Coordinate::stringFromColumnIndex($c2);
            $sheet->getStyle($L1 . $headerRow . ':' . $L2 . $headerRow)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_PEACH);
        };

        $green(1, 5);
        if ($itemCount > 0) {
            $peachEnd = min(10, $itemEnd);
            $peach(6, $peachEnd);
            if ($priceCol > $peachEnd) {
                $green($peachEnd + 1, $priceCol);
            }
        } else {
            $green(6, $priceCol);
        }
        if ($installCount > 0) {
            $peach($installStart, $installStart + $installCount - 1);
        }
        $green($summaryStart, $lastCol);
    }

    /**
     * งวดหัก: วันที่ 1 และ 16 ของทุกเดือนที่อยู่ในช่วงเดือนของวันที่เริ่ม–สิ้นสุดรายงาน
     * รูปแบบหัวคอลัมน์: DD/MM/พ.ศ. (เช่น 01/03/2569)
     *
     * @return array<int, string>
     */
    private function installmentDateLabels(Carbon $from, Carbon $to): array
    {
        $startMonth = $from->copy()->startOfMonth();
        $endMonth = $to->copy()->startOfMonth();
        if ($startMonth->gt($endMonth)) {
            $tmp = $startMonth;
            $startMonth = $endMonth;
            $endMonth = $tmp;
        }

        $out = [];
        $cursor = $startMonth->copy();
        while ($cursor->lte($endMonth)) {
            $out[] = $this->formatInstallmentHeaderDate($cursor->copy()->day(1));
            $out[] = $this->formatInstallmentHeaderDate($cursor->copy()->day(16));
            $cursor->addMonth();
        }

        return $out;
    }

    private function formatInstallmentHeaderDate(Carbon $d): string
    {
        $be = (int) $d->format('Y') + 543;

        return sprintf('%02d/%02d/%04d', $d->day, $d->month, $be);
    }

    /**
     * คอลัมน์งวด (0-based ตามลำดับหัวตาราง): วันที่ 1–15 → คอลัมน์วันที่ 1 ของเดือนนั้น, วันที่ 16 ขึ้นไป → คอลัมน์วันที่ 16
     */
    private function installmentColumnIndexForReportDate(Carbon $reportDate, Carbon $rangeFrom, Carbon $rangeTo): ?int
    {
        $startMonth = $rangeFrom->copy()->startOfMonth();
        $endMonth = $rangeTo->copy()->startOfMonth();
        if ($startMonth->gt($endMonth)) {
            $tmp = $startMonth;
            $startMonth = $endMonth;
            $endMonth = $tmp;
        }

        $reqMonth = $reportDate->copy()->startOfMonth();
        if ($reqMonth->lt($startMonth) || $reqMonth->gt($endMonth)) {
            return null;
        }

        $monthsOffset = ($reqMonth->year - $startMonth->year) * 12 + ($reqMonth->month - $startMonth->month);
        $half = $reportDate->day <= 15 ? 0 : 1;

        return $monthsOffset * 2 + $half;
    }

    private function applyColumnWidths(Worksheet $sheet, int $lastCol, int $priceCol, int $summaryStartCol): void
    {
        $remarkCol = $summaryStartCol + 3;
        foreach (range(1, $lastCol) as $idx) {
            $w = 10;
            if ($idx === 1) {
                $w = 5;
            } elseif ($idx >= 2 && $idx <= 5) {
                $w = $idx === 3 ? 22 : 15;
            } elseif ($idx >= 6 && $idx < $priceCol) {
                $w = 14;
            } elseif ($idx === $priceCol) {
                $w = 12;
            } elseif ($idx > $priceCol && $idx < $summaryStartCol) {
                $w = 12;
            } elseif ($idx === $remarkCol) {
                $w = 28;
            }
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($idx))->setWidth($w);
        }
    }

    private function periodSubtitle(Carbon $from, Carbon $to): string
    {
        return __('ช่วงวันที่') . ' '
            . $this->formatBeDate($from) . ' — ' . $this->formatBeDate($to)
            . ' | ' . __('ข้อมูลจากใบเบิกพัสดุ');
    }

    private function reportDate(StockRequisition $req): Carbon
    {
        if ($req->disbursed_at) {
            return Carbon::parse($req->disbursed_at);
        }

        return Carbon::parse($req->created_at);
    }

    private function employeeCode(StockRequisition $req): string
    {
        $user = $req->requester;
        if ($user && $user->guards && !empty($user->guards->guard_id)) {
            return (string) $user->guards->guard_id;
        }

        return '';
    }

    private function requisitionTotalAmount(StockRequisition $req): float
    {
        return (float) $req->items->sum(fn ($i) => (float) $i->quantity * (float) $i->unit_price);
    }

    private function requisitionRemark(StockRequisition $req): string
    {
        if (($req->purpose ?? '') === 'other' && !empty($req->purpose_other)) {
            return (string) $req->purpose_other;
        }

        return StockRequisition::$purposes[$req->purpose ?? ''] ?? '';
    }

    private function formatBeDate(Carbon $d): string
    {
        $be = (int) $d->format('Y') + 543;

        return sprintf('%04d-%02d-%02d', $be, $d->month, $d->day);
    }
}
