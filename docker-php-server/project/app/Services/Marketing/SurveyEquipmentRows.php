<?php

namespace App\Services\Marketing;

use App\Models\ContractEquipmentItem;
use App\Models\Quotation;
use App\Models\QuotationEquipmentItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;

/**
 * แปลงรายการอุปกรณ์ในใบสำรวจหน้างานเป็นแถวของใบเบิก
 */
class SurveyEquipmentRows
{
    /**
     * อุปกรณ์หน้างานที่บันทึกไว้ในสัญญามาก่อน สัญญาเก่าที่ไม่มีรายการใช้ใบเสนอราคาหรือใบสำรวจ
     *
     * @param  iterable<StockItem>  $stockItems
     * @return list<array{stock_item_id: ?int, quantity: int, unit: string, remark: string}>
     */
    public function forSignedContract(SecurityEmploymentContract $contract, ?SiteSurveyInfo $survey, iterable $stockItems): array
    {
        $lines = $contract->equipmentItems;
        if ($lines->isEmpty()) {
            return $this->forContract($contract->quotation, $survey, $stockItems);
        }

        return $lines->where('equipment_scope', 'site')
            ->map(fn (ContractEquipmentItem $item) => [
                'stock_item_id' => $item->stock_item_id ? (int) $item->stock_item_id : null,
                'quantity' => (int) $item->quantity,
                'unit' => mb_substr((string) $item->unit, 0, 20),
                'remark' => (string) $item->item_name,
            ])
            ->values()
            ->all();
    }

    /**
     * อุปกรณ์หน้างานตามใบเสนอราคา: ใช้รายการในใบเสนอราคาก่อน ถ้าไม่มีจึงใช้ใบสำรวจ
     * ของประจำตัวพนักงานไม่รวม เพราะเบิกให้รายคน
     *
     * @param  iterable<StockItem>  $stockItems
     * @return list<array{stock_item_id: ?int, quantity: int, unit: string, remark: string}>
     */
    public function forContract(?Quotation $quotation, ?SiteSurveyInfo $survey, iterable $stockItems): array
    {
        $rows = collect($quotation?->equipmentItems ?? [])
            ->where('equipment_type', QuotationEquipmentItem::TYPE_SITE)
            // รายการที่ระบุจำนวนเป็นข้อความ เช่น "ตาม TOR กำหนด" ยังไม่ใช่จำนวนที่เบิกได้
            ->filter(fn (QuotationEquipmentItem $item) => $item->hasNumericQuantity())
            ->map(fn (QuotationEquipmentItem $item) => [
                'stock_item_id' => $item->stock_item_id ? (int) $item->stock_item_id : null,
                'quantity' => (int) $item->quantity,
                // ช่องหน่วยของใบเบิกรับได้ 20 ตัวอักษร
                'unit' => mb_substr((string) ($item->unit ?: 'ชิ้น'), 0, 20),
                'remark' => (string) $item->item_name,
            ])
            ->values()
            ->all();

        return $rows !== [] ? $rows : $this->for($survey, $stockItems);
    }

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
