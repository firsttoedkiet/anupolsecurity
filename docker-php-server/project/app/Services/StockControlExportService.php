<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\StockMovement;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * สร้างไฟล์ Excel ทะเบียนคุมสต๊อกตามรูปแบบรายงานรายเดือน (รับเข้าแยกวันที่ / เบิกแยกวันในเดือน)
 */
class StockControlExportService
{
    private const RETURN_NOTE_MARKERS = ['คืน', 'รับคืน'];

    public function buildSpreadsheet(
        int $parentId,
        ?int $warehouseId,
        int $year,
        int $month,
        string $warehouseScopeLabel
    ): Spreadsheet {
        $tz = config('app.timezone', 'Asia/Bangkok');
        $monthStart = Carbon::createFromDate($year, $month, 1, $tz)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = (int) $monthEnd->day;

        $allWarehouses = $warehouseId === null;

        $itemsQuery = StockItem::query()
            ->with(['category', 'warehouse'])
            ->where('parent_id', $parentId);
        if ($warehouseId !== null) {
            $itemsQuery->where('warehouse_id', $warehouseId);
        }
        $items = $itemsQuery
            ->orderBy('warehouse_id')
            ->orderBy('name')
            ->orderBy('size')
            ->get();

        $itemIds = $items->pluck('id')->all();

        $monthMovements = collect();
        if ($itemIds !== []) {
            $monthMovements = StockMovement::query()
                ->where('parent_id', $parentId)
                ->where(function ($q) use ($itemIds) {
                    $q->whereIn('stock_item_id', $itemIds)
                        ->orWhereIn('to_stock_item_id', $itemIds);
                })
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->orderBy('created_at')
                ->get();
        }

        $receiveDates = $this->collectReceiveColumnDates($monthMovements, $itemIds);
        $receiveColCount = max(1, count($receiveDates));
        $receiveDateKeys = array_values($receiveDates);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('ทะเบียนคุมสต๊อก'));

        $lastColIndex = $this->computeLastColumnIndex($receiveColCount, $daysInMonth);
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

        $title = __('ทะเบียนคุมสต๊อก ชุดและอุปกรณ์');
        $subtitle = __('Stock ชุดเครื่องแบบ+อุปกรณ์ประกอบเครื่องแบบ (รปภ.) ประจำเดือน :month พ.ศ. :be', [
            'month' => $this->thaiMonthName($month),
            'be' => (string) ($year + 543),
        ]);

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:' . $lastColLetter . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $subtitleFull = $subtitle . "\n" . __('คลัง') . ': ' . $warehouseScopeLabel;
        $sheet->setCellValue('A2', $subtitleFull);
        $sheet->mergeCells('A2:' . $lastColLetter . '2');
        $sheet->getStyle('A2')->getFont()->setSize(11);
        $sheet->getStyle('A2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $layout = $this->buildColumnLayout($receiveColCount, $daysInMonth);

        $this->writeHeaderRow4($sheet, $layout, $receiveDateKeys, $daysInMonth, $monthStart, $tz);

        $sheet->mergeCells('A3:A4');
        $sheet->setCellValue('A3', __('ลำดับที่'));
        $sheet->mergeCells('B3:B4');
        $sheet->setCellValue('B3', __('รายการสินค้า'));
        $sheet->mergeCells('C3:C4');
        $sheet->setCellValue('C3', __('ยอดยกมา') . "\n" . __('Stock เดิม'));
        $sheet->getStyle('C3')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $receiveStart = $layout['receiveStart'];
        $receiveEnd = $layout['receiveEnd'];
        $receiveStartL = Coordinate::stringFromColumnIndex($receiveStart);
        $receiveEndL = Coordinate::stringFromColumnIndex($receiveEnd);
        if ($receiveStart < $receiveEnd) {
            $sheet->mergeCells($receiveStartL . '3:' . $receiveEndL . '3');
        }
        $sheet->setCellValue($receiveStartL . '3', __('รับเข้า'));
        $sheet->getStyle($receiveStartL . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $issueStart = $layout['issueStart'];
        $issueEnd = $layout['issueEnd'];
        $issueStartL = Coordinate::stringFromColumnIndex($issueStart);
        $issueEndL = Coordinate::stringFromColumnIndex($issueEnd);
        if ($issueStart < $issueEnd) {
            $sheet->mergeCells($issueStartL . '3:' . $issueEndL . '3');
        }
        $sheet->setCellValue($issueStartL . '3', __('วันที่เบิก'));
        $sheet->getStyle($issueStartL . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $mergeSingle = [
            $layout['returnCol'] => __('รับคืน'),
            $layout['totalInCol'] => __('รวม'),
            $layout['totalIssueCol'] => __('รวมเบิก'),
            $layout['balanceCol'] => __('ยอดคงเหลือ'),
            $layout['remarkCol'] => __('หมายเหตุ'),
        ];
        foreach ($mergeSingle as $colIdx => $label) {
            $letter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->mergeCells($letter . '3:' . $letter . '4');
            $sheet->setCellValue($letter . '3', $label);
        }

        $headerRange = 'A3:' . $lastColLetter . '4';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $row = 5;
        $seq = 1;
        $totals = $this->initializeTotals($layout, $receiveDateKeys, $daysInMonth);

        foreach ($items as $item) {
            $metrics = $this->computeItemMetrics(
                $item,
                $monthMovements,
                $monthStart,
                $monthEnd,
                $receiveDateKeys,
                $daysInMonth,
                $tz
            );

            $sheet->setCellValue(Coordinate::stringFromColumnIndex(1) . $row, $seq);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(2) . $row, $this->formatItemLabel($item, $allWarehouses));
            $sheet->setCellValue(Coordinate::stringFromColumnIndex(3) . $row, $metrics['opening']);

            $c = $layout['receiveStart'];
            foreach ($receiveDateKeys as $dateKey) {
                $v = $metrics['receiveByDate'][$dateKey] ?? 0;
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $row, $v > 0 ? $v : '');
                $totals['receiveByDate'][$dateKey] = ($totals['receiveByDate'][$dateKey] ?? 0) + $v;
                $c++;
            }
            if ($receiveDateKeys === []) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $row, '');
            }

            $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['returnCol']) . $row, $metrics['returnQty'] > 0 ? $metrics['returnQty'] : '');
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['totalInCol']) . $row, $metrics['totalIn']);
            $totals['return'] += $metrics['returnQty'];
            $totals['totalIn'] += $metrics['totalIn'];

            $c = $layout['issueStart'];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $v = $metrics['issueByDay'][$d] ?? 0;
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $row, $v > 0 ? $v : '');
                $totals['issueByDay'][$d] = ($totals['issueByDay'][$d] ?? 0) + $v;
                $c++;
            }

            $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['totalIssueCol']) . $row, $metrics['totalIssued']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['balanceCol']) . $row, $metrics['balance']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['remarkCol']) . $row, '');

            $totals['opening'] += $metrics['opening'];
            $totals['totalIssued'] += $metrics['totalIssued'];
            $totals['balance'] += $metrics['balance'];

            if ($seq % 2 === 0) {
                $sheet->getStyle('A' . $row . ':' . $lastColLetter . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE6F2FF');
            }

            $seq++;
            $row++;
        }

        $sumRow = $row;
        $sheet->setCellValue('A' . $sumRow, __('ยอดรวม'));
        $sheet->mergeCells('A' . $sumRow . ':B' . $sumRow);
        $sheet->setCellValue('C' . $sumRow, $totals['opening']);

        $c = $layout['receiveStart'];
        foreach ($receiveDateKeys as $dateKey) {
            $v = $totals['receiveByDate'][$dateKey] ?? 0;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $sumRow, $v > 0 ? $v : '');
            $c++;
        }
        if ($receiveDateKeys === []) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $sumRow, '');
        }

        $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['returnCol']) . $sumRow, $totals['return'] > 0 ? $totals['return'] : '');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['totalInCol']) . $sumRow, $totals['totalIn']);

        $c = $layout['issueStart'];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $v = $totals['issueByDay'][$d] ?? 0;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $sumRow, $v > 0 ? $v : '');
            $c++;
        }

        $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['totalIssueCol']) . $sumRow, $totals['totalIssued']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['balanceCol']) . $sumRow, $totals['balance']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($layout['remarkCol']) . $sumRow, '');

        $sheet->getStyle('A' . $sumRow . ':' . $lastColLetter . $sumRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $sumRow . ':' . $lastColLetter . $sumRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD4EDDA');

        $dataStart = 5;
        $sheet->getStyle('A' . $dataStart . ':' . $lastColLetter . $sumRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('D' . $dataStart . ':' . $lastColLetter . $sumRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->freezePane('C' . $dataStart);

        foreach (range(1, $lastColIndex) as $idx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($idx))->setWidth($idx <= 2 ? 18 : 10);
        }
        if ($allWarehouses) {
            $sheet->getColumnDimension('B')->setWidth(32);
        }

        return $spreadsheet;
    }

    public function suggestFilename(int $year, int $month, string $warehouseScopeLabel): string
    {
        $safe = preg_replace('/[^\p{L}\p{N}\-_]+/u', '_', $warehouseScopeLabel) ?: 'warehouse';
        return 'stock-control_' . $year . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '_' . $safe . '.xlsx';
    }

    private function computeLastColumnIndex(int $receiveColCount, int $daysInMonth): int
    {
        // A,B,C + receive + return + totalIn + issueDays + totalIssue + balance + remark
        return 3 + $receiveColCount + 1 + 1 + $daysInMonth + 1 + 1 + 1;
    }

    /**
     * @return array<int, string> sorted Y-m-d
     */
    private function collectReceiveColumnDates($monthMovements, array $itemIds): array
    {
        $set = [];
        foreach ($monthMovements as $m) {
            if (!$this->movementAffectsItems($m, $itemIds)) {
                continue;
            }
            if ($m->type === 'receive' && $this->isReturnReceive($m)) {
                continue;
            }
            if ($m->type === 'receive' || ($m->type === 'transfer' && $m->to_stock_item_id && in_array((int) $m->to_stock_item_id, $itemIds, true))) {
                $key = $m->created_at->format('Y-m-d');
                $set[$key] = true;
            }
        }
        $keys = array_keys($set);
        sort($keys);

        return $keys;
    }

    private function movementAffectsItems(StockMovement $m, array $itemIds): bool
    {
        $sid = (int) $m->stock_item_id;
        $tid = $m->to_stock_item_id ? (int) $m->to_stock_item_id : null;
        return in_array($sid, $itemIds, true) || ($tid !== null && in_array($tid, $itemIds, true));
    }

    private function isReturnReceive(StockMovement $m): bool
    {
        if ($m->type !== 'receive' || $m->note === null || $m->note === '') {
            return false;
        }
        foreach (self::RETURN_NOTE_MARKERS as $marker) {
            if (mb_stripos($m->note, $marker) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function computeItemMetrics(
        StockItem $item,
        $monthMovements,
        Carbon $monthStart,
        Carbon $monthEnd,
        array $receiveDateKeys,
        int $daysInMonth,
        string $tz
    ): array {
        $id = (int) $item->id;
        $monthNet = 0;
        $receiveByDate = array_fill_keys($receiveDateKeys, 0);
        $returnQty = 0;
        $issueByDay = array_fill(1, $daysInMonth, 0);

        foreach ($monthMovements as $m) {
            if ($m->type === 'receive' && (int) $m->stock_item_id === $id) {
                $dateKey = $m->created_at->timezone($tz)->format('Y-m-d');
                if ($this->isReturnReceive($m)) {
                    $returnQty += $m->quantity;
                    $monthNet += $m->quantity;
                } else {
                    if (isset($receiveByDate[$dateKey])) {
                        $receiveByDate[$dateKey] += $m->quantity;
                    } elseif ($receiveDateKeys === []) {
                        // placeholder column — attribute to first col
                    }
                    $monthNet += $m->quantity;
                }
                continue;
            }

            if (in_array($m->type, StockMovement::OUTBOUND_TYPES, true) && (int) $m->stock_item_id === $id) {
                $day = (int) $m->created_at->timezone($tz)->format('j');
                $issueByDay[$day] = ($issueByDay[$day] ?? 0) + $m->quantity;
                $monthNet -= $m->quantity;
                continue;
            }

            if ($m->type === 'transfer' && (int) $m->stock_item_id === $id) {
                $day = (int) $m->created_at->timezone($tz)->format('j');
                $issueByDay[$day] = ($issueByDay[$day] ?? 0) + $m->quantity;
                $monthNet -= $m->quantity;
                continue;
            }

            if ($m->type === 'transfer' && $m->to_stock_item_id && (int) $m->to_stock_item_id === $id) {
                $dateKey = $m->created_at->timezone($tz)->format('Y-m-d');
                if (isset($receiveByDate[$dateKey])) {
                    $receiveByDate[$dateKey] += $m->quantity;
                }
                $monthNet += $m->quantity;
            }
        }

        $opening = (int) $item->quantity - $monthNet;
        $sumReceiveCols = array_sum($receiveByDate);
        $totalIn = $opening + $sumReceiveCols + $returnQty;
        $totalIssued = array_sum($issueByDay);
        $balance = $totalIn - $totalIssued;

        return [
            'opening' => $opening,
            'receiveByDate' => $receiveByDate,
            'returnQty' => $returnQty,
            'totalIn' => $totalIn,
            'issueByDay' => $issueByDay,
            'totalIssued' => $totalIssued,
            'balance' => $balance,
        ];
    }

    private function formatItemLabel(StockItem $item, bool $includeWarehouseName): string
    {
        $name = $item->name ?? '';
        if (!empty($item->size)) {
            $name = $name . ' (' . $item->size . ')';
        }
        if ($includeWarehouseName && $item->relationLoaded('warehouse') && $item->warehouse) {
            return '[' . $item->warehouse->name . '] ' . $name;
        }

        return $name;
    }

    private function buildColumnLayout(int $receiveColCount, int $daysInMonth): array
    {
        $receiveStart = 4;
        $receiveEnd = $receiveStart + $receiveColCount - 1;
        $returnCol = $receiveEnd + 1;
        $totalInCol = $returnCol + 1;
        $issueStart = $totalInCol + 1;
        $issueEnd = $issueStart + $daysInMonth - 1;
        $totalIssueCol = $issueEnd + 1;
        $balanceCol = $totalIssueCol + 1;
        $remarkCol = $balanceCol + 1;

        return [
            'receiveStart' => $receiveStart,
            'receiveEnd' => $receiveEnd,
            'returnCol' => $returnCol,
            'totalInCol' => $totalInCol,
            'issueStart' => $issueStart,
            'issueEnd' => $issueEnd,
            'totalIssueCol' => $totalIssueCol,
            'balanceCol' => $balanceCol,
            'remarkCol' => $remarkCol,
        ];
    }

    private function writeHeaderRow4(
        $sheet,
        array $layout,
        array $receiveDateKeys,
        int $daysInMonth,
        Carbon $monthStart,
        string $tz
    ): void {
        $c = $layout['receiveStart'];
        if ($receiveDateKeys === []) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . '4', '—');
        } else {
            foreach ($receiveDateKeys as $dateKey) {
                $label = $this->formatBeDateLabel($dateKey, $tz);
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . '4', $label);
                $c++;
            }
        }
        $c = $layout['issueStart'];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = $monthStart->copy()->day($d);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . '4', $this->formatBeDateLabel($date->format('Y-m-d'), $tz));
            $c++;
        }
    }

    private function formatBeDateLabel(string $ymd, string $tz): string
    {
        $c = Carbon::parse($ymd, $tz);
        $be = (int) $c->format('Y') + 543;

        return $be . '-' . $c->format('m-d');
    }

    private function initializeTotals(array $layout, array $receiveDateKeys, int $daysInMonth): array
    {
        $receiveByDate = [];
        foreach ($receiveDateKeys as $dk) {
            $receiveByDate[$dk] = 0;
        }
        $issueByDay = array_fill(1, $daysInMonth, 0);

        return [
            'opening' => 0,
            'receiveByDate' => $receiveByDate,
            'return' => 0,
            'totalIn' => 0,
            'issueByDay' => $issueByDay,
            'totalIssued' => 0,
            'balance' => 0,
        ];
    }

    private function thaiMonthName(int $month): string
    {
        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];

        return $months[$month] ?? '';
    }
}
