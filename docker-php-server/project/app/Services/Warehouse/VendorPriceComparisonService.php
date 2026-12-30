<?php

namespace App\Services\Warehouse;

use App\Models\PurchaseOrder;
use App\Models\StockItem;
use App\Models\Vendor;
use App\Models\VendorItemPrice;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * เปรียบเทียบราคาต่อหน่วยก่อน VAT ของสินค้าหนึ่งรายการระหว่างผู้ขาย
 * รวมราคาที่บันทึกไว้กับราคาในใบสั่งซื้อที่ส่งผู้ขายแล้ว โดยไม่นับใบเดียวกันซ้ำ
 */
class VendorPriceComparisonService
{
    public const RANGES = ['3m' => '3 เดือน', '6m' => '6 เดือน', '1y' => '1 ปี', 'all' => 'ทั้งหมด'];

    /** จำนวนเส้นสูงสุดในกราฟที่ยังแยกสีออก */
    public const MAX_SERIES = 8;

    /**
     * @return array{lowest_price: ?float, best_vendor: ?string, avg_price: ?float, vendor_count: int, vendors: list<array<string, mixed>>}
     */
    public function getComparisonSummary(int $parentId, StockItem $stockItem, ?string $range = '1y'): array
    {
        $vendors = $this->observations($parentId, $stockItem, $range)
            ->groupBy('key')
            ->map(function (Collection $prices, string $key) {
                $latest = $prices->last();
                $previous = $prices->count() > 1 ? $prices[$prices->count() - 2]['price'] : null;
                $orders = $prices->whereNotNull('purchase_order_id');

                return [
                    'key' => $key,
                    'vendor_id' => $latest['vendor_id'],
                    'vendor_code' => $latest['vendor_code'],
                    'vendor_name' => $latest['vendor_name'],
                    'is_active' => $latest['is_active'],
                    'credit_terms' => $latest['credit_terms'],
                    'latest_price' => $latest['price'],
                    'latest_price_date' => $latest['date'],
                    'previous_price' => $previous,
                    'change_pct' => $previous ? round(($latest['price'] - $previous) / $previous * 100, 1) : null,
                    'lowest_price' => $prices->min('price'),
                    'highest_price' => $prices->max('price'),
                    'avg_price' => round($prices->avg('price'), 2),
                    'last_order_date' => $orders->last()['date'] ?? null,
                    'price_record_count' => $prices->whereNotNull('id')->count(),
                    'order_count' => $orders->pluck('purchase_order_id')->unique()->count(),
                ];
            })
            ->sortBy('latest_price')
            ->values();
        // ผู้ขายที่ปิดใช้งานแล้วสั่งซื้อไม่ได้ จึงไม่ถือเป็นราคาที่ดีที่สุด
        $best = $vendors->firstWhere('is_active', true);

        return [
            'lowest_price' => $best['latest_price'] ?? null,
            'best_vendor' => $best['vendor_name'] ?? null,
            'avg_price' => $vendors->isEmpty() ? null : round($vendors->avg('latest_price'), 2),
            'vendor_count' => $vendors->count(),
            'vendors' => $vendors->map(fn ($v) => $v + ['is_best' => $v['is_active'] && $v['latest_price'] === ($best['latest_price'] ?? null)])->all(),
        ];
    }

    /** @return list<array{name: string, data: list<array{x: string, y: float, meta: string}>}> */
    public function getPriceTrendSeries(int $parentId, StockItem $stockItem, ?string $range = '1y'): array
    {
        return $this->observations($parentId, $stockItem, $range)
            ->groupBy('key')
            ->sortBy(fn (Collection $prices) => $prices->last()['price'])
            ->take(self::MAX_SERIES)
            // เรียงตามผู้ขาย ไม่ใช่อันดับราคา สีของแต่ละรายจึงไม่สลับเมื่อราคาเปลี่ยน
            ->sortKeysUsing('strnatcmp')
            ->map(fn (Collection $prices) => [
                'name' => $prices->last()['vendor_name'],
                'data' => $prices->map(fn ($p) => ['x' => $p['date'], 'y' => $p['price'], 'meta' => $p['source']])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * ราคาทุกครั้งที่รู้ เรียงจากเก่าไปใหม่
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function observations(int $parentId, StockItem $stockItem, ?string $range = '1y'): Collection
    {
        $since = match ($range) {
            '3m' => today()->subMonthsNoOverflow(3),
            '6m' => today()->subMonthsNoOverflow(6),
            'all' => null,
            default => today()->subYearNoOverflow(),
        };

        $recorded = VendorItemPrice::with(['vendor', 'purchaseOrder'])
            ->where('parent_id', $parentId)
            ->where('stock_item_id', $stockItem->id)
            ->get()
            ->filter(fn (VendorItemPrice $price) => $price->vendor);
        $recordedOrders = $recorded->pluck('purchase_order_id')->filter()->flip();

        $ordered = PurchaseOrder::with(['items' => fn ($q) => $q->where('stock_item_id', $stockItem->id)])
            ->where('parent_id', $parentId)
            ->whereIn('status', ['submitted', 'closed'])
            ->whereHas('items', fn ($q) => $q->where('stock_item_id', $stockItem->id))
            ->get()
            ->reject(fn (PurchaseOrder $po) => $recordedOrders->has($po->id));
        $vendors = Vendor::where('parent_id', $parentId)->whereIn('id', $ordered->pluck('vendor_id')->filter())->get()->keyBy('id');

        $rows = $recorded->map(fn (VendorItemPrice $price) => $this->row(
            $price->vendor,
            (string) $price->vendor->name,
            (float) $price->unit_price,
            $price->effective_date,
            $price->purchase_order_id,
            $price->purchaseOrder ? __('ใบสั่งซื้อ') . ' ' . $this->orderNo($price->purchaseOrder) : ($price->note ?: 'ราคาเสนอ'),
            $price
        ))->concat($ordered->flatMap(fn (PurchaseOrder $po) => $po->items->map(fn ($item) => $this->row(
            $vendors->get($po->vendor_id),
            trim((string) $po->to) ?: 'ไม่ระบุผู้ขาย',
            (float) $item->unit_price,
            $po->order_date ?? $po->created_at,
            $po->id,
            __('ใบสั่งซื้อ') . ' ' . $this->orderNo($po)
        ))));

        return $rows
            ->filter(fn ($row) => $since === null || $row['date'] >= $since->format('Y-m-d'))
            ->sortBy([['date', 'asc'], ['purchase_order_id', 'asc'], ['id', 'asc']])
            ->values();
    }

    private function orderNo(PurchaseOrder $po): string
    {
        return (string) ($po->reference_no ?? $po->document_no ?? '#' . $po->id);
    }

    private function row(?Vendor $vendor, string $name, float $price, mixed $date, ?int $orderId, string $source, ?VendorItemPrice $record = null): array
    {
        return [
            'key' => $vendor ? 'vendor:' . $vendor->id : 'text:' . mb_strtolower($name),
            'vendor_id' => $vendor?->id,
            'vendor_code' => $vendor?->code,
            'vendor_name' => $vendor?->name ?? $name,
            'is_active' => $vendor?->is_active ?? true,
            'credit_terms' => $vendor?->credit_terms,
            'price' => $price,
            'date' => Carbon::parse($date)->format('Y-m-d'),
            'purchase_order_id' => $orderId,
            'source' => $source,
            'id' => $record?->id,
        ];
    }
}
