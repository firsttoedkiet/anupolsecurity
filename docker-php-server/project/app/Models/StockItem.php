<?php

namespace App\Models;

use App\Support\WarehousePolicySettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StockItem extends Model
{
    use HasFactory, AuditableChanges, Voidable;

    protected $fillable = [
        'equipment_code',
        'item_group_code',
        'category_id',
        'name',
        'type',
        'equipment_scope',
        'size',
        'quantity',
        'unit_price',
        'selling_price',
        'guard_deduct_price',
        'min_stock',
        'pre_reorder_qty',
        'item_condition',
        'barcode',
        'description',
        'brand_model',
        'image',
        'parent_id',
        'warehouse_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'guard_deduct_price' => 'decimal:2',
        'min_stock' => 'integer',
        'pre_reorder_qty' => 'integer',
    ];

    public static $types = [
        'reusable' => 'ใช้ซ้ำได้',
        'consumable' => 'ใช้แล้วหมด',
    ];

    public static $conditions = [
        'new' => 'มือหนึ่ง',
        'second_hand' => 'มือสอง',
    ];

    /** ค่าของสินค้ามาก่อน ถ้าไม่ได้ตั้งใช้ค่าของหมวดหมู่ ไม่มีหมวดหมู่จึงดูจากราคาหักพนักงาน */
    public function effectiveEquipmentScope(): string
    {
        return $this->equipment_scope
            ?: ($this->category?->equipment_scope
                ?: ((float) $this->guard_deduct_price > 0 ? 'personal' : 'site'));
    }

    /** เบิกในใบประเภทนี้ได้ ค่า both เบิกได้ทั้งสองแบบ */
    public function fitsRequisitionScope(string $requisitionScope): bool
    {
        return in_array($this->effectiveEquipmentScope(), [$requisitionScope, 'both'], true);
    }

    public function scopeForPersonal($query)
    {
        return $this->whereEffectiveScope($query, 'personal');
    }

    public function scopeForSite($query)
    {
        return $this->whereEffectiveScope($query, 'site');
    }

    /** เงื่อนไขเดียวกับ effectiveEquipmentScope() */
    private function whereEffectiveScope($query, string $scope)
    {
        return $query->where(fn ($q) => $q
            ->whereIn('stock_items.equipment_scope', [$scope, 'both'])
            ->orWhere(fn ($inherit) => $inherit
                ->whereNull('stock_items.equipment_scope')
                ->where(fn ($c) => $c
                    ->whereHas('category', fn ($category) => $category->whereIn('equipment_scope', [$scope, 'both']))
                    ->orWhere(fn ($none) => $none
                        ->whereDoesntHave('category')
                        ->where(fn ($p) => $scope === 'personal'
                            ? $p->where('stock_items.guard_deduct_price', '>', 0)
                            : $p->where('stock_items.guard_deduct_price', '<=', 0)->orWhereNull('stock_items.guard_deduct_price'))))));
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url('upload/stock/' . $this->image) : null;
    }

    public function scopeCondition($query, string $condition)
    {
        return $query->where('item_condition', $condition);
    }

    public function isSecondHand(): bool
    {
        return in_array(strtolower((string) $this->item_condition), ['second_hand', 'secondhand', 'used'], true)
            || $this->hasSecondHandCode();
    }

    public function hasSecondHandCode(): bool
    {
        return str_ends_with(strtoupper((string) $this->equipment_code), '-2ND');
    }

    public function conditionKey(): string
    {
        return $this->isSecondHand() ? 'second_hand' : 'new';
    }

    public function conditionLabel(): string
    {
        return __(self::$conditions[$this->conditionKey()]);
    }

    /**
     * ยอดคงเหลือและมูลค่าทุนแยกมือหนึ่งกับมือสอง
     *
     * @return array<string, array{quantity: int, value: float}>
     */
    public static function conditionTotals($query): array
    {
        $rows = $query->toBase()
            ->selectRaw('item_condition, SUM(quantity) as qty, SUM(quantity * unit_price) as value')
            ->groupBy('item_condition')
            ->get()
            ->keyBy('item_condition');

        return collect(self::$conditions)
            ->map(fn ($label, $key) => ['quantity' => (int) ($rows[$key]->qty ?? 0), 'value' => (float) ($rows[$key]->value ?? 0)])
            ->all();
    }

    /** ชื่อสำหรับเอกสาร ระบุของมือสองเสมอเพื่อไม่ให้เบิกปนโดยไม่รู้ตัว */
    public function documentName(): string
    {
        $name = $this->name . ($this->size ? ' (' . $this->size . ')' : '');

        return $this->isSecondHand() && !str_contains((string) $this->name, 'มือสอง') ? $name . ' [มือสอง]' : $name;
    }

    public function category()
    {
        return $this->belongsTo(StockCategory::class, 'category_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function vendorPrices()
    {
        return $this->hasMany(VendorItemPrice::class);
    }

    /** จุดเตือนล่วงหน้าที่ใช้จริง ถ้าไม่ได้ตั้งรายสินค้าใช้ตัวคูณของบริษัท (ค่าเริ่มต้นปิด) */
    public function effectivePreReorderQty(): int
    {
        if ((int) $this->pre_reorder_qty > 0 || (int) $this->min_stock <= 0) {
            return (int) $this->pre_reorder_qty;
        }
        $multiplier = WarehousePolicySettings::preReorderMultiplier((int) $this->parent_id);

        return $multiplier ? (int) ceil(round((int) $this->min_stock * $multiplier, 4)) : 0;
    }

    /** สินค้าเดียวกันที่มีอยู่แล้วในคลัง หมวดหมู่ ขนาด และสภาพเดียวกัน */
    public function findDuplicate(): ?self
    {
        $key = fn ($value) => mb_strtolower(trim((string) $value));

        return static::where('parent_id', $this->parent_id)
            ->where('warehouse_id', $this->warehouse_id)
            ->where('category_id', $this->category_id)
            ->where('item_condition', $this->item_condition)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->get()
            ->first(fn ($item) => $key($item->name) === $key($this->name) && $key($item->size) === $key($this->size));
    }

    public static function generateEquipmentCode(int $parentId): string
    {
        // นับสินค้าที่ยกเลิกแล้วด้วย เพราะรหัสยังถูกจองอยู่ในฐานข้อมูล
        $maxSeq = static::withTrashed()
            ->where('parent_id', $parentId)
            ->where('equipment_code', 'like', 'EQ-%')
            ->pluck('equipment_code')
            ->map(static function ($code): int {
                $code = (string) $code;

                return preg_match('/^EQ-(\d+)$/', $code, $m) ? (int) $m[1] : 0;
            })
            ->max() ?? 0;

        $next = $maxSeq + 1;

        return 'EQ-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function effectiveGuardDeductPrice(): float
    {
        return (float) $this->guard_deduct_price > 0
            ? (float) $this->guard_deduct_price
            : (float) $this->selling_price;
    }

    public function totalValue(): float
    {
        return (float) ($this->quantity * $this->unit_price);
    }
}
