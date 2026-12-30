<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Quotation;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Exports\StockRequisitionImportTemplateExport;
use App\Services\RequesterProfileService;
use App\Services\StockMovementService;
use App\Services\StockRequisitionAccess;
use App\Services\StockRequisitionE2eService;
use App\Services\StockRequisitionImportService;
use App\Services\StockRequisitionPayrollDeductionService;
use App\Services\StockRequisitionSignatureImageService;
use App\Services\Warehouse\ContractEquipmentResolverService;
use App\Services\WarehouseApprovalGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StockRequisitionController extends Controller
{
    public function __construct(
        protected StockMovementService $stockMovementService,
        protected StockRequisitionSignatureImageService $stockRequisitionSignatureImageService,
        protected StockRequisitionPayrollDeductionService $stockRequisitionPayrollDeductionService,
        protected StockRequisitionImportService $stockRequisitionImportService,
        protected StockRequisitionE2eService $requisitionE2eService,
        protected StockRequisitionAccess $access,
        protected ContractEquipmentResolverService $contractEquipment,
    ) {
    }

    public function importTemplate(): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('create stock requisition')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return Excel::download(
            new StockRequisitionImportTemplateExport((int) parentId()),
            'stock_requisition_import_template.xlsx',
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function importFromExcel(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create stock requisition')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = Validator::make($request->all(), [
            'import_file' => ['required', 'file', 'mimes:xlsx,xls', 'max:' . fileMaxKb('upload')],
        ]);
        if ($validator->fails()) {
            $query = array_filter(
                $request->only(['client_id', 'status']),
                static fn ($v) => $v !== null && $v !== ''
            );

            return redirect()
                ->route('stock-requisition.index', $query)
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->stockRequisitionImportService->importFromUploadedFile(
            $request->file('import_file'),
            parentId(),
            $request->user()
        );

        $query = array_filter(
            $request->only(['client_id', 'status']),
            static fn ($v) => $v !== null && $v !== ''
        );

        if (isset($result['error'])) {
            return redirect()->route('stock-requisition.index', $query)->with('error', $result['error']);
        }

        return redirect()
            ->route('stock-requisition.index', $query)
            ->with('success', __('stock requisition import flash summary', [
                'created' => $result['created'] ?? 0,
                'skipped' => $result['skipped_rows'] ?? 0,
                'failed' => $result['failed_groups'] ?? 0,
            ]))
            ->with('stock_requisition_import_result', $result);
    }

    public function index(Request $request)
    {
        if ($this->access->canOpenList(\Auth::user())) {
            $query = StockRequisition::with(['requester', 'warehouse', 'items.stockItem'])
                ->where('parent_id', parentId());
            $ownOnly = $this->access->seesOnlyOwn(\Auth::user());
            if ($ownOnly) {
                $query->where(fn ($q) => $q->where('requester_id', \Auth::id())->orWhere('created_by', \Auth::id()));
            }
            // WPF-07: คิวใบที่จ่ายของแล้วและรอการเงินตรวจยอดหักเงินเดือน
            $financeQueueCount = $this->access->canVerifyPayroll(\Auth::user())
                ? StockRequisition::where('parent_id', parentId())->awaitingFinancePayroll()->count()
                : null;
            if ($request->status === 'awaiting_finance') {
                $query->awaitingFinancePayroll();
            } elseif ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if (array_key_exists((string) $request->requisition_scope, StockRequisition::$requisitionScopes)) {
                $query->where('requisition_scope', $request->requisition_scope);
            }
            if ($request->hr_review_status === 'none') {
                $query->whereNull('hr_review_status')->where('status', '!=', 'draft');
            } elseif (array_key_exists((string) $request->hr_review_status, StockRequisition::$hrReviewStatuses)) {
                $query->where('hr_review_status', $request->hr_review_status);
            }
            if (!$ownOnly && $request->filled('client_id')) {
                $cid = (int) $request->client_id;
                $client = User::query()
                    ->where('parent_id', parentId())
                    ->where('type', 'client')
                    ->find($cid);
                if ($client !== null) {
                    $affNorm = mb_strtolower(trim((string) $client->name));
                    $guardIds = Scheduling::query()
                        ->where('parent_id', parentId())
                        ->where('client', $cid)
                        ->pluck('guard_id')
                        ->unique()
                        ->filter(static fn ($id) => $id !== null && $id !== '');
                    $query->where(function ($w) use ($guardIds, $affNorm) {
                        $hasGuards = $guardIds->isNotEmpty();
                        if ($hasGuards) {
                            $w->whereIn('requester_id', $guardIds);
                        }
                        if ($affNorm !== '') {
                            if ($hasGuards) {
                                $w->orWhereRaw('LOWER(TRIM(requester_affiliation)) = ?', [$affNorm]);
                            } else {
                                $w->whereRaw('LOWER(TRIM(requester_affiliation)) = ?', [$affNorm]);
                            }
                        }
                    });
                }
            }
            $requisitions = $query->orderBy('created_at', 'desc')->paginate(20);
            $clientFilterOptions = $ownOnly ? collect() : User::query()
                ->where('parent_id', parentId())
                ->where('type', 'client')
                ->orderBy('name')
                ->pluck('name', 'id');
            return view('stock-requisition.index', compact('requisitions', 'clientFilterOptions', 'ownOnly', 'financeQueueCount'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        if ($this->access->canCreate(\Auth::user())) {
            $selfOnly = !$this->access->actsForOthers(\Auth::user());
            $users = User::where('parent_id', parentId())->when($selfOnly, fn ($q) => $q->whereKey(\Auth::id()))->orderBy('name')->get()->pluck('name', 'id');
            $users->prepend(__('Select'), '');
            $warehouses = Warehouse::forDropdown();
            $canManageStock = \Auth::user()->can('manage stock');
            $stockItems = StockItem::with(['category', 'warehouse'])
                ->where('parent_id', parentId())
                ->whereNotNull('warehouse_id')
                ->orderBy('name')
                ->get();
            $stockItemsJson = $stockItems->map(function ($i) use ($canManageStock) {
                $row = [
                    'id' => $i->id,
                    'warehouse_id' => $i->warehouse_id,
                    'code' => $i->equipment_code,
                    'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                    'item_condition' => $i->conditionKey(),
                    'item_condition_label' => $i->conditionLabel(),
                    'selling_price' => $i->effectiveGuardDeductPrice(),
                    'scope' => $i->effectiveEquipmentScope(),
                ];
                if ($canManageStock) {
                    $row['quantity'] = (int) $i->quantity;
                }
                return $row;
            })->values()->toJson();
            $userIds = $users->keys()->filter(fn ($k) => $k !== '')->values()->all();
            $userDetails = $this->getRequesterDetails(collect($userIds));
            $userDetailsJson = json_encode($userDetails);
            return view('stock-requisition.create', compact('users', 'warehouses', 'stockItems', 'stockItemsJson', 'userDetailsJson', 'selfOnly', 'canManageStock') + $this->scopeFormData(null));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(Request $request)
    {
        if ($this->access->canCreate(\Auth::user())) {
            $this->forceOwnRequest($request);
            $validator = \Validator::make($request->all(), [
                'requester_id' => 'required|exists:users,id',
                'requester_position' => 'nullable|string|max:255',
                'requester_affiliation' => 'nullable|string|max:255',
                'purpose' => 'required|in:operational,new_unit,replacement,other',
                'purpose_other' => 'required_if:purpose,other|nullable|string|max:255',
                'warehouse_id' => 'required|exists:warehouses,id',
                'requisition_date' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.stock_item_id' => 'required|exists:stock_items,id',
                'items.*.quantity' => 'required|integer|min:1',
                'submit_action' => 'nullable|in:draft,submit',
            ] + $this->scopeRules());
            if ($validator->fails()) {
                return $this->rejectForm($request, $validator->errors()->keys()[0], $validator->getMessageBag()->first());
            }

            $pid = parentId();
            $itemError = $this->validateWarehouseItemsExist($request->items, (int) $request->warehouse_id, (int) $pid);
            if ($itemError) {
                return redirect()->back()->with('error', $itemError);
            }
            $req = new StockRequisition();
            $req->parent_id = $pid;
            if ($rejected = $this->applyScope($request, $req)) {
                return $rejected;
            }
            $shortageWarnings = $this->collectStockShortageWarnings($request->items, (int) $request->warehouse_id, (int) $pid);

            $user = User::find($request->requester_id);
            $req->requisition_no = StockRequisition::generateRequisitionNo($pid);
            $req->requester_id = $request->requester_id;
            $req->requester_name = $user->name ?? null;
            $req->requester_position = $request->requester_position;
            $req->requester_affiliation = $request->requester_affiliation;
            $req->purpose = $request->purpose;
            $req->purpose_other = $request->purpose_other;
            if (Schema::hasColumn('stock_requisitions', 'delivery_method')) {
                $req->delivery_method = $request->input('delivery_method') ?: null;
            }
            if (Schema::hasColumn('stock_requisitions', 'allow_partial_issue')) {
                $req->allow_partial_issue = $request->boolean('allow_partial_issue');
            }
            $req->warehouse_id = $request->warehouse_id;
            $req->requisition_date = $request->requisition_date;
            $req->status = 'draft';
            [$isPayrollDeductible, $billingType] = $this->resolveBilling($request);
            if (Schema::hasColumn('stock_requisitions', 'is_payroll_deductible')) {
                $req->is_payroll_deductible = $isPayrollDeductible;
            }
            if (Schema::hasColumn('stock_requisitions', 'billing_type')) {
                $req->billing_type = $billingType;
            }
            $req->parent_id = $pid;
            $req->created_by = \Auth::id();
            $req->save();

            $actsForOthers = $this->access->actsForOthers(\Auth::user());
            $hasLineChargeable = Schema::hasColumn('stock_requisition_items', 'is_chargeable');
            foreach ($request->items as $row) {
                $item = StockItem::find($row['stock_item_id']);
                $ri = new StockRequisitionItem();
                $ri->stock_requisition_id = $req->id;
                $ri->stock_item_id = $row['stock_item_id'];
                $ri->quantity = $row['quantity'];
                $ri->unit = $row['unit'] ?? 'ชิ้น';
                $ri->unit_price = $item ? $item->effectiveGuardDeductPrice() : 0;
                if ($hasLineChargeable) {
                    $ri->is_chargeable = ($actsForOthers && !$req->isSiteScope() && array_key_exists('is_chargeable', $row))
                        ? filter_var($row['is_chargeable'], FILTER_VALIDATE_BOOLEAN)
                        : $isPayrollDeductible;
                }
                $ri->remark = $row['remark'] ?? null;
                $ri->save();
            }
            if ($hasLineChargeable) {
                $req->load('items');
                $req->syncBillingFromItems();
                $req->save();
            }
            $this->contractEquipment->linkItems($req);

            if ($request->input('submit_action') === 'submit') {
                return $this->submitAndShow($req);
            }

            // ผู้เบิกให้ตัวเองไปหน้ารายละเอียดซึ่งมีปุ่มส่งใบเบิก
            $redirect = $this->access->actsForOthers(\Auth::user())
                ? redirect()->route('stock-requisition.edit', encrypt($req->id))->with('success', __('สร้างใบเบิกเรียบร้อย'))
                : redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('บันทึกร่างแล้ว ตรวจรายการแล้วกดส่งใบเบิก'));
            if ($shortageWarnings !== []) {
                $redirect->with('warning', __('ของในคลังไม่พอ: :items เมื่อส่งใบเบิกแล้ว ระบบจะแจ้งจัดซื้อให้', [
                    'items' => implode(', ', $shortageWarnings),
                ]));
            }
            return $redirect;
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show($id)
    {
        $id = decrypt($id);
        // จัดซื้อเปิดดูใบที่ของไม่พอได้ เพื่อเปิดใบขอซื้อจากใบเบิก
        if (\Auth::user()->can('create purchase request') || $this->access->canView(\Auth::user(), $this->findRequisition($id))) {
            $req = StockRequisition::with(['requester', 'warehouse', 'items.stockItem', 'approver', 'disburser', 'receiver', 'receipts.items', 'receipts.receiver', 'payrollVerifier', 'deductionSchedules', 'cashReceiver', 'hrReviewer', 'securityEmploymentContract', 'quotation'])
                ->where('parent_id', parentId())
                ->findOrFail($id);
            $signers = app(\App\Services\Warehouse\RequisitionSigners::class)->for($req);
            // ยอดคงเหลือแสดงเฉพาะผู้ที่ต้องตัดสินใจเรื่องของขาด
            $stockShortages = in_array($req->status, ['pending', 'submitted'], true)
                && \Auth::user()->canAny(['manage stock', 'approve stock requisition', 'create purchase request'])
                    ? app(\App\Services\StockRequisitionE2eService::class)->stockShortages($req)
                    : [];
            $payrollReview = $this->access->canVerifyPayroll(\Auth::user()) && $req->canFinanceVerifyPayroll()
                ? $this->requisitionE2eService->payrollReview($req)
                : null;
            // ใบนี้นับรวมอยู่ในยอดเบิกแล้วของตาราง
            $contractQuota = $req->isSiteScope() && $req->securityEmploymentContract
                ? $this->contractEquipment->siteEquipmentQuotaForContract($req->securityEmploymentContract)
                : [];
            return view('stock-requisition.show', compact('req', 'stockShortages', 'signers', 'payrollReview', 'contractQuota'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function edit($id)
    {
        $req = $this->findRequisition(decrypt($id))->load('items.stockItem');
        if ($this->access->canView(\Auth::user(), $req)) {
            if (! $this->access->canEdit(\Auth::user(), $req)) {
                return redirect()->route('stock-requisition.show', encrypt($req->id))->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $selfOnly = !$this->access->actsForOthers(\Auth::user());
            $users = User::where('parent_id', parentId())->when($selfOnly, fn ($q) => $q->whereKey(\Auth::id()))->orderBy('name')->get()->pluck('name', 'id');
            $users->prepend(__('Select'), '');
            $warehouses = Warehouse::forDropdown();
            $canManageStock = \Auth::user()->can('manage stock');
            $stockItems = StockItem::with(['category', 'warehouse'])
                ->where('parent_id', parentId())
                ->whereNotNull('warehouse_id')
                ->orderBy('name')
                ->get();
            $stockItemsJson = $stockItems->map(function ($i) use ($canManageStock) {
                $row = [
                    'id' => $i->id,
                    'warehouse_id' => $i->warehouse_id,
                    'code' => $i->equipment_code,
                    'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                    'item_condition' => $i->conditionKey(),
                    'item_condition_label' => $i->conditionLabel(),
                    'selling_price' => $i->effectiveGuardDeductPrice(),
                    'scope' => $i->effectiveEquipmentScope(),
                ];
                if ($canManageStock) {
                    $row['quantity'] = (int) $i->quantity;
                }
                return $row;
            })->values()->toJson();
            $userIds = $users->keys()->filter(fn ($k) => $k !== '')->values()->all();
            $userDetails = $this->getRequesterDetails(collect($userIds));
            $userDetailsJson = json_encode($userDetails);
            return view('stock-requisition.edit', compact('req', 'users', 'warehouses', 'stockItems', 'stockItemsJson', 'userDetailsJson', 'selfOnly', 'canManageStock') + $this->scopeFormData($req));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(Request $request, $id)
    {
        $req = $this->findRequisition(decrypt($id));
        if ($this->access->canView(\Auth::user(), $req)) {
            if (! $this->access->canEdit(\Auth::user(), $req)) {
                return redirect()->back()->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $this->forceOwnRequest($request);
            $validator = \Validator::make($request->all(), [
                'requester_id' => 'required|exists:users,id',
                'requester_position' => 'nullable|string|max:255',
                'requester_affiliation' => 'nullable|string|max:255',
                'purpose' => 'required|in:operational,new_unit,replacement,other',
                'purpose_other' => 'required_if:purpose,other|nullable|string|max:255',
                'warehouse_id' => 'required|exists:warehouses,id',
                'requisition_date' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.stock_item_id' => 'required|exists:stock_items,id',
                'items.*.quantity' => 'required|integer|min:1',
                'submit_action' => 'nullable|in:draft,submit',
            ] + $this->scopeRules());
            if ($validator->fails()) {
                return $this->rejectForm($request, $validator->errors()->keys()[0], $validator->getMessageBag()->first());
            }

            $pid = parentId();
            // ใบเบิกเปิดหน่วยงานมีของจากหลายคลังได้ จึงคงรายการเดิมไว้เมื่อไม่ได้เปลี่ยนคลัง
            $savedItemIds = (int) $request->warehouse_id === (int) $req->warehouse_id ? $req->items()->pluck('stock_item_id')->all() : [];
            $newItems = array_filter($request->items, fn ($row) => !in_array((int) $row['stock_item_id'], array_map('intval', $savedItemIds), true));
            $itemError = $this->validateWarehouseItemsExist($newItems, (int) $request->warehouse_id, (int) $pid);
            if ($itemError) {
                return redirect()->back()->with('error', $itemError);
            }
            if ($rejected = $this->applyScope($request, $req, array_map('intval', $savedItemIds))) {
                return $rejected;
            }
            $shortageWarnings = $this->collectStockShortageWarnings($request->items, (int) $request->warehouse_id, (int) $pid);

            $user = User::find($request->requester_id);
            $req->requester_id = $request->requester_id;
            $req->requester_name = $user->name ?? null;
            $req->requester_position = $request->requester_position;
            $req->requester_affiliation = $request->requester_affiliation;
            $req->purpose = $request->purpose;
            $req->purpose_other = $request->purpose_other;
            if (Schema::hasColumn('stock_requisitions', 'delivery_method')) {
                $req->delivery_method = $request->input('delivery_method') ?: null;
            }
            if (Schema::hasColumn('stock_requisitions', 'allow_partial_issue')) {
                $req->allow_partial_issue = $request->boolean('allow_partial_issue');
            }
            $needsReapproval = $req->status === 'approved' || $req->warehouse_checked_at !== null;
            if ($req->status === 'rejected') {
                $req->status = 'draft';
                $req->clearApprovals();
            } elseif ($req->status === 'approved') {
                $req->status = 'submitted';
                $req->clearApprovals();
            }
            $req->warehouse_id = $request->warehouse_id;
            $req->requisition_date = $request->requisition_date;
            [$isPayrollDeductible, $billingType] = $this->resolveBilling($request);
            if (Schema::hasColumn('stock_requisitions', 'is_payroll_deductible')) {
                $req->is_payroll_deductible = $isPayrollDeductible;
            }
            if (Schema::hasColumn('stock_requisitions', 'billing_type')) {
                $req->billing_type = $billingType;
            }
            if (in_array($req->status, ['submitted', 'approved'], true)) {
                $this->stockRequisitionSignatureImageService->deleteSignatureFiles($req);
                $req->requester_signature = null;
                $req->approver_issue_signature = null;
                $req->approver_disburse_signature = null;
                $req->material_receiver_signature = null;
                $req->recorder_signature = null;
                $req->signed_attachment = null;
            }
            $originalStatus = $req->getOriginal('status');
            $actsForOthers = $this->access->actsForOthers(\Auth::user());
            $hasLineChargeable = Schema::hasColumn('stock_requisition_items', 'is_chargeable');
            $saved = DB::transaction(function () use ($req, $request, $originalStatus, $actsForOthers, $hasLineChargeable, $isPayrollDeductible) {
                // กันกรณีมีผู้อนุมัติหรือจ่ายของระหว่างที่กำลังแก้ไข
                $current = StockRequisition::whereKey($req->id)->lockForUpdate()->value('status');
                if ($current !== $originalStatus) {
                    return false;
                }
                $req->save();
                $req->items()->delete();
                foreach ($request->items as $row) {
                    $item = StockItem::find($row['stock_item_id']);
                    $ri = new StockRequisitionItem();
                    $ri->stock_requisition_id = $req->id;
                    $ri->stock_item_id = $row['stock_item_id'];
                    $ri->quantity = $row['quantity'];
                    $ri->unit = $row['unit'] ?? 'ชิ้น';
                    $ri->unit_price = $item ? $item->effectiveGuardDeductPrice() : 0;
                    if ($hasLineChargeable) {
                        $ri->is_chargeable = ($actsForOthers && !$req->isSiteScope() && array_key_exists('is_chargeable', $row))
                            ? filter_var($row['is_chargeable'], FILTER_VALIDATE_BOOLEAN)
                            : $isPayrollDeductible;
                    }
                    $ri->remark = $row['remark'] ?? null;
                    $ri->save();
                }
                if ($hasLineChargeable) {
                    $req->load('items');
                    $req->syncBillingFromItems();
                    $req->save();
                }
                $this->contractEquipment->linkItems($req);

                return true;
            }, 3);
            if (!$saved) {
                return redirect()->back()->with('error', __('สถานะใบเบิกเปลี่ยนไประหว่างแก้ไข กรุณาเปิดใบเบิกใหม่'));
            }

            if ($req->status === 'draft' && $request->input('submit_action') === 'submit') {
                return $this->submitAndShow($req);
            }
            // แก้ใบที่ส่งแล้ว ต้องเริ่มอนุมัติใหม่ตั้งแต่เจ้าหน้าที่คลัง
            if ($req->status === 'submitted') {
                $this->requisitionE2eService->submit($req, \Auth::user());
            }

            $redirect = redirect()->route('stock-requisition.index')->with('success', $needsReapproval
                ? __('แก้ไขใบเบิกแล้ว ต้องอนุมัติใหม่ก่อนจ่ายสินค้า')
                : __('แก้ไขใบเบิกเรียบร้อย'));
            if ($shortageWarnings !== []) {
                $redirect->with('warning', __('ของในคลังไม่พอ: :items เมื่อส่งใบเบิกแล้ว ระบบจะแจ้งจัดซื้อให้', [
                    'items' => implode(', ', $shortageWarnings),
                ]));
            }
            return $redirect;
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete stock requisition')) {
            $id = decrypt($id);
            $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
            if (! $this->access->canView(\Auth::user(), $req)) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if (! $req->canDelete()) {
                return redirect()->back()->with('error', __('สามารถลบได้เฉพาะใบเบิกที่ยังไม่ได้จ่ายสินค้า'));
            }
            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }
            try {
                $req->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
            return redirect()->route('stock-requisition.index')->with('success', __('ลบใบเบิกเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function submit($id)
    {
        $req = $this->findRequisition(decrypt($id));
        if ($req->status !== 'draft') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        if ($this->access->canSubmit(\Auth::user(), $req)) {
            return $this->submitAndShow($req);
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    private function submitAndShow(StockRequisition $req): RedirectResponse
    {
        $this->requisitionE2eService->submit($req, \Auth::user());

        return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('ส่งใบเบิกแล้ว รอเจ้าหน้าที่คลังตรวจ'));
    }

    public function print($id)
    {
        $req = $this->findRequisition(decrypt($id))->load(['requester', 'warehouse', 'items.stockItem']);
        if ($this->access->canView(\Auth::user(), $req)) {
            return view('stock-requisition.print', compact('req'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /** Flow 01: ใบส่งมอบ พร้อมใบเบิกที่มีลายเซ็นผู้อนุมัติแนบท้าย */
    public function deliveryNote($id)
    {
        $req = $this->findRequisition(decrypt($id))->load(['requester', 'warehouse', 'items.stockItem', 'disburser', 'receiver']);
        if (!$this->access->canView(\Auth::user(), $req)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if (!$req->canPrintDeliveryNote()) {
            return redirect()->back()->with('error', __('พิมพ์ใบส่งมอบได้หลังใบเบิกอนุมัติแล้ว'));
        }

        return view('stock-requisition.print', ['req' => $req, 'withDeliveryNote' => true]);
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit stock requisition')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), StockRequisitionSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = decrypt($id);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        if (!$this->access->canView(\Auth::user(), $req)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($req->status !== 'submitted') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }

        $guard = app(WarehouseApprovalGuardService::class);
        $signedRoles = [];
        foreach (array_keys(StockRequisitionSignatureImageService::ROLE_COLUMNS) as $role) {
            $dataUrl = $request->input('signature_' . $role);
            if (is_string($dataUrl) && $dataUrl !== '') {
                try {
                    $guard->assertCanSign($req, $role, (int) \Auth::id());
                    $signedRoles[] = $role;
                } catch (InvalidArgumentException $e) {
                    return redirect()->back()->with('error', $e->getMessage());
                }
            }
        }

        try {
            $this->stockRequisitionSignatureImageService->syncInlineSignatures($req, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        if ($signedRoles !== []) {
            $req->refresh();
            foreach ($signedRoles as $role) {
                $guard->recordSigner($req, $role, (int) \Auth::id());
            }
            $req->save();
        }
        $this->stockRequisitionSignatureImageService->discardSignedAttachmentFile($req->fresh());

        return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function uploadReceived(Request $request, $id)
    {
        $id = decrypt($id);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        if (!$this->access->canActOnReceipt(\Auth::user(), $req)) {
            return redirect()->back()->with('error', __('เฉพาะผู้ขอเบิกเท่านั้นที่ยืนยันรับหรือแจ้งปัญหาการรับสินค้าได้'));
        }
        if ($req->status !== 'disbursed') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        $validator = \Validator::make($request->all(), ['received_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload')]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }
        $file = $request->file('received_attachment');
        $name = \Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('upload/stock-requisition', $name, 'public');
        $req->received_attachment = $name;
        $req->save();
        return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('แนบหลักฐานการรับสินค้าเรียบร้อย'));
    }

    public function disburse($id)
    {
        abort_unless($this->access->canDisburse(\Auth::user()), 403, __('เฉพาะเจ้าหน้าที่คลังเท่านั้นที่บันทึกจ่ายสินค้าได้'));
        $id = decrypt($id);
        $pid = parentId();

        // TOR SYS-02: ห้ามผู้จัดทำ/ผู้ขอจ่ายสินค้าใบเบิกของตนเอง
        $authId = (int) \Auth::id();
        $existingReq = StockRequisition::where('parent_id', $pid)->find($id);
        if ($existingReq
            && ((int) $existingReq->requester_id === $authId
                || ($existingReq->created_by !== null && (int) $existingReq->created_by === $authId))) {
            return redirect()->back()->with('error', __('ไม่สามารถจ่ายสินค้าใบเบิกที่ตนเองจัดทำหรือเป็นผู้ขอได้'));
        }

        try {
            $req = StockRequisition::with('items.stockItem')
                ->where('parent_id', $pid)
                ->findOrFail($id);

            if (!in_array($req->status, ['approved', 'partially_disbursed'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกต้องผ่านการอนุมัติก่อนจึงจะสามารถจ่ายสินค้าได้'));
            }

            $updated = $this->requisitionE2eService->disburse(
                $req,
                (int) \Auth::id(),
                null,
                $req->delivery_method
            );

            return redirect()->route('stock-requisition.show', encrypt($updated->id))->with('success', __('จ่ายสินค้าเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function newSiteCheck(Request $request)
    {
        if (!\Auth::user()->can('manage stock requisition') && !\Auth::user()->can('create purchase request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $warehouses = Warehouse::forDropdown();
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;
        $canManageStock = \Auth::user()->can('manage stock');

        $stockItems = StockItem::where('parent_id', $pid)
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('name')
            ->get();

        $results = [];
        $hasShortage = false;
        if ($request->has('items') && is_array($request->items)) {
            $grouped = collect($request->items)
                ->filter(fn ($r) => !empty($r['stock_item_id']) && (int) ($r['quantity'] ?? 0) > 0)
                ->groupBy('stock_item_id')
                ->map(fn ($g) => $g->sum(fn ($r) => (int) ($r['quantity'] ?? 0)));

            foreach ($grouped as $sid => $requiredQty) {
                $item = StockItem::where('id', (int) $sid)
                    ->where('parent_id', $pid)
                    ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
                    ->first();
                if (!$item) {
                    continue;
                }
                $available = (int) $item->quantity;
                $shortage = max(0, (int) $requiredQty - $available);
                if ($shortage > 0) {
                    $hasShortage = true;
                }
                $results[] = [
                    'stock_item' => $item,
                    'required' => (int) $requiredQty,
                    'available' => $available,
                    'shortage' => $shortage,
                ];
            }
        }

        return view('stock-requisition.new-site-check', compact('warehouses', 'warehouseId', 'stockItems', 'results', 'hasShortage', 'canManageStock'));
    }

    public function createShortagePr(Request $request)
    {
        if (!\Auth::user()->can('create purchase request') && !\Auth::user()->can('create stock requisition')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'items' => 'required|array|min:1',
            'items.*.stock_item_id' => 'required|exists:stock_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'department' => 'nullable|string|max:255',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $pid = parentId();
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;
        $grouped = collect($request->items)
            ->groupBy('stock_item_id')
            ->map(fn ($g) => $g->sum(fn ($r) => (int) ($r['quantity'] ?? 0)));

        $shortages = [];
        foreach ($grouped as $sid => $requiredQty) {
            $item = StockItem::where('id', (int) $sid)
                ->where('parent_id', $pid)
                ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
                ->first();
            if (!$item) {
                continue;
            }
            $shortage = max(0, (int) $requiredQty - (int) $item->quantity);
            if ($shortage > 0) {
                $shortages[] = [
                    'item' => $item,
                    'shortage' => $shortage,
                ];
            }
        }

        if ($shortages === []) {
            return redirect()->back()->with('success', __('สินค้าในคลังเพียงพอทุกรายการ ไม่ต้องสร้างใบขอซื้อ (PR)'));
        }

        $pr = DB::transaction(function () use ($pid, $request, $shortages) {
            $pr = new PurchaseRequest();
            $pr->document_no = PurchaseRequest::generateDocumentNo($pid);
            $pr->reference_no = PurchaseRequest::generateReferenceNo($pid);
            $pr->department = $request->input('department', 'เปิดหน่วยงานใหม่');
            $pr->requester_id = \Auth::id();
            $pr->requester_name = \Auth::user()->name;
            $pr->request_date = now()->toDateString();
            $pr->purchase_reason = __('ของในคลังไม่พอสำหรับเปิดหน่วยงานใหม่');
            $pr->is_vat_applicable = false;
            $pr->status = 'draft';
            $pr->parent_id = $pid;
            $pr->created_by = \Auth::id();
            $pr->save();

            foreach ($shortages as $row) {
                $item = $row['item'];
                $pri = new PurchaseRequestItem();
                $pri->purchase_request_id = $pr->id;
                $pri->stock_item_id = $item->id;
                $pri->item_name = $item->name . ($item->size ? ' (' . $item->size . ')' : '');
                $pri->unit = 'ชิ้น';
                $pri->quantity = $row['shortage'];
                $pri->unit_price = (float) ($item->unit_price ?? 0);
                $pri->required_date = now()->toDateString();
                $pri->save();
            }

            return $pr;
        }, 3);

        return redirect()->route('purchase-request.show', encrypt($pr->id))
            ->with('success', __('สร้างใบขอซื้อ (PR) สำหรับส่วนที่ขาดเรียบร้อย: :ref', ['ref' => $pr->reference_no]));
    }

    public function receive($id)
    {
        $id = decrypt($id);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        if ((int) \Auth::id() !== (int) $req->requester_id) {
            return redirect()->back()->with('error', __('เฉพาะผู้ขอเบิกเท่านั้นที่ยืนยันรับหรือแจ้งปัญหาการรับสินค้าได้'));
        }
        if ($req->disbursed_by !== null && (int) $req->disbursed_by === (int) \Auth::id()) {
            return redirect()->back()->with('error', __('ผู้จ่ายสินค้าไม่สามารถยืนยันรับสินค้าแทนผู้รับได้'));
        }
        if (!in_array($req->status, ['disbursed', 'partially_disbursed'], true)) {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        if (!$req->received_attachment) {
            return redirect()->back()->with('error', __('กรุณาแนบหลักฐานการรับสินค้าก่อนกดรับสินค้า'));
        }

        try {
            $updated = $this->requisitionE2eService->confirmReceipt($req, (int) \Auth::id());
            return redirect()->route('stock-requisition.show', encrypt($updated->id))->with('success', __('บันทึกการรับสินค้าเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function updatePayrollDeduction(Request $request, $id)
    {
        $id = decrypt($id);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        if (! $this->access->canSetPayrollDeduction(\Auth::user(), $req)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'payroll_deduction_mode' => 'required|string|in:full,installment',
            'payroll_deduction_installments' => 'required_if:payroll_deduction_mode,installment|nullable|integer|min:2|max:60',
        ]);

        $mode = $validated['payroll_deduction_mode'];
        $installments = (int) ($validated['payroll_deduction_installments'] ?? 2);

        try {
            $this->stockRequisitionPayrollDeductionService->applySettings($req, $mode, $installments);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('บันทึกการหักเงินเดือนจากใบเบิกแล้ว'));
    }

    /** Feedback #25: จำนวนตามสัญญา เบิกแล้ว และคงเหลือ ใช้ในฟอร์มใบเบิกอุปกรณ์หน้างาน */
    public function contractEquipmentSummary(Request $request, int $contractId): JsonResponse
    {
        abort_unless($this->access->canCreateSiteRequisition(\Auth::user()), 403, __('Permission Denied.'));
        $contract = SecurityEmploymentContract::where('parent_id', parentId())->findOrFail($contractId);

        return response()->json([
            'success' => true,
            'contract' => $contract->only(['id', 'contract_no', 'employer_company_name']),
            'items' => $this->contractEquipment->siteEquipmentQuotaForContract($contract, $request->integer('except') ?: null),
        ]);
    }

    /** @return array<string, mixed> */
    private function scopeFormData(?StockRequisition $req): array
    {
        $canSite = $this->access->canCreateSiteRequisition(\Auth::user());
        $contracts = $quotations = collect();
        if ($canSite) {
            $contracts = SecurityEmploymentContract::where('parent_id', parentId())
                ->where(fn ($q) => $q->where('status', SecurityEmploymentContract::STATUS_PUBLISHED)
                    ->orWhere('customer_sign_status', 'signed')
                    ->when($req?->security_employment_contract_id, fn ($w, $id) => $w->orWhere('id', $id)))
                ->orderByDesc('id')
                ->get(['id', 'contract_no', 'employer_company_name']);
            $quotations = Quotation::where('parent_id', parentId())
                ->where(fn ($q) => $q->where('customer_status', 'accepted')
                    ->when($req?->quotation_id, fn ($w, $id) => $w->orWhere('id', $id)))
                ->orderByDesc('id')
                ->limit(300)
                ->get();
        }

        return ['canCreateSite' => $canSite, 'siteContracts' => $contracts, 'siteQuotations' => $quotations];
    }

    /** @return array<string, string> */
    private function scopeRules(): array
    {
        return [
            'requisition_scope' => 'nullable|in:personal,site',
            'security_employment_contract_id' => 'nullable|integer',
            'quotation_id' => 'nullable|integer',
            'over_contract_reason' => 'nullable|string|max:1000',
            'payment_method' => 'nullable|in:payroll_deduction,cash',
        ];
    }

    private function rejectForm(Request $request, string $field, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $message, 'errors' => [$field => [$message]]], 422)
            : redirect()->back()->with('error', $message)->withErrors([$field => $message])->withInput();
    }

    /**
     * Feedback #24/#25/#27: ประเภทใบเบิก สัญญาที่อ้างอิง โควตา และวิธีชำระ
     *
     * @param  list<int>  $savedItemIds  รายการเดิมของใบ คงไว้ได้แม้คลังเปลี่ยนประเภทสินค้าภายหลัง
     */
    private function applyScope(Request $request, StockRequisition $req, array $savedItemIds = []): RedirectResponse|JsonResponse|null
    {
        $user = \Auth::user();
        $scope = $request->input('requisition_scope') ?: ($req->requisition_scope ?: 'personal');
        $request->merge(['requisition_scope' => $scope]);
        $isSite = $scope === 'site';
        // ใบเดิมที่เป็นของหน้างานอยู่แล้ว ผู้มีสิทธิ์แก้ใบยังแก้ต่อได้
        if ($isSite && !$this->access->canCreateSiteRequisition($user) && !($req->exists && $req->isSiteScope() && $this->access->actsForOthers($user))) {
            abort(403, __('อุปกรณ์หน้างานเบิกได้เฉพาะฝ่ายปฏิบัติการ'));
        }
        if (!$isSite && $request->purpose === 'new_unit' && !$this->access->actsForOthers($user)) {
            return $this->rejectForm($request, 'purpose', __('ใบเบิกสำหรับเปิดหน่วยงานเป็นงานของฝ่ายปฏิบัติการ'));
        }

        $rows = $request->items;
        $wrong = StockItem::with('category')->whereIn('id', array_diff(array_map('intval', array_column($rows, 'stock_item_id')), $savedItemIds))->get()
            ->first(fn (StockItem $item) => !$item->fitsRequisitionScope($scope));
        if ($wrong) {
            return $this->rejectForm($request, 'items', $isSite
                ? __(':item เป็นอุปกรณ์ประจำตัว เบิกในใบเบิกอุปกรณ์หน้างานไม่ได้', ['item' => $wrong->name])
                : __(':item เป็นอุปกรณ์หน้างาน เบิกในใบเบิกอุปกรณ์ประจำตัวไม่ได้', ['item' => $wrong->name]));
        }

        $parentId = (int) $req->parent_id;
        $over = [];
        if ($isSite) {
            $hasReference = $request->filled('security_employment_contract_id') || $request->filled('quotation_id');
            // ใบเก่าก่อนมีการผูกสัญญา แก้ต่อได้โดยไม่ต้องย้อนหาสัญญา
            if (!$hasReference && !($req->exists && $req->isSiteScope() && !$req->security_employment_contract_id && !$req->quotation_id)) {
                return $this->rejectForm($request, 'security_employment_contract_id', __('ใบเบิกอุปกรณ์หน้างานต้องเลือกสัญญาหรือใบเสนอราคา'));
            }
            $contract = $request->filled('security_employment_contract_id')
                ? SecurityEmploymentContract::where('parent_id', $parentId)->find((int) $request->security_employment_contract_id)
                : null;
            $quotation = !$contract && $request->filled('quotation_id')
                ? Quotation::where('parent_id', $parentId)->find((int) $request->quotation_id)
                : null;
            if ($hasReference && !$contract && !$quotation) {
                return $this->rejectForm($request, 'security_employment_contract_id', __('ไม่พบสัญญาหรือใบเสนอราคาที่เลือก'));
            }
            $over = $contract ? $this->contractEquipment->overSiteQuota($contract, $rows, $req->id) : [];
            if ($over !== [] && trim((string) $request->over_contract_reason) === '') {
                return $this->rejectForm($request, 'over_contract_reason', __('เบิกเกินสัญญา: :items กรุณาระบุเหตุผล', ['items' => implode(', ', $over)]));
            }
            $this->contractEquipment->stamp($req, $contract);
            if ($quotation) {
                $req->quotation_id = $quotation->id;
            }
        } else {
            $guard = User::where('parent_id', $parentId)->find((int) $request->requester_id);
            $eligible = $guard ? $this->contractEquipment->eligibleContractsForGuard($guard) : collect();
            // แก้ใบเดิมของผู้เบิกคนเดิมให้คงสัญญาที่เลือกไว้
            $contract = ((int) $req->requester_id === (int) $guard?->id ? $eligible->firstWhere('id', $req->security_employment_contract_id) : null) ?? $eligible->first();
            // เบิกให้ตัวเองเกินสิทธิ์ไม่ได้ ถ้าจำเป็นให้สำนักงานเบิกแทน
            if ($guard && !$this->access->actsForOthers($user)) {
                $overAllowance = $this->contractEquipment->overPersonalAllowance($guard, $contract, $rows, $req->id);
                if ($overAllowance !== []) {
                    return $this->rejectForm($request, 'items', __('เกินสิทธิ์ตามสัญญา: :items กรุณาติดต่อสำนักงาน', ['items' => implode(', ', $overAllowance)]));
                }
            }
            $this->contractEquipment->stamp($req, $contract);
        }

        $req->requisition_scope = $scope;
        $req->is_out_of_contract = $over !== [];
        $req->requires_executive_approval = $over !== [];
        $req->over_contract_reason = $over !== [] ? trim((string) $request->over_contract_reason) : null;
        if (!$isSite && $request->filled('payment_method')) {
            $req->payment_method = $request->payment_method;
        }

        return null;
    }

    private function findRequisition($id): StockRequisition
    {
        return StockRequisition::where('parent_id', parentId())->findOrFail($id);
    }

    /** ผู้ที่เบิกแทนคนอื่นไม่ได้ เป็นผู้เบิกเองเสมอ ไม่ว่าฟอร์มจะส่งชื่อใครมา */
    private function forceOwnRequest(Request $request): void
    {
        if (!$this->access->actsForOthers(\Auth::user())) {
            // ตำแหน่งและสังกัดใช้ค่าจากระบบ ช่องที่ระบบไม่มีข้อมูลใช้ค่าที่กรอก
            $known = array_filter($this->getRequesterDetails([\Auth::id()])[\Auth::id()] ?? []);
            $request->merge(['requester_id' => \Auth::id()]
                + (isset($known['position']) ? ['requester_position' => $known['position']] : [])
                + (isset($known['affiliation']) ? ['requester_affiliation' => $known['affiliation']] : []));
        }
    }

    /**
     * ผู้เบิกให้ตัวเองเลือกไม่ได้ว่าจะหักเงินเดือนหรือไม่ ระบบกำหนดจากวัตถุประสงค์เหมือนฝั่งมือถือ
     *
     * @return array{0: bool, 1: string}
     */
    private function resolveBilling(Request $request): array
    {
        if ($request->input('requisition_scope') === 'site') {
            return [false, 'no_charge'];
        }
        $deductible = $request->purpose !== 'new_unit';
        if ($this->access->actsForOthers(\Auth::user())) {
            if (in_array($request->input('billing_type'), ['chargeable', 'no_charge'], true)) {
                $deductible = $request->input('billing_type') !== 'no_charge';
            } elseif ($request->has('is_payroll_deductible')) {
                $deductible = $request->boolean('is_payroll_deductible');
            }
        }

        return [$deductible, $deductible ? 'chargeable' : 'no_charge'];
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
     * Collect human-readable shortage warnings without blocking requisition creation (Flow 01 -> Flow 02 Shortage PR).
     *
     * @return array<int, string>
     */
    protected function collectStockShortageWarnings(array $items, int $warehouseId, int $parentId): array
    {
        $warnings = [];
        $grouped = collect($items)->groupBy('stock_item_id')->map(fn ($g) => $g->sum(fn ($r) => (int) ($r['quantity'] ?? 0)));
        foreach ($grouped as $stockItemId => $totalQty) {
            $stockItem = StockItem::where('id', $stockItemId)
                ->where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->first();
            if ($stockItem && (int) $stockItem->quantity < $totalQty) {
                $name = $stockItem->name . ($stockItem->size ? ' (' . $stockItem->size . ')' : '');
                // WH-03.3: ผู้เบิกต้องไม่เห็นยอดคงเหลือ
                $warnings[] = \Auth::user()->can('manage stock')
                    ? sprintf('%s (มี %d / ขอเบิก %d)', $name, (int) $stockItem->quantity, (int) $totalQty)
                    : $name;
            }
        }
        return $warnings;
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
                $unit = $stockItem->category?->name ?? 'ชิ้น';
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

    protected function getRequesterDetails($userIds): array
    {
        return app(RequesterProfileService::class)->forUsers($userIds);
    }
}
