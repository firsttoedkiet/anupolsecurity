<?php

namespace App\Exports;

use App\Models\StockItem;
use App\Models\Warehouse;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockRequisitionImportTemplateExport implements FromArray, WithEvents, WithHeadings
{
    private const PURPOSE_SHEET = 'SRImportPurposes';

    private const WH_SHEET = 'SRImportWH';

    private const ITEMS_SHEET = 'SRImportItems';

    public function __construct(
        private readonly int $parentId
    ) {
    }

    public function headings(): array
    {
        return [
            __('stock requisition import col batch'),
            __('stock requisition import col requester'),
            __('stock requisition import col warehouse'),
            __('stock requisition import col purpose'),
            __('stock requisition import col purpose detail'),
            __('stock requisition import col position'),
            __('stock requisition import col affiliation'),
            __('stock requisition import col item code'),
            __('stock requisition import col quantity'),
            __('stock requisition import col unit'),
            __('stock requisition import col remark'),
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        $names = $this->warehouseNames();
        $codes = $this->equipmentCodes();
        $whSample = $names[0] ?? __('stock requisition import template warehouse cell');
        $codeSample = $codes[0] ?? 'ITEM-CODE';
        $codeSampleB = $codes[1] ?? $codeSample;

        $op = __('stock requisition purpose operational');
        $repl = __('stock requisition purpose replacement');

        return [
            [
                '1',
                'user@example.com',
                $whSample,
                $op,
                '',
                '',
                '',
                $codeSample,
                '2',
                'ชิ้น',
                '',
            ],
            [
                '1',
                'user@example.com',
                $whSample,
                $op,
                '',
                '',
                '',
                $codeSampleB,
                '1',
                'ชิ้น',
                '',
            ],
            [
                '2',
                'user@example.com',
                $whSample,
                $repl,
                '',
                '',
                '',
                $codeSample,
                '5',
                'ชิ้น',
                '',
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $sheet->getParent();

                $maxRow = 500;

                $purposesSheet = new Worksheet($spreadsheet, self::PURPOSE_SHEET);
                $spreadsheet->addSheet($purposesSheet);
                foreach ($this->translatedPurposeLabels() as $i => $label) {
                    $purposesSheet->setCellValue('A' . ($i + 1), $label);
                }
                $purposesSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                $purposeCount = count($this->translatedPurposeLabels());
                if ($purposeCount > 0) {
                    $purposeValidation = new DataValidation();
                    $purposeValidation->setType(DataValidation::TYPE_LIST);
                    $purposeValidation->setShowDropDown(true);
                    $purposeValidation->setAllowBlank(true);
                    $purposeValidation->setFormula1('=' . self::PURPOSE_SHEET . '!$A$1:$A$' . $purposeCount);
                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->setDataValidation('D' . $row, clone $purposeValidation);
                    }
                }

                $whNames = $this->warehouseNames();
                $whCount = count($whNames);
                if ($whCount > 0) {
                    $whSheet = new Worksheet($spreadsheet, self::WH_SHEET);
                    $spreadsheet->addSheet($whSheet);
                    foreach ($whNames as $i => $name) {
                        $whSheet->setCellValue('A' . ($i + 1), $name);
                    }
                    $whSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                    $whValidation = new DataValidation();
                    $whValidation->setType(DataValidation::TYPE_LIST);
                    $whValidation->setShowDropDown(true);
                    $whValidation->setAllowBlank(true);
                    $whValidation->setFormula1('=' . self::WH_SHEET . '!$A$1:$A$' . $whCount);
                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->setDataValidation('C' . $row, clone $whValidation);
                    }
                }

                $itemCodes = $this->equipmentCodes();
                $itemCount = count($itemCodes);
                if ($itemCount > 0) {
                    $itemsSheet = new Worksheet($spreadsheet, self::ITEMS_SHEET);
                    $spreadsheet->addSheet($itemsSheet);
                    foreach ($itemCodes as $i => $code) {
                        $itemsSheet->setCellValue('A' . ($i + 1), $code);
                    }
                    $itemsSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                    $itemValidation = new DataValidation();
                    $itemValidation->setType(DataValidation::TYPE_LIST);
                    $itemValidation->setShowDropDown(true);
                    $itemValidation->setAllowBlank(true);
                    $itemValidation->setFormula1('=' . self::ITEMS_SHEET . '!$A$1:$A$' . $itemCount);
                    for ($row = 2; $row <= $maxRow; $row++) {
                        $sheet->setDataValidation('H' . $row, clone $itemValidation);
                    }
                }
            },
        ];
    }

    /**
     * @return list<string>
     */
    private function translatedPurposeLabels(): array
    {
        return [
            __('stock requisition purpose operational'),
            __('stock requisition purpose new_unit'),
            __('stock requisition purpose replacement'),
            __('stock requisition purpose other'),
        ];
    }

    /**
     * @return list<string>
     */
    private function warehouseNames(): array
    {
        return Warehouse::query()
            ->where('parent_id', $this->parentId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->map(static fn ($n) => trim((string) $n))
            ->filter(static fn ($n) => $n !== '')
            ->values()
            ->all();
    }

    /**
     * Distinct equipment codes (case-insensitive) for this organization.
     *
     * @return list<string>
     */
    private function equipmentCodes(): array
    {
        $rows = StockItem::query()
            ->where('parent_id', $this->parentId)
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->pluck('equipment_code');

        $seen = [];
        $out = [];
        foreach ($rows as $code) {
            $c = trim((string) $code);
            if ($c === '') {
                continue;
            }
            $k = mb_strtolower($c);
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = $c;
        }
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);

        return $out;
    }
}
