<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SecurityEmploymentContract;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PatrolWorkService;
use App\Services\StockMovementService;
use App\Services\StockRequisitionAccess;
use App\Services\Warehouse\ContractEquipmentResolverService;
use App\Services\Warehouse\StockItemCatalogGroupingService;
use App\Services\Warehouse\StockRequisitionDeductionCapService;
use App\Services\Warehouse\StockRequisitionE2eService;
use App\Support\WarehousePolicySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class StockRequisitionController extends Controller
{
    public function __construct(
        protected StockMovementService $stockMovementService,
        protected PatrolWorkService $patrolWorkService,
        protected StockRequisitionE2eService $requisitionE2eService,
        protected ContractEquipmentResolverService $contractEquipment
    ) {
    }

    /**
     * รปภ. หรือผู้ใช้ที่มีบทบาท Patrol ของ tenant เดียวกัน — ใช้เบิกของผ่านมือถือ
     */
    protected function canMobileRequestStock(User $user): bool
    {
        if ($user->type === 'security guard' || $user->type === 'security_guard') {
            return true;
        }
        $pid = (int) ($user->parent_id ?? 0);
        if ($pid <= 0) {
            return false;
        }

        return $this->patrolWorkService->isPatrolRoleUserForParent($pid, (int) $user->id);
    }

    /**
     * ดึงข้อมูลสำหรับฟอร์มสร้างใบเบิก (warehouses, stockItems, userDetails)
     */
    public function formData(Request $request)
    {
        $user = $request->user();

        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $pid = $user->parent_id ?? $user->id;
        // แก้ใบที่ไม่อนุมัติ: ไม่นับจำนวนในใบนั้นเป็นของที่เบิกไปแล้ว
        $editing = $request->filled('requisition_id')
            ? StockRequisition::where('requester_id', $user->id)->find((int) $request->input('requisition_id'))
            : null;
        $eligible = $this->contractEquipment->eligibleContractsForGuard($user);
        $contract = $eligible->first();
        if ($request->filled('contract_id')) {
            $contract = $eligible->firstWhere('id', (int) $request->input('contract_id'));
            if (! $contract) {
                return response()->json(['success' => false, 'message' => __('คุณไม่มีตารางเวรของหน่วยงานนี้ในเดือนนี้')], 403);
            }
        } elseif ($editing) {
            $contract = $eligible->firstWhere('id', $editing->security_employment_contract_id) ?? $contract;
        }

        $warehouses = Warehouse::where('parent_id', $pid)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($w) => [
            'id' => $w->id,
            'name' => $w->name,
            'stock_condition' => $w->stock_condition,
        ]);

        $canManageStock = $user->can('manage stock');
        $allowed = $this->contractEquipment->allowedPersonalItemsForGuard($user, null, $contract);
        $stockItems = $allowed['items']
            ->map(function ($i) use ($canManageStock) {
                $row = [
                    'id' => $i->id,
                    'warehouse_id' => $i->warehouse_id,
                    'equipment_code' => $i->equipment_code,
                    'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                    'item_condition' => $i->conditionKey(),
                    'item_condition_label' => $i->conditionLabel(),
                    'unit_price' => $i->effectiveGuardDeductPrice(),
                    'selling_price' => $i->effectiveGuardDeductPrice(),
                    'image_url' => $i->imageUrl(),
                    'size' => StockItemCatalogGroupingService::sizeOf($i),
                    'item_group_code' => $i->item_group_code,
                ];
                // ผู้เบิกทั่วไปรู้แค่มีของหรือไม่ ส่วนยอดคงเหลือเห็นเฉพาะคลัง
                $row['in_stock'] = (int) $i->quantity > 0;
                if ($canManageStock) {
                    $row['quantity'] = (int) $i->quantity;
                }
                return $row;
            });

        $userDetails = $this->getRequesterDetails([$user->id]);
        $detail = $userDetails[$user->id] ?? ['position' => '-', 'affiliation' => '-'];

        return response()->json([
            'success' => true,
            'data' => [
                'warehouses' => $warehouses,
                'active_contract' => $contract ? $this->contractInfo($contract) : null,
                'eligible_contracts' => $eligible->map(fn ($c) => $this->contractInfo($c))->values(),
                'contract_notice' => $allowed['restricted'] ? null : __('ยังไม่พบรายการชุดเฉพาะสัญญา — แสดงรายการมาตรฐานบริษัท'),
                'payment_methods' => collect([StockRequisition::PAYMENT_PAYROLL, StockRequisition::PAYMENT_CASH])
                    ->map(fn ($method) => ['value' => $method, 'label' => __(StockRequisition::$paymentMethods[$method])]),
                'payroll_cap_policy' => [
                    'weekly_cap' => WarehousePolicySettings::requisitionDeductionWeeklyCap((int) $pid),
                    'monthly_cap' => WarehousePolicySettings::requisitionDeductionMonthlyCap((int) $pid),
                ],
                'catalog_groups' => $this->catalogGroups($user, $contract, $allowed, $editing?->id),
                'stock_items' => $stockItems->values(),
                'requester_position' => $detail['position'],
                'requester_affiliation' => $detail['affiliation'],
                // เปิดหน่วยงานเป็นงานของฝ่ายปฏิบัติการบนเว็บ
                'purposes' => \Illuminate\Support\Arr::except(StockRequisition::$purposes, ['new_unit']),
            ],
        ]);
    }

    /** ตัวอย่างงวดหักเงินเดือนของผู้ใช้เอง ระหว่างเลือกของในตะกร้า */
    public function deductionPreview(Request $request)
    {
        $user = $request->user();
        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }
        $validator = \Validator::make($request->all(), ['amount' => 'required|numeric|min:0|max:1000000']);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        return response()->json([
            'success' => true,
            'data' => app(StockRequisitionDeductionCapService::class)
                ->previewForDisplay((int) $user->id, (int) ($user->parent_id ?? $user->id), (float) $request->input('amount')),
        ]);
    }

    /** @return array<string, mixed> */
    private function contractInfo(SecurityEmploymentContract $contract): array
    {
        return [
            'id' => $contract->id,
            'contract_no' => $contract->contract_no,
            'employer_company_name' => $contract->employer_company_name,
            'has_personal_equipment_rules' => $contract->equipmentItems->contains('equipment_scope', 'personal'),
        ];
    }

    /**
     * การ์ดสินค้ารวมไซซ์ พร้อมสิทธิ์ตามสัญญา
     *
     * @param  array{items: Collection, restricted: bool}  $allowed
     */
    private function catalogGroups(User $user, ?SecurityEmploymentContract $contract, array $allowed, ?int $exceptRequisitionId): array
    {
        $rules = $allowed['restricted'] ? $contract->equipmentItems->where('equipment_scope', 'personal') : collect();
        $used = $allowed['restricted'] ? $this->contractEquipment->requestedByGuard($user, $contract, $rules, $exceptRequisitionId) : [];

        return app(StockItemCatalogGroupingService::class)->group(
            $allowed['items'],
            fn (StockItem $item) => $user->can('manage stock') ? ['quantity' => (int) $item->quantity] : [],
            function (Collection $group) use ($rules, $used) {
                $rule = $this->contractEquipment->ruleFor($rules, $group->first());

                return [
                    'is_contract_recommended' => $rule !== null,
                    'contract_equipment_item_id' => $rule?->id,
                    'contract_allowance_qty' => $rule ? (int) $rule->quantity : null,
                    'already_requested_qty' => $rule ? ($used[$rule->id] ?? 0) : null,
                    'remaining_allowance_qty' => $rule ? max(0, (int) $rule->quantity - ($used[$rule->id] ?? 0)) : null,
                    'is_chargeable' => $rule === null || $rule->is_chargeable_to_guard,
                ];
            }
        );
    }

    /**
     * สร้างใบเบิก (สำหรับ รปภ. / บทบาท Patrol)
     */
    public function submit(Request $request, $id = null)
    {
        $user = $request->user();

        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $validator = \Validator::make($request->all(), [
            'requester_position' => 'nullable|string|max:255',
            'requester_affiliation' => 'nullable|string|max:255',
            'requisition_date' => 'nullable|date',
            'purpose' => 'required|in:operational,replacement,other',
            'payment_method' => 'nullable|in:payroll_deduction,cash',
            'contract_id' => 'nullable|integer',
            'purpose_other' => 'required_if:purpose,other|nullable|string|max:255',
            'warehouse_id' => 'required|exists:warehouses,id',
            'items' => 'required|array|min:1',
            'items.*.stock_item_id' => 'required|exists:stock_items,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $pid = $user->parent_id ?? $user->id;
        // Flow 01: ใบที่ไม่อนุมัติ ผู้ขอแก้แล้วส่งใหม่ด้วยเลขเดิม
        $resubmitting = $id !== null;
        if ($resubmitting) {
            $req = StockRequisition::where('requester_id', $user->id)->findOrFail($id);
            if ($req->status !== 'rejected') {
                return response()->json(['success' => false, 'message' => __('แก้ไขและส่งใหม่ได้เฉพาะใบที่ไม่อนุมัติ')], 422);
            }
        }
        $items = is_string($request->items) ? json_decode($request->items, true) : $request->items;
        $itemError = $this->validateWarehouseItemsExist($items, (int) $request->warehouse_id, (int) $pid);
        if ($itemError) {
            return response()->json(['success' => false, 'message' => $itemError], 422);
        }
        $siteItem = StockItem::with('category')->whereIn('id', array_column($items, 'stock_item_id'))->get()
            ->first(fn (StockItem $item) => ! $item->fitsRequisitionScope('personal'));
        if ($siteItem) {
            return response()->json(['success' => false, 'message' => __(':item เป็นอุปกรณ์หน้างาน เบิกผ่านมือถือไม่ได้ กรุณาแจ้งฝ่ายปฏิบัติการ', ['item' => $siteItem->name])], 422);
        }
        $eligible = $this->contractEquipment->eligibleContractsForGuard($user);
        $contract = $request->filled('contract_id')
            ? $eligible->firstWhere('id', (int) $request->input('contract_id'))
            : (($resubmitting ? $eligible->firstWhere('id', $req->security_employment_contract_id) : null) ?? $eligible->first());
        if ($request->filled('contract_id') && ! $contract) {
            return response()->json(['success' => false, 'message' => __('คุณไม่มีตารางเวรของหน่วยงานนี้ในเดือนนี้')], 403);
        }
        $over = $this->contractEquipment->overPersonalAllowance($user, $contract, $items, $resubmitting ? (int) $req->id : null);
        if ($over !== []) {
            return response()->json(['success' => false, 'message' => __('เกินสิทธิ์ตามสัญญา: :items กรุณาติดต่อสำนักงาน', ['items' => implode(', ', $over)])], 422);
        }
        $shortageItems = $this->collectStockShortageItems($items, (int) $request->warehouse_id, (int) $pid);

        if (! $resubmitting) {
            $req = new StockRequisition();
            $req->requisition_no = StockRequisition::generateRequisitionNo($pid);
            $req->parent_id = $pid;
            $req->created_by = $user->id;
        }
        $req->requester_id = $user->id;
        $req->requester_name = $user->name;
        $req->requester_position = $request->input('requester_position');
        $req->requester_affiliation = $request->input('requester_affiliation');
        $req->purpose = $request->input('purpose');
        $req->requisition_scope = 'personal';
        $req->is_out_of_contract = false;
        $req->over_contract_reason = null;
        $this->contractEquipment->stamp($req, $contract);
        if ($request->filled('payment_method')) {
            $req->payment_method = $request->input('payment_method');
        }
        $req->purpose_other = $request->input('purpose_other');
        $req->warehouse_id = $request->input('warehouse_id');
        $req->requisition_date = $request->input('requisition_date') ?: now()->toDateString();
        $req->clearApprovals();
        $req->status = 'submitted';
        // ผู้ขอเลือกเองไม่ได้ว่าจะคิดเงินหรือไม่ ระบบกำหนดจากวัตถุประสงค์ ใบที่ส่งใหม่โดยไม่เปลี่ยนวัตถุประสงค์คงค่าที่สำนักงานตั้งไว้
        if (! $resubmitting || $req->isDirty('purpose')) {
            $req->is_payroll_deductible = true;
            $req->billing_type = 'chargeable';
        }
        $saved = \DB::transaction(function () use ($req, $items, $resubmitting) {
            if ($resubmitting) {
                // กันกดส่งซ้ำหรือมีคนแก้ใบเดียวกันพร้อมกัน
                if (StockRequisition::whereKey($req->id)->lockForUpdate()->value('status') !== 'rejected') {
                    return false;
                }
                $req->clearApprovals();
            }
            $req->save();
            $req->items()->delete();
            foreach ($items as $row) {
                $item = StockItem::find($row['stock_item_id']);
                $ri = new StockRequisitionItem();
                $ri->stock_requisition_id = $req->id;
                $ri->stock_item_id = $row['stock_item_id'];
                $ri->quantity = $row['quantity'];
                $ri->unit = $row['unit'] ?? __('ชิ้น');
                $ri->unit_price = $item ? $item->effectiveGuardDeductPrice() : 0;
                $ri->remark = $row['remark'] ?? null;
                $ri->save();
            }
            $this->contractEquipment->linkItems($req);

            return true;
        }, 3);
        if (! $saved) {
            return response()->json(['success' => false, 'message' => __('ใบเบิกนี้ถูกส่งใหม่ไปแล้ว')], 422);
        }
        $this->requisitionE2eService->submit($req, $user);

        $hasShortage = $shortageItems !== [];

        return response()->json([
            'success' => true,
            'message' => $hasShortage
                ? __('ส่งใบเบิกเรียบร้อยแล้ว (มีสินค้าบางรายการสต็อกไม่เพียงพอ ระบบส่งต่อให้คลังตรวจสอบ/จัดซื้อ)')
                : __('ส่งใบเบิกเรียบร้อยแล้ว'),
            'data' => [
                'id' => $req->id,
                'requisition_no' => $req->requisition_no,
                'status' => $req->status,
                'has_shortage' => $hasShortage,
                // WH-03.3: ผู้เบิกต้องไม่เห็นยอดคงเหลือ
                'shortage_items' => $request->user()->can('manage stock')
                    ? $shortageItems
                    : array_map(fn ($row) => \Illuminate\Support\Arr::only($row, ['stock_item_id', 'name', 'requested_qty']), $shortageItems),
            ],
        ]);
    }

    /**
     * ประวัติใบเบิก (รปภ. / Patrol — เฉพาะของตัวเอง)
     */
    public function history(Request $request)
    {
        $user = $request->user();

        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $perPage = (int) $request->input('per_page', 10);
        $status = $request->input('status', '');

        $query = StockRequisition::with(['warehouse', 'items.stockItem'])
            ->where('requester_id', $user->id)
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $paginated = $query->paginate($perPage);

        $data = $paginated->map(function ($item) {
            $totalAmount = $item->items->sum(fn ($i) => $i->quantity * $i->unit_price);
            return [
                'id' => $item->id,
                'requisition_no' => $item->requisition_no,
                'purpose' => $item->purpose,
                'purpose_label' => StockRequisition::$purposes[$item->purpose] ?? $item->purpose,
                'warehouse_name' => $item->warehouse?->name ?? '-',
                'item_count' => $item->items->count(),
                'total_amount' => $totalAmount,
                'payment_method' => $item->payment_method,
                'payment_method_label' => $item->paymentMethodLabel(),
                'cash_payment_status' => $item->cash_payment_status,
                'status' => $item->status,
                'status_label' => $item->statusLabel(),
                'requisition_date' => btDate(($item->requisition_date ?? $item->created_at)),
                'created_at' => btDate($item->created_at),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายละเอียดใบเบิก
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $req = StockRequisition::with(['warehouse', 'items.stockItem', 'disburser', 'receiver'])
            ->where('requester_id', $user->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->formatRequisitionDetail($req),
        ]);
    }

    /**
     * แนบหลักฐานการรับสินค้า (รปภ. / Patrol เมื่อสถานะ = disbursed)
     */
    public function uploadReceived(Request $request, $id)
    {
        $user = $request->user();

        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $req = StockRequisition::where('requester_id', $user->id)->findOrFail($id);

        if (!in_array($req->status, ['disbursed', 'partially_disbursed'], true)) {
            return response()->json(['success' => false, 'message' => __('สถานะไม่ถูกต้อง')], 400);
        }

        $validator = \Validator::make($request->all(), [
            'received_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $file = $request->file('received_attachment');
        $name = \Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('upload/stock-requisition', $name, 'public');
        $req->received_attachment = $name;
        $req->save();

        $req = StockRequisition::with(['warehouse', 'items.stockItem', 'disburser', 'receiver'])
            ->find($req->id);

        return response()->json([
            'success' => true,
            'message' => __('แนบหลักฐานการรับสินค้าเรียบร้อย'),
            'data' => $this->formatRequisitionDetail($req),
        ]);
    }

    /**
     * บันทึกการรับสินค้าแล้ว (เปลี่ยนสถานะเป็น completed)
     */
    public function receive(Request $request, $id)
    {
        $user = $request->user();

        if (! $this->canMobileRequestStock($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $req = StockRequisition::where('requester_id', $user->id)->findOrFail($id);

        if ($req->disbursed_by !== null && (int) $req->disbursed_by === (int) $user->id) {
            return response()->json(['success' => false, 'message' => __('ผู้จ่ายสินค้าไม่สามารถยืนยันรับสินค้าแทนผู้รับได้')], 403);
        }

        if (!in_array($req->status, ['disbursed', 'partially_disbursed'], true)) {
            return response()->json(['success' => false, 'message' => __('สถานะไม่ถูกต้อง')], 400);
        }

        if (!$req->received_attachment) {
            return response()->json(['success' => false, 'message' => __('กรุณาแนบหลักฐานการรับสินค้าก่อนกดรับสินค้า')], 400);
        }

        // กันไม่ให้ใช้ไฟล์แนบของรอบแรกซ้ำในรอบที่สอง
        $alreadyUsed = $req->receipts()->where('received_attachment', $req->received_attachment)->exists();
        if ($alreadyUsed) {
            return response()->json(['success' => false, 'message' => __('กรุณาแนบหลักฐานการรับสินค้าของรอบนี้ก่อนกดรับสินค้า')], 400);
        }

        try {
            $updated = $this->requisitionE2eService->confirmReceipt($req, (int) $user->id, $req->received_attachment);

            return response()->json([
                'success' => true,
                'message' => __('บันทึกการรับสินค้าเรียบร้อย'),
                'data' => $this->formatRequisitionDetail($updated),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Flow 01: ยืนยันได้รับสินค้าครบถ้วน (Mobile API — เฉพาะผู้ขอเบิก)
     */
    public function confirmReceipt(Request $request, $id)
    {
        $user = $request->user();
        $req = StockRequisition::find($id);

        if (!$req) {
            return response()->json(['success' => false, 'message' => __('ไม่พบใบเบิกสินค้า')], 404);
        }

        if (!$this->canActOnRequisitionReceipt($user, $req)) {
            return response()->json(['success' => false, 'message' => __('คุณไม่มีสิทธิ์ดำเนินการกับใบเบิกนี้')], 403);
        }

        try {
            $updated = $this->requisitionE2eService->confirmReceipt($req, (int) $user->id);

            return response()->json([
                'success' => true,
                'message' => __('ยืนยันได้รับสินค้าครบถ้วนเรียบร้อยแล้ว'),
                'data' => $this->formatRequisitionDetail($updated),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Flow 01: แจ้งได้รับสินค้าไม่ครบ / ผิดรายการ (Mobile API — เฉพาะผู้ขอเบิก)
     */
    public function reportDiscrepancy(Request $request, $id)
    {
        $user = $request->user();
        $req = StockRequisition::find($id);

        if (!$req) {
            return response()->json(['success' => false, 'message' => __('ไม่พบใบเบิกสินค้า')], 404);
        }

        if (!$this->canActOnRequisitionReceipt($user, $req)) {
            return response()->json(['success' => false, 'message' => __('คุณไม่มีสิทธิ์ดำเนินการกับใบเบิกนี้')], 403);
        }

        $validator = \Validator::make($request->all(), [
            'discrepancy_type' => 'required|in:short,shortage,wrong_item,both',
            'discrepancy_notes' => 'required|string|max:2000',
            'received_qty' => 'nullable|array',
            'received_qty.*' => 'integer|min:0',
        ], [
            'discrepancy_type.required' => 'กรุณาเลือกประเภทปัญหาที่พบ',
            'discrepancy_type.in' => 'ประเภทปัญหาไม่ถูกต้อง (ต้องเป็น shortage หรือ wrong_item)',
            'discrepancy_notes.required' => 'กรุณาระบุรายละเอียดปัญหาที่พบ',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $updated = $this->requisitionE2eService->reportDiscrepancy(
                $req,
                (string) $request->input('discrepancy_type'),
                (string) $request->input('discrepancy_notes'),
                (int) $user->id,
                $request->input('discrepancy_received_items'),
                array_map('intval', (array) $request->input('received_qty', []))
            );

            return response()->json([
                'success' => true,
                'message' => __('บันทึกการแจ้งปัญหาสินค้าเรียบร้อยแล้ว'),
                'data' => $this->formatRequisitionDetail($updated),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    protected function canActOnRequisitionReceipt(User $user, StockRequisition $req): bool
    {
        return app(StockRequisitionAccess::class)->canActOnReceipt($user, $req);
    }

    protected function tenantId(User $user): int
    {
        return $user->type === 'owner' ? (int) $user->id : (int) ($user->parent_id ?? $user->id);
    }

    protected function isGuardType(User $user): bool
    {
        return in_array($user->type, ['security guard', 'security_guard'], true);
    }

    /** ใบเบิกที่ผู้ใช้เห็นได้ ใช้กฎเดียวกับหน้ารายการบนเว็บ รปภ. เห็นเฉพาะของตัวเอง */
    protected function visibleRequisitions(User $user)
    {
        return StockRequisition::where('parent_id', $this->tenantId($user))
            ->when($this->isGuardType($user), fn ($q) => $q->where('requester_id', $user->id));
    }

    /**
     * รายการใบเบิกทั้งหมด (สิทธิ์ manage stock requisition)
     */
    public function managerList(Request $request)
    {
        $user = $request->user();
        if (!$user->can('manage stock requisition')) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $perPage = (int) $request->input('per_page', 10);
        $status = $request->input('status', '');

        $query = $this->visibleRequisitions($user)
            ->with(['warehouse', 'items.stockItem'])
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $paginated = $query->paginate($perPage);

        $data = $paginated->map(function ($item) {
            $totalAmount = $item->items->sum(fn ($i) => $i->quantity * $i->unit_price);
            return [
                'id' => $item->id,
                'requisition_no' => $item->requisition_no,
                'requester_name' => $item->requester_name,
                'purpose' => $item->purpose,
                'purpose_label' => StockRequisition::$purposes[$item->purpose] ?? $item->purpose,
                'warehouse_name' => $item->warehouse?->name ?? '-',
                'item_count' => $item->items->count(),
                'total_amount' => $totalAmount,
                'payment_method' => $item->payment_method,
                'payment_method_label' => $item->paymentMethodLabel(),
                'cash_payment_status' => $item->cash_payment_status,
                'status' => $item->status,
                'status_label' => $item->statusLabel(),
                'requisition_date' => btDate(($item->requisition_date ?? $item->created_at)),
                'created_at' => btDate($item->created_at),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายละเอียดใบเบิก (สิทธิ์ manage stock requisition)
     */
    public function managerShow(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->can('manage stock requisition')) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $req = $this->visibleRequisitions($user)
            ->with(['warehouse', 'items.stockItem', 'disburser', 'receiver'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->formatRequisitionDetail($req),
        ]);
    }

    /**
     * อนุมัติใบเบิกตามขั้นของผู้ใช้ (เจ้าหน้าที่คลัง → หัวหน้าคลัง → ผู้บริหาร) หมายเหตุไม่บังคับ
     */
    public function managerApprove(Request $request, $id)
    {
        $user = $request->user();
        $tiers = app(StockRequisitionAccess::class)->approvalTiers($user);
        if ($tiers === []) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $validator = \Validator::make($request->all(), [
            'signature' => 'nullable|string|max:750000',
            'approval_note' => 'nullable|string|max:2000',
            // แอปรุ่นเก่าอนุมัติด้วยการแนบไฟล์ ซึ่งไม่ถูกเก็บแล้ว
            'signed_attachment' => 'prohibited',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $req = StockRequisition::where('parent_id', $pid)->findOrFail($id);

        // SYS-02: ห้ามผู้จัดทำอนุมัติเอง
        if ((int) $req->requester_id === (int) $user->id
            || ($req->created_by !== null && (int) $req->created_by === (int) $user->id)) {
            return response()->json(['success' => false, 'message' => 'ไม่สามารถอนุมัติใบเบิกที่ตนเองจัดทำได้'], 403);
        }

        $stage = $req->approvalStage();
        if ($stage === null) {
            return response()->json(['success' => false, 'message' => __('สถานะไม่ถูกต้อง')], 400);
        }
        // แต่ละคนอนุมัติได้เฉพาะขั้นของตัวเอง
        if (!in_array($stage, $tiers, true)) {
            return response()->json(['success' => false, 'message' => __('คุณไม่มีสิทธิ์อนุมัติใบเบิกในขั้นนี้')], 403);
        }

        try {
            $signature = $request->filled('signature')
                ? app(\App\Services\Warehouse\WarehouseSignatureStorage::class)->store($request->input('signature'), 'warehouse/signatures')
                : app(\App\Services\Marketing\ApproverSignatureService::class)->copyToDocument($user, 'warehouse/signatures');
            $note = trim((string) $request->input('approval_note')) ?: null;
            $updated = match ($stage) {
                StockRequisitionAccess::TIER_STAFF => $this->requisitionE2eService->staffApprove($req, (int) $user->id, $signature, $note),
                StockRequisitionAccess::TIER_HEAD => $this->requisitionE2eService->headApprove($req, (int) $user->id, $signature, null, $note),
                default => $this->requisitionE2eService->executiveApprove($req, (int) $user->id, $signature, $note),
            };

            $updated = StockRequisition::with(['warehouse', 'items.stockItem', 'disburser', 'receiver'])
                ->find($updated->id);

            $msg = match ($updated->approvalStage()) {
                StockRequisitionAccess::TIER_HEAD => __('ตรวจใบเบิกแล้ว ส่งต่อหัวหน้าคลังอนุมัติ'),
                StockRequisitionAccess::TIER_EXECUTIVE => __('หัวหน้าคลังอนุมัติแล้ว ส่งต่อผู้บริหารอนุมัติ'),
                default => __('อนุมัติใบเบิกเรียบร้อย'),
            };

            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $this->formatRequisitionDetail($updated),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * จ่ายสินค้า (เจ้าหน้าที่คลังหรือหัวหน้าคลัง ผู้บริหารทำไม่ได้)
     */
    public function managerDisburse(Request $request, $id)
    {
        $user = $request->user();
        if (!app(StockRequisitionAccess::class)->canDisburse($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $req = StockRequisition::where('parent_id', $pid)->findOrFail($id);

        // TOR SYS-02: ห้ามผู้จัดทำ/ผู้ขอจ่ายสินค้าใบเบิกของตนเอง
        if ((int) $req->requester_id === (int) $user->id
            || ($req->created_by !== null && (int) $req->created_by === (int) $user->id)) {
            return response()->json(['success' => false, 'message' => 'ไม่สามารถจ่ายสินค้าใบเบิกที่ตนเองจัดทำหรือเป็นผู้ขอได้'], 403);
        }

        if (!in_array($req->status, ['approved', 'partially_disbursed'], true)) {
            return response()->json([
                'success' => false,
                'message' => __('ใบเบิกต้องผ่านการอนุมัติก่อนจึงจะสามารถจ่ายสินค้าได้'),
            ], 400);
        }

        try {
            // E2eService (dev) ครอบ transaction+lockForUpdate ครบแล้ว (StockRequisitionE2eService:10 จุด)
            $updated = $this->requisitionE2eService->disburse(
                $req,
                (int) $user->id,
                null,
                $request->input('delivery_method') ?: $req->delivery_method
            );

            return response()->json([
                'success' => true,
                'message' => __('จ่ายสินค้าเรียบร้อย'),
                'data' => $this->formatRequisitionDetail($updated),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    protected function validateWarehouseItemsExist(array $items, int $warehouseId, int $parentId): ?string
    {
        $stockItemIds = collect($items)->pluck('stock_item_id')->unique()->filter()->values();
        foreach ($stockItemIds as $stockItemId) {
            $exists = StockItem::where('id', $stockItemId)
                ->where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->exists();
            if (!$exists) {
                return __('ไม่พบอุปกรณ์ในคลังที่เลือก');
            }
        }
        return null;
    }

    /**
     * Collect shortage items without blocking requisition submission (Flow 01 -> Flow 02 Shortage PR).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function collectStockShortageItems(array $items, int $warehouseId, int $parentId): array
    {
        $shortages = [];
        $grouped = collect($items)->groupBy('stock_item_id')->map(fn ($g) => $g->sum(fn ($r) => (int) ($r['quantity'] ?? 0)));
        foreach ($grouped as $stockItemId => $totalQty) {
            $stockItem = StockItem::where('id', $stockItemId)
                ->where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->first();
            if ($stockItem && (int) $stockItem->quantity < $totalQty) {
                $shortages[] = [
                    'stock_item_id' => (int) $stockItem->id,
                    'name' => $stockItem->name . ($stockItem->size ? ' (' . $stockItem->size . ')' : ''),
                    'available_qty' => (int) $stockItem->quantity,
                    'requested_qty' => (int) $totalQty,
                    'shortage_qty' => (int) $totalQty - (int) $stockItem->quantity,
                ];
            }
        }
        return $shortages;
    }

    protected function validateStockAvailability(array $items, int $warehouseId, int $parentId): ?string
    {
        $grouped = collect($items)->groupBy('stock_item_id')->map(fn ($g) => $g->sum(fn ($r) => (int) ($r['quantity'] ?? 0)));
        foreach ($grouped as $stockItemId => $totalQty) {
            $stockItem = StockItem::with('category')
                ->where('id', $stockItemId)
                ->where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->first();
            if (!$stockItem) {
                return __('ไม่พบอุปกรณ์ในคลังที่เลือก');
            }
            if ($stockItem->quantity < $totalQty) {
                $unit = $stockItem->category?->name ?? __('ชิ้น');
                return __('จำนวน :item ในคลังไม่เพียงพอ (มี :avail :unit ขอเบิก :req)', [
                    'item' => $stockItem->name . ($stockItem->size ? ' (' . $stockItem->size . ')' : ''),
                    'avail' => $stockItem->quantity,
                    'unit' => $unit,
                    'req' => $totalQty,
                ]);
            }
        }
        return null;
    }

    protected function formatRequisitionDetail($req)
    {
        $req = $req->loadMissing(['warehouse', 'items.stockItem', 'disburser', 'receiver', 'receipts.items', 'securityEmploymentContract', 'deductionSchedules']);
        $items = $req->items->map(fn ($i) => [
            'id' => $i->id,
            'stock_item_id' => $i->stock_item_id,
            'equipment_code' => $i->stockItem?->equipment_code,
            'name' => $i->stockItem?->name,
            'size' => $i->stockItem ? StockItemCatalogGroupingService::sizeOf($i->stockItem) : null,
            'image_url' => $i->stockItem?->imageUrl(),
            'quantity' => $i->quantity,
            'disbursed_qty' => $req->issuedQtyFor($i),
            'received_qty' => $i->received_qty,
            'unit' => $i->unit ?? __('ชิ้น'),
            'unit_price' => (float) $i->unit_price,
            'is_chargeable' => $req->isLineChargeable($i),
            'total_amount' => $i->quantity * $i->unit_price,
            'remark' => $i->remark,
        ]);
        $receipts = $req->receipts->map(fn ($rc) => [
            'id' => $rc->id,
            'round_no' => $rc->round_no,
            'received_at' => $rc->received_at ? btDate($rc->received_at, 'd/m/Y H:i') : null,
            'charge_date' => $rc->charge_date ? btDate($rc->charge_date, 'd/m/Y') : null,
            'amount' => (float) $rc->amount,
            'deduction_mode' => $rc->deduction_mode,
            'installments' => (int) $rc->installments,
            'total_qty' => (int) $rc->items->sum('quantity'),
        ]);
        $totalAmount = $req->items->sum(fn ($i) => $i->quantity * $i->unit_price);
        $user = request()->user();
        $access = app(StockRequisitionAccess::class);
        $isMaker = in_array((int) $user->id, [(int) $req->requester_id, (int) $req->created_by], true);
        $canActOnReceipt = $req->awaitsReceiptConfirmation() && $this->canActOnRequisitionReceipt($user, $req);

        return [
            'id' => $req->id,
            'requisition_no' => $req->requisition_no,
            'requester_name' => $req->requester_name,
            'requester_position' => $req->requester_position,
            'requester_affiliation' => $req->requester_affiliation,
            'purpose' => $req->purpose,
            'purpose_label' => StockRequisition::$purposes[$req->purpose] ?? $req->purpose,
            'purpose_other' => $req->purpose_other,
            'delivery_method' => $req->delivery_method,
            'delivery_method_label' => $req->delivery_method
                ? (StockRequisition::$deliveryMethods[$req->delivery_method] ?? $req->delivery_method)
                : null,
            'allow_partial_issue' => (bool) $req->allow_partial_issue,
            'warehouse_id' => $req->warehouse_id,
            'warehouse_name' => $req->warehouse?->name ?? '-',
            'can_resubmit' => $req->status === 'rejected' && (int) $req->requester_id === (int) $user->id,
            'status' => $req->status,
            'status_label' => $req->statusLabel(),
            'requisition_scope' => $req->requisition_scope,
            'requisition_scope_label' => $req->requisitionScopeLabel(),
            'contract' => $req->securityEmploymentContract
                ? $req->securityEmploymentContract->only(['id', 'contract_no', 'employer_company_name'])
                : null,
            'payment_method' => $req->payment_method,
            'payment_method_label' => $req->paymentMethodLabel(),
            'cash_payment_status' => $req->cash_payment_status,
            'cash_paid_at' => $req->cash_paid_at ? btDate($req->cash_paid_at, 'd/m/Y') : null,
            'cash_due_amount' => $req->isCash() ? $req->cashDueAmount() : null,
            'deduction_schedules' => $req->deductionSchedules->map(fn ($row) => [
                'date' => btDate($row->scheduled_date, 'd/m/Y'),
                'amount' => (float) $row->planned_amount,
                'status' => $row->status,
                'status_label' => __(\App\Models\StockRequisitionDeductionSchedule::$statuses[$row->status] ?? $row->status),
            ])->values(),
            'billing_type' => $req->billing_type ?? 'chargeable',
            'payroll_deduction_status' => $req->payroll_deduction_status ?? 'none',
            'payroll_deduction_status_label' => StockRequisition::$payrollDeductionStatuses[$req->payroll_deduction_status ?? 'none'] ?? ($req->payroll_deduction_status ?? 'none'),
            'chargeable_amount' => $req->chargeableAmount(),
            'receipts' => $receipts,
            'requires_executive_approval' => (bool) ($req->requires_executive_approval ?? false),
            'head_approval_note' => $req->head_approval_note,
            'executive_approval_note' => $req->executive_approval_note,
            'rejection_reason' => $req->rejection_reason,
            'rejected_at' => $req->rejected_at ? btDate($req->rejected_at, 'd/m/Y H:i') : null,
            'requisition_date' => btDate($req->requisition_date ?? $req->created_at),
            'signed_attachment_url' => $req->signed_attachment
                ? asset('storage/upload/stock-requisition/' . $req->signed_attachment)
                : null,
            'received_attachment_url' => $req->received_attachment
                ? asset('storage/upload/stock-requisition/' . $req->received_attachment)
                : null,
            'items' => $items,
            'total_amount' => $totalAmount,
            'disbursed_at' => btDate($req->disbursed_at, 'd/m/Y H:i'),
            'disburser_name' => $req->disburser?->name,
            'received_at' => $req->received_at ? btDate($req->received_at, 'd/m/Y H:i') : null,
            'receipt_confirmed_at' => $req->received_at ? btDate($req->received_at, 'd/m/Y H:i') : null,
            'is_receipt_confirmed' => $req->status === 'completed' && $req->received_at !== null,
            'receiver_name' => $req->receiver?->name,
            'discrepancy_status' => $req->discrepancy_status,
            'discrepancy_type' => $req->discrepancy_type,
            'discrepancy_type_label' => $req->discrepancy_type
                ? (StockRequisitionE2eService::$discrepancyTypeLabels[$req->discrepancy_type] ?? $req->discrepancy_type)
                : null,
            'discrepancy_notes' => $req->discrepancy_notes,
            'discrepancy_check_note' => $req->discrepancy_check_note,
            'discrepancy_reported_at' => $req->discrepancy_reported_at ? btDate($req->discrepancy_reported_at, 'd/m/Y H:i') : null,
            'discrepancy_resolved_at' => $req->discrepancy_resolved_at ? btDate($req->discrepancy_resolved_at, 'd/m/Y H:i') : null,
            'can_approve' => $access->canDecide($user, $req),
            'approval_stage' => $req->approvalStage(),
            'warehouse_check_note' => $req->warehouse_check_note,
            'can_disburse' => in_array($req->status, ['approved', 'partially_disbursed'], true)
                && !$isMaker
                && $access->canDisburse($user),
            'can_confirm_receipt' => $canActOnReceipt,
            'can_report_discrepancy' => $canActOnReceipt,
            'created_at' => btDate($req->created_at),
        ];
    }

    protected function getRequesterDetails(array $userIds): array
    {
        return array_map(
            fn ($row) => array_map(fn ($value) => $value ?: '-', $row),
            app(\App\Services\RequesterProfileService::class)->forUsers($userIds)
        );
    }
}
