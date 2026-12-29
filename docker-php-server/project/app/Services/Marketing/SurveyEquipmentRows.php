<?php

namespace App\Services\Marketing;

use App\Models\SiteSurveyInfo;
use App\Models\StockItem;

/**
 * แปลงรายการอุปกรณ์ในใบสำรวจหน้างานเป็นแถวของใบเบิก
 */
class SurveyEquipmentRows
{
    /**
     * ใช้รายการที่สายตรวจเลือกก่อน ถ้าไม่มีจึงอ่านจากข้อความ เช่น "วิทยุสื่อสาร 4 เครื่อง, เสื้อจราจร 4 ตัว"
     * แถวที่หาของในคลังไม่พบ stock_item_id จะเป็น null
     *
     * @param  iterable<StockItem>  $stockItems
     * @return list<array{stock_item_id: ?int, quantity: int, unit: string, remark: string}>
     */
    public function for(?SiteSurveyInfo $survey, iterable $stockItems): array
    {
        if ($survey && !empty($survey->equipment_items) && is_array($survey->equipment_items)) {
            $rows = [];
            foreach ($survey->equipment_items as $it) {
                $rows[] = [
                    'stock_item_id' => !empty($it['stock_item_id']) ? (int) $it['stock_item_id'] : null,
                    'quantity' => max(1, (int) ($it['quantity'] ?? 1)),
                    'unit' => (string) ($it['unit'] ?? 'ชิ้น'),
                    'remark' => (string) ($it['name'] ?? 'ดึงจากใบสำรวจ'),
                ];
            }
            if (!empty($rows)) {
                return $rows;
            }
        }

        $raw = trim((string) ($survey?->equipment_notes ?? ''));
        if ($raw === '') {
            return [];
        }

        $parts = array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', $raw))));
        $rows = [];
        foreach ($parts as $part) {
            $qty = 1;
            $unit = 'ชิ้น';
            $nameOnly = $part;
            if (preg_match('/^(.*?)\s+(\d+)\s*([^\d\s]*)$/u', $part, $m)) {
                $nameOnly = trim($m[1]);
                $qty = max(1, (int) $m[2]);
                if (trim($m[3]) !== '') {
                    $unit = trim($m[3]);
                }
            }

            $matchedId = null;
            $needle = mb_strtolower($nameOnly);
            foreach ($stockItems as $si) {
                $siName = mb_strtolower((string) $si->name);
                if ($needle !== '' && (str_contains($siName, $needle) || str_contains($needle, $siName))) {
                    $matchedId = (int) $si->id;
                    break;
                }
            }

            $rows[] = [
                'stock_item_id' => $matchedId,
                'quantity' => $qty,
                'unit' => $unit,
                'remark' => 'จากใบสำรวจ: ' . $part,
            ];
        }

        return $rows;
    }
}
