<?php

namespace App\Services\Warehouse;

use App\Models\Client;
use App\Models\ContractEquipmentItem;
use App\Models\QuotationEquipmentItem;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Services\Marketing\SurveyEquipmentRows;
use Illuminate\Support\Collection;

/**
 * Feedback #25: สัญญาที่ รปภ. สังกัดตามตารางเวร สิทธิ์เบิกตามสัญญา และโควตาอุปกรณ์หน้างาน
 */
class ContractEquipmentResolverService
{
    /**
     * สัญญาที่ยังใช้งานของทุกหน่วยงานที่คนนี้มีเวรในเดือนนี้ ตัวแรกคือค่าเริ่มต้น
     * (เวรที่ครอบคลุมวันนี้มาก่อน ถัดมาคือเวรที่สิ้นสุดล่าสุด)
     *
     * @return Collection<int, SecurityEmploymentContract>
     */
    public function eligibleContractsForGuard(User $guard): Collection
    {
        $parentId = (int) ($guard->parent_id ?: $guard->id);
        $today = now()->toDateString();
        $clientUserIds = Scheduling::where('parent_id', $parentId)
            ->where('guard_id', $guard->id)
            ->whereDate('start_date', '<=', now()->endOfMonth()->toDateString())
            ->whereDate('end_date', '>=', now()->startOfMonth()->toDateString())
            ->orderByRaw('(start_date <= ? AND end_date >= ?) DESC', [$today, $today])
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->pluck('client')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        if ($clientUserIds->isEmpty()) {
            return collect();
        }

        $clients = Client::where('parent_id', $parentId)->whereIn('user_id', $clientUserIds)->pluck('user_id', 'id');
        $order = $clientUserIds->flip();

        return SecurityEmploymentContract::where('parent_id', $parentId)
            ->whereIn('client_id', $clients->keys())
            ->where('status', SecurityEmploymentContract::STATUS_PUBLISHED)
            ->whereDate('contract_start_date', '<=', $today)
            ->whereDate('contract_end_date', '>=', $today)
            ->with('equipmentItems.stockItem')
            ->orderByDesc('contract_start_date')
            ->orderByDesc('id')
            ->get()
            ->sortBy(fn ($contract) => $order[(int) $clients[$contract->client_id]])
            ->values();
    }

    public function resolveActiveContractForGuard(User $guard): ?SecurityEmploymentContract
    {
        return $this->eligibleContractsForGuard($guard)->first();
    }

    /**
     * ของประจำตัวที่คนนี้เบิกได้: ถ้าสัญญาระบุรายการชุดไว้เห็นเฉพาะรายการนั้น ไม่เช่นนั้นเห็นรายการมาตรฐานของบริษัท
     *
     * @return array{contract: ?SecurityEmploymentContract, items: Collection<int, StockItem>, restricted: bool}
     */
    public function allowedPersonalItemsForGuard(User $guard, ?int $warehouseId = null, ?SecurityEmploymentContract $contract = null): array
    {
        $contract ??= $this->resolveActiveContractForGuard($guard);
        $items = StockItem::with(['category', 'warehouse'])
            ->where('parent_id', (int) ($guard->parent_id ?: $guard->id))
            ->whereNotNull('warehouse_id')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->forPersonal()
            ->orderBy('name')
            ->get();
        $rules = $contract ? $contract->equipmentItems->where('equipment_scope', 'personal') : collect();
        $restricted = $rules->isNotEmpty();

        return [
            'contract' => $contract,
            'items' => $restricted ? $items->filter(fn ($item) => $this->ruleFor($rules, $item) !== null)->values() : $items,
            'restricted' => $restricted,
        ];
    }

    /** @param Collection<int, ContractEquipmentItem> $rules */
    public function ruleFor(Collection $rules, ?StockItem $item): ?ContractEquipmentItem
    {
        return $item ? $rules->first(fn (ContractEquipmentItem $rule) => $this->matches($rule, $item)) : null;
    }

    /** ผูกด้วยกลุ่มสินค้าหรือชื่อรุ่น เพื่อให้ไซซ์อื่นและของรุ่นเดียวกันในคลังอื่นนับเป็นรายการเดียวกัน */
    public function matches(ContractEquipmentItem $rule, StockItem $item): bool
    {
        if ($rule->stock_item_id && (int) $rule->stock_item_id === (int) $item->id) {
            return true;
        }
        if ($rule->item_group_code) {
            return $rule->item_group_code === $item->item_group_code;
        }
        $reference = $rule->stockItem ?? new StockItem(['name' => $rule->item_name]);

        return StockItemCatalogGroupingService::familyKey($reference) === StockItemCatalogGroupingService::familyKey($item);
    }

    /**
     * จำนวนที่คนนี้เบิกไปแล้วต่อรายการสัญญา นับทุกใบตั้งแต่สัญญาเริ่ม รวมใบที่อ้างสัญญาหน่วยงานอื่น
     * เพื่อไม่ให้สลับหน่วยงานแล้วเบิกชุดเดิมซ้ำเกินสิทธิ์
     *
     * @param  Collection<int, ContractEquipmentItem>  $rules
     * @return array<int, int> รหัสรายการสัญญา => จำนวน
     */
    public function requestedByGuard(User $guard, SecurityEmploymentContract $contract, Collection $rules, ?int $exceptRequisitionId = null): array
    {
        $lines = StockRequisitionItem::with('stockItem')
            ->whereHas('stockRequisition', fn ($q) => $q
                ->where('requester_id', $guard->id)
                ->where('requisition_scope', 'personal')
                ->where('status', '!=', 'rejected')
                ->when($exceptRequisitionId, fn ($r) => $r->whereKeyNot($exceptRequisitionId))
                ->where(fn ($d) => $d->where('security_employment_contract_id', $contract->id)
                    ->orWhereDate('requisition_date', '>=', $contract->contract_start_date)))
            ->get();

        return $this->sumByRule($rules, $lines);
    }

    /**
     * โควตาอุปกรณ์หน้างานของสัญญา
     *
     * @return list<array{id: int, item_name: string, unit: string, stock_item_id: ?int, item_group_code: ?string, contracted_qty: int, requisitioned_qty: int, remaining_qty: int}>
     */
    public function siteEquipmentQuotaForContract(SecurityEmploymentContract $contract, ?int $exceptRequisitionId = null): array
    {
        $rules = $contract->siteEquipmentItems()->with('stockItem')->get();
        $lines = StockRequisitionItem::with('stockItem')
            ->whereHas('stockRequisition', fn ($q) => $q
                ->where('parent_id', $contract->parent_id)
                ->where('security_employment_contract_id', $contract->id)
                ->where('requisition_scope', 'site')
                ->where('status', '!=', 'rejected')
                ->when($exceptRequisitionId, fn ($r) => $r->whereKeyNot($exceptRequisitionId)))
            ->get();
        $used = $this->sumByRule($rules, $lines);

        return $rules->map(fn (ContractEquipmentItem $rule) => [
            'id' => (int) $rule->id,
            'item_name' => $rule->item_name,
            'unit' => $rule->unit,
            'stock_item_id' => $rule->stock_item_id ? (int) $rule->stock_item_id : null,
            'item_group_code' => $rule->item_group_code,
            'contracted_qty' => (int) $rule->quantity,
            'requisitioned_qty' => $used[$rule->id] ?? 0,
            'remaining_qty' => max(0, (int) $rule->quantity - ($used[$rule->id] ?? 0)),
        ])->values()->all();
    }

    /**
     * รายการที่เบิกเกินหรือไม่มีในสัญญา ว่าง = อยู่ในสัญญา
     * สัญญาที่ยังไม่ได้ระบุอุปกรณ์หน้างานเลยไม่มีโควตาให้เทียบ จึงไม่ถือว่าเกิน
     *
     * @param  iterable<array{stock_item_id: int|string, quantity: int|string}>  $rows
     * @return list<string>
     */
    public function overSiteQuota(SecurityEmploymentContract $contract, iterable $rows, ?int $exceptRequisitionId = null): array
    {
        $rules = $contract->siteEquipmentItems()->with('stockItem')->get();
        if ($rules->isEmpty()) {
            return [];
        }
        $rows = collect($rows);
        $items = StockItem::whereIn('id', $rows->pluck('stock_item_id'))->get()->keyBy('id');
        $remaining = collect($this->siteEquipmentQuotaForContract($contract, $exceptRequisitionId))->pluck('remaining_qty', 'id');
        $asked = [];
        $over = [];
        foreach ($rows as $row) {
            $item = $items->get((int) $row['stock_item_id']);
            $rule = $this->ruleFor($rules, $item);
            if (!$rule) {
                $over[] = __(':item ไม่มีในสัญญา', ['item' => $item?->name ?? '-']);
                continue;
            }
            $asked[$rule->id] = ($asked[$rule->id] ?? 0) + (int) $row['quantity'];
        }
        foreach ($asked as $ruleId => $quantity) {
            if ($quantity > $remaining[$ruleId]) {
                $over[] = __(':item ขอ :qty เหลือตามสัญญา :left', [
                    'item' => $rules->firstWhere('id', $ruleId)->item_name,
                    'qty' => number_format($quantity),
                    'left' => number_format($remaining[$ruleId]),
                ]);
            }
        }

        return array_values(array_unique($over));
    }

    /**
     * ของประจำตัวที่ขอเกินสิทธิ์หรือไม่มีในสัญญา ว่าง = เบิกได้ หรือสัญญาไม่ได้กำหนดชุดไว้
     *
     * @param  iterable<array{stock_item_id: int|string, quantity: int|string}>  $rows
     * @return list<string>
     */
    public function overPersonalAllowance(User $guard, ?SecurityEmploymentContract $contract, iterable $rows, ?int $exceptRequisitionId = null): array
    {
        $rules = $contract ? $contract->equipmentItems->where('equipment_scope', 'personal') : collect();
        if ($rules->isEmpty()) {
            return [];
        }
        $rows = collect($rows);
        $items = StockItem::whereIn('id', $rows->pluck('stock_item_id'))->get()->keyBy('id');
        $used = $this->requestedByGuard($guard, $contract, $rules, $exceptRequisitionId);
        $asked = [];
        $over = [];
        foreach ($rows as $row) {
            $item = $items->get((int) $row['stock_item_id']);
            $rule = $this->ruleFor($rules, $item);
            if (!$rule) {
                $over[] = __(':item ไม่มีในสัญญา', ['item' => $item?->name ?? '-']);
                continue;
            }
            $asked[$rule->id] = ($asked[$rule->id] ?? 0) + (int) $row['quantity'];
        }
        foreach ($asked as $ruleId => $quantity) {
            $rule = $rules->firstWhere('id', $ruleId);
            if (($used[$ruleId] ?? 0) + $quantity > (int) $rule->quantity) {
                $over[] = __(':item เบิกไปแล้ว :used จากสิทธิ์ :allow', [
                    'item' => $rule->item_name,
                    'used' => number_format($used[$ruleId] ?? 0),
                    'allow' => number_format($rule->quantity),
                ]);
            }
        }

        return array_values(array_unique($over));
    }

    /** บันทึกสัญญา หน่วยงาน และใบเสนอราคาที่ใบเบิกอ้างอิง */
    public function stamp(StockRequisition $requisition, ?SecurityEmploymentContract $contract): void
    {
        $requisition->security_employment_contract_id = $contract?->id;
        $requisition->client_location_id = $contract?->employer_client_location_id;
        $requisition->quotation_id = $contract?->quotation_id;
    }

    /** ผูกแต่ละบรรทัดกับรายการในสัญญา ของที่สัญญาระบุว่าไม่คิดเงิน รปภ. จะไม่ถูกคิดเงิน */
    public function linkItems(StockRequisition $requisition): void
    {
        $contract = $requisition->securityEmploymentContract()->with('equipmentItems.stockItem')->first();
        $rules = $contract ? $contract->equipmentItems->where('equipment_scope', $requisition->requisition_scope) : collect();
        if ($rules->isEmpty()) {
            return;
        }
        $requisition->load('items.stockItem');
        $freed = false;
        foreach ($requisition->items as $line) {
            $rule = $this->ruleFor($rules, $line->stockItem);
            $line->contract_equipment_item_id = $rule?->id;
            if ($rule && !$requisition->isSiteScope() && !$rule->is_chargeable_to_guard) {
                $line->is_chargeable = false;
                $freed = true;
            }
            $line->save();
        }
        if ($freed) {
            $requisition->syncBillingFromItems();
            $requisition->save();
        }
    }

    /**
     * สร้างรายการเริ่มต้นจากใบเสนอราคา ถ้าไม่มีจึงใช้ใบสำรวจ ทำเฉพาะสัญญาที่ยังไม่มีรายการ
     */
    public function syncFromQuotationAndSurvey(SecurityEmploymentContract $contract): int
    {
        if ($contract->equipmentItems()->exists()) {
            return 0;
        }

        $quotation = $contract->quotation;
        $rows = collect($quotation?->resolved_equipment_items ?? [])
            // จำนวนที่เป็นข้อความ เช่น "ตาม TOR กำหนด" ตั้งโควตาไม่ได้ ให้ผู้ทำสัญญาเพิ่มเอง
            ->filter(fn (QuotationEquipmentItem $item) => $item->hasNumericQuantity())
            ->map(fn (QuotationEquipmentItem $item) => [
                'equipment_scope' => $item->equipment_type === QuotationEquipmentItem::TYPE_PERSONAL ? 'personal' : 'site',
                'stock_item_id' => $item->stock_item_id,
                'item_name' => $item->item_name,
                'quantity' => (int) $item->quantity,
                'unit' => $item->unit ?: 'ชิ้น',
                'unit_price' => (float) $item->unit_price,
                'source_type' => 'quotation',
            ]);
        if ($rows->isEmpty()) {
            $survey = $quotation?->siteSurvey
                ?? ($contract->quotation_id ? SiteSurveyInfo::where('quotation_id', $contract->quotation_id)->latest('id')->first() : null);
            $stockItems = StockItem::where('parent_id', $contract->parent_id)->whereNotNull('warehouse_id')->orderBy('name')->get();
            $rows = collect(app(SurveyEquipmentRows::class)->for($survey, $stockItems))->map(fn ($row) => [
                'equipment_scope' => 'site',
                'stock_item_id' => $row['stock_item_id'],
                'item_name' => $stockItems->firstWhere('id', $row['stock_item_id'])?->name
                    ?? preg_replace('/^จากใบสำรวจ: /u', '', $row['remark']),
                'quantity' => $row['quantity'],
                'unit' => $row['unit'],
                'source_type' => 'survey',
            ]);
        }

        return $this->replace($contract, $rows->all());
    }

    /**
     * แทนที่รายการทั้งหมดของสัญญา รายการที่มีรหัสเดิมจะแก้ในแถวเดิม เพื่อคงการอ้างอิงจากใบเบิก
     *
     * @param  iterable<array<string, mixed>>  $rows
     */
    public function replace(SecurityEmploymentContract $contract, iterable $rows): int
    {
        $existing = $contract->equipmentItems()->get()->keyBy('id');
        $keep = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['item_name'] ?? ''));
            $stockItem = !empty($row['stock_item_id'])
                ? StockItem::where('parent_id', $contract->parent_id)->find((int) $row['stock_item_id'])
                : null;
            if ($name === '' && !$stockItem) {
                continue;
            }
            $scope = ($row['equipment_scope'] ?? '') === 'personal' ? 'personal' : 'site';
            $line = $existing->get((int) ($row['id'] ?? 0)) ?? new ContractEquipmentItem();
            $line->fill([
                'parent_id' => $contract->parent_id,
                'security_employment_contract_id' => $contract->id,
                'equipment_scope' => $scope,
                'stock_item_id' => $stockItem?->id,
                // ชุดหลายไซซ์ผูกทั้งกลุ่ม ให้ รปภ. เลือกไซซ์เอง
                'item_group_code' => trim((string) ($row['item_group_code'] ?? ''))
                    ?: ($scope === 'personal' ? $stockItem?->item_group_code : null),
                'item_name' => mb_substr($name !== '' ? $name : $stockItem->name, 0, 255),
                'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                'unit' => mb_substr(trim((string) ($row['unit'] ?? '')) ?: 'ชิ้น', 0, 50),
                'unit_price' => $row['unit_price'] ?? $line->unit_price ?? ($stockItem?->effectiveGuardDeductPrice() ?? 0),
                'is_chargeable_to_guard' => $row['is_chargeable_to_guard'] ?? $line->is_chargeable_to_guard ?? true,
                'source_type' => $row['source_type'] ?? $line->source_type ?? 'manual',
                'remark' => $row['remark'] ?? null,
            ])->save();
            $keep[] = $line->id;
        }
        $contract->equipmentItems()->whereNotIn('id', $keep)->delete();
        $contract->unsetRelation('equipmentItems');

        return count($keep);
    }

    /**
     * @param  Collection<int, ContractEquipmentItem>  $rules
     * @param  Collection<int, StockRequisitionItem>  $lines
     * @return array<int, int>
     */
    private function sumByRule(Collection $rules, Collection $lines): array
    {
        $used = [];
        foreach ($lines as $line) {
            $rule = $rules->firstWhere('id', $line->contract_equipment_item_id) ?? $this->ruleFor($rules, $line->stockItem);
            if ($rule) {
                $used[$rule->id] = ($used[$rule->id] ?? 0) + (int) $line->quantity;
            }
        }

        return $used;
    }
}
