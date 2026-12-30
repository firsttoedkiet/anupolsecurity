<?php

namespace App\Services\Warehouse;

use App\Models\StockItem;
use Illuminate\Support\Collection;

/**
 * Feedback #26: รวมสินค้ารุ่นเดียวกันหลายไซซ์เป็นการ์ดเดียว แยกตามคลังและสภาพ (มือหนึ่ง/มือสอง)
 */
class StockItemCatalogGroupingService
{
    private const SIZE_ORDER = ['XS', 'S', 'M', 'L', 'XL', '2XL', 'XXL', '3XL', 'XXXL', '4XL', '5XL', 'F', 'FREE', 'FREE SIZE'];

    private const SIZE = '(?:XXXL|XXL|XL|XS|[2-9]XL|FREE\s*SIZE|FREE|S|M|L|F|\d{2}(?:\.\d)?)';

    /** ชื่อสินค้าโดยตัดไซซ์และคำว่ามือสองท้ายชื่อออก */
    public static function baseName(string $name): string
    {
        $base = trim($name);
        do {
            $before = $base;
            $base = preg_replace('/\s*[\(\[]\s*(?:มือสอง|มือหนึ่ง)\s*[\)\]]\s*$/u', '', $base);
            $base = preg_replace('/\s*[\(\[]\s*(?:ไซซ์|ไซส์|เบอร์|size)?\s*' . self::SIZE . '\s*[\)\]]\s*$/iu', '', $base);
            $base = preg_replace('/\s+(?:ไซซ์|ไซส์|เบอร์|size)\s*' . self::SIZE . '\s*$/iu', '', $base);
            $base = trim($base);
        } while ($base !== $before);

        return $base !== '' ? $base : trim($name);
    }

    /** ไซซ์จากช่องไซซ์ ถ้าว่างอ่านจากท้ายชื่อ */
    public static function sizeOf(StockItem $item): ?string
    {
        if (trim((string) $item->size) !== '') {
            return trim((string) $item->size);
        }
        $name = preg_replace('/\s*[\(\[]\s*(?:มือสอง|มือหนึ่ง)\s*[\)\]]\s*$/u', '', trim((string) $item->name));
        if (preg_match('/(?:[\(\[]\s*(?:ไซซ์|ไซส์|เบอร์|size)?\s*|\s(?:ไซซ์|ไซส์|เบอร์|size)\s*)(' . self::SIZE . ')\s*[\)\]]?\s*$/iu', $name, $m)) {
            return mb_strtoupper($m[1]);
        }

        return null;
    }

    /** ใช้เทียบว่าเป็นสินค้ารุ่นเดียวกัน ไม่สนไซซ์ */
    public static function familyKey(StockItem $item): string
    {
        $code = trim((string) $item->item_group_code);

        return $code !== '' ? $code : preg_replace('/\s+/u', ' ', mb_strtolower(self::baseName((string) $item->name)));
    }

    public static function compareSizes(?string $a, ?string $b): int
    {
        return self::sizeRank($a) <=> self::sizeRank($b);
    }

    /** @return array{0: int, 1: float, 2: string} */
    private static function sizeRank(?string $size): array
    {
        $size = mb_strtoupper(trim((string) $size));
        $position = array_search($size, self::SIZE_ORDER, true);

        return match (true) {
            $position !== false => [0, (float) $position, ''],
            is_numeric($size) => [1, (float) $size, ''],
            default => [2, 0.0, $size],
        };
    }

    /**
     * @param  Collection<int, StockItem>  $items  โหลด category มาแล้ว
     * @param  callable(StockItem): array  $variantExtra  ข้อมูลเพิ่มต่อไซซ์ เช่น ยอดคงเหลือสำหรับคลัง
     * @param  callable(Collection<int, StockItem>): array  $groupExtra  ข้อมูลเพิ่มต่อการ์ด เช่น สิทธิ์ตามสัญญา
     * @return list<array<string, mixed>>
     */
    public function group(Collection $items, ?callable $variantExtra = null, ?callable $groupExtra = null): array
    {
        return $items
            ->groupBy(fn (StockItem $item) => $item->warehouse_id . '|' . self::familyKey($item) . '|' . $item->conditionKey())
            ->map(function (Collection $group, string $key) use ($variantExtra, $groupExtra) {
                $group = $group->sort(fn ($a, $b) => self::compareSizes(self::sizeOf($a), self::sizeOf($b)) ?: $a->id <=> $b->id)->values();
                $first = $group->first();
                $prices = $group->map(fn (StockItem $item) => $item->effectiveGuardDeductPrice());

                return [
                    'group_key' => $key,
                    'warehouse_id' => (int) $first->warehouse_id,
                    'item_group_code' => $first->item_group_code,
                    'title' => self::baseName((string) $first->name),
                    'category_id' => $first->category_id ? (int) $first->category_id : null,
                    'category_name' => $first->category?->name,
                    'description' => $group->pluck('description')->filter()->first(),
                    'brand_model' => $group->pluck('brand_model')->filter()->first(),
                    'item_condition' => $first->conditionKey(),
                    'item_condition_label' => $first->conditionLabel(),
                    'image_url' => $group->first(fn (StockItem $item) => (string) $item->image !== '')?->imageUrl(),
                    'price_min' => (float) $prices->min(),
                    'price_max' => (float) $prices->max(),
                    'variants' => $group->map(fn (StockItem $item) => [
                        'stock_item_id' => (int) $item->id,
                        'equipment_code' => $item->equipment_code,
                        'size' => self::sizeOf($item),
                        'unit_price' => $item->effectiveGuardDeductPrice(),
                        'in_stock' => (int) $item->quantity > 0,
                    ] + ($variantExtra ? $variantExtra($item) : []))->all(),
                ] + ($groupExtra ? $groupExtra($group) : []);
            })
            ->values()
            ->all();
    }
}
