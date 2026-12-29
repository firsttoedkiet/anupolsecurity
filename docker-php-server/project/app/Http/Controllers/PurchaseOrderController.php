<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\StockItem;
use App\Models\Vendor;
use App\Services\GoodsReceiptService;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\PurchaseOrderService;
use App\Services\PurchaseOrderSignatureImageService;
use App\Services\Warehouse\ProcurementNotifier;
use App\Services\Warehouse\PurchaseOrderSigners;
use App\Services\Warehouse\PurchaseRequestOrderingService;
use App\Services\Warehouse\WarehouseNotifier;
use App\Services\WarehouseApprovalGuardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PurchaseOrderController extends Controller
{
    public function __construct(
        protected PurchaseOrderService $purchaseOrderService,
        protected PurchaseOrderSignatureImageService $purchaseOrderSignatureImageService,
        protected WarehouseApprovalGuardService $approvalGuardService,
        protected GoodsReceiptService $goodsReceiptService,
        protected ApproverSignatureService $approverSignatureService
    ) {
    }
    public function index(Request $request)
    {
        if (\Auth::user()->can('manage purchase order')) {
            $query = PurchaseOrder::with('items')
                ->where('parent_id', parentId());
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง
            $purchaseOrders = applyListSearchSort(
                $query,
                $request,
                ['document_no' => true, 'reference_no' => true, 'to' => true],
                ['document_no', 'reference_no', 'to', 'order_date', 'status', 'created_at', 'id',
                    'sub_total' => static fn ($q, string $dir) => $q->orderByNetAmount($dir)],
                'created_at', 'desc'
            )->paginate(20)->withQueryString();
            return view('purchase-order.index', compact('purchaseOrders'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create(Request $request)
    {
        if (\Auth::user()->can('create purchase order')) {
            $pr = null;
            if ($request->filled('from_pr')) {
                try {
                    $prId = decrypt($request->from_pr);
                    $pr = PurchaseRequest::with('items')
                        ->where('parent_id', parentId())
                        ->where('status', 'submitted')
                        ->findOrFail($prId);
                } catch (\Exception $e) {
                    return redirect()->route('purchase-order.create-from-pr')->with('error', __('ไม่พบใบขอสั่งซื้อ'));
                }
                $pr->load('purchaseOrders.items');
                $remaining = app(PurchaseRequestOrderingService::class)->remainingItems($pr);
                if ($remaining->isEmpty() && $pr->items->isNotEmpty()) {
                    return redirect()->route('purchase-order.create-from-pr')->with('error', __('ใบขอซื้อนี้ออกใบสั่งซื้อครบแล้ว สั่งซ้ำไม่ได้'));
                }
                $pr->setRelation('items', $remaining);
            } elseif (!config('warehouse.emergency_po_enabled')) {
                return redirect()->route('purchase-order.create-from-pr');
            }
            $vendors = Schema::hasTable('vendors') ? Vendor::forDropdown(parentId())->toArray() : [];
            $stockItems = StockItem::where('parent_id', parentId())
                ->orderBy('name')
                ->get(['id', 'equipment_code', 'name', 'size', 'unit_price']);
            if (!\Auth::user()->can('view stock cost price') && !\Auth::user()->can('create purchase order')) {
                $stockItems->each(fn ($item) => $item->unit_price = 0);
            }

            return view('purchase-order.create', compact('pr', 'vendors', 'stockItems'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /** หน้าเลือกใบขอซื้อ หน้ารายการใบสั่งซื้อเรียกแบบ ?modal=1 เพื่อแสดงในหน้าต่างเดียวกัน */
    public function createFromPr(Request $request)
    {
        if (\Auth::user()->can('create purchase order')) {
            $purchaseRequests = PurchaseRequest::with(['items', 'requester'])
                ->where('parent_id', parentId())
                ->whereIn('id', app(PurchaseRequestOrderingService::class)->openRequestIds((int) parentId()))
                ->orderBy('created_at', 'desc')
                ->get();
            $view = $request->ajax() || $request->boolean('modal')
                ? 'purchase-order.partials.pr-picker-table'
                : 'purchase-order.create-from-pr';

            return view($view, compact('purchaseRequests'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /** @return array<string, string> */
    private function quantityMessages(): array
    {
        return [
            'items.*.quantity.integer' => __('จำนวนสินค้าต้องเป็นจำนวนเต็ม'),
            'items.*.quantity.min' => __('จำนวนสินค้าต้องไม่น้อยกว่า 1'),
        ];
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create purchase order')) {
            // WPF-01: ปุ่มบันทึกและส่งใช้สิทธิ์เดียวกับปุ่มส่งในหน้ารายละเอียด
            $submitNow = $request->input('submit_action') === 'submit';
            if ($submitNow && !\Auth::user()->can('edit purchase order')) {
                return redirect()->back()->with('error', __('Permission Denied.'))->withInput();
            }
            $validator = \Validator::make($request->all(), [
                'to' => 'required|string|max:500',
                'vendor_id' => 'nullable|integer',
                'is_emergency' => 'sometimes|boolean',
                'emergency_reason' => 'required_if:is_emergency,1|nullable|string|max:2000',
                'order_date' => 'required|date',
                'is_vat_applicable' => 'sometimes|boolean',
                'delivery_date' => 'nullable|date',
                'delivery_location' => 'nullable|string|max:500',
                'payment_terms' => 'nullable|string|max:500',
                'payment_term_type' => 'nullable|in:credit,cod',
                'credit_days' => 'nullable|integer|min:0|max:365',
                'notes' => 'nullable|string|max:1000',
                'proposer' => 'nullable|string|max:255',
                'store_address' => 'nullable|string|max:500',
                'store_phone' => 'nullable|string|max:50',
                'items' => 'required|array|min:1',
                'items.*.item_name' => 'required|string|max:255',
                'items.*.unit' => 'required|string|max:50',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.unit_price' => 'required|numeric|min:0',
            ], $this->quantityMessages());
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
            }

            $isEmergency = $request->boolean('is_emergency');
            if ($isEmergency && !config('warehouse.emergency_po_enabled')) {
                return redirect()->back()->with('error', __('ปิดใช้ใบสั่งซื้อฉุกเฉินอยู่ กรุณาออกใบสั่งซื้อจากใบขอซื้อที่อนุมัติแล้ว'))->withInput();
            }

            // Flow 02: ใบสั่งซื้อปกติต้องอ้างอิงใบขอซื้อที่อนุมัติแล้ว
            $approvedPr = null;
            if (!$isEmergency) {
                try {
                    $approvedPr = PurchaseRequest::where('parent_id', parentId())->where('status', 'submitted')->find(decrypt((string) $request->purchase_request_id));
                } catch (\Exception $e) {
                }
                if (!$approvedPr) {
                    return redirect()->route('purchase-order.create-from-pr')->with('error', __('ใบสั่งซื้อต้องอ้างอิงใบขอซื้อที่อนุมัติแล้ว กรุณาเลือกใบขอซื้อก่อน'));
                }
            }

            try {
                $po = DB::transaction(function () use ($request, $approvedPr, $isEmergency) {
                    if ($approvedPr) {
                        // ล็อกใบขอซื้อ กันสองคนออกใบสั่งซื้อจากใบเดียวกันพร้อมกัน
                        $lockedPr = PurchaseRequest::lockForUpdate()->findOrFail($approvedPr->id);
                        app(PurchaseRequestOrderingService::class)->assertCanOrder($lockedPr, $request->items);
                    }

                    $po = new PurchaseOrder();
                    $po->document_no = PurchaseOrder::generateDocumentNo(parentId());
                    $po->reference_no = PurchaseOrder::generateReferenceNo(parentId());
                    $po->to = $request->to;
                    $po->order_date = $request->order_date;
                    $po->is_vat_applicable = $request->boolean('is_vat_applicable');
                    $po->delivery_date = $request->delivery_date;
                    $po->delivery_location = $request->delivery_location;
                    $po->payment_terms = $request->payment_terms;
                    $paymentTermType = $request->input('payment_term_type', 'credit');
                    if (!in_array($paymentTermType, ['credit', 'cod'], true)) {
                        $paymentTermType = 'credit';
                    }
                    if (Schema::hasColumn('purchase_orders', 'payment_term_type')) {
                        $po->setAttribute('payment_term_type', $paymentTermType);
                    }
                    if (Schema::hasColumn('purchase_orders', 'credit_days')) {
                        $po->setAttribute(
                            'credit_days',
                            $paymentTermType === 'credit'
                                ? ($request->filled('credit_days') ? (int) $request->input('credit_days') : 30)
                                : null
                        );
                    }
                    $po->notes = $request->notes;
                    $po->proposer = $request->proposer;
                    $po->store_address = $request->store_address;
                    $po->store_phone = $request->store_phone;
                    // PO ฉุกเฉินส่งขออนุมัติย้อนหลังทันที เว้นแต่ผู้ใช้เลือกบันทึกแบบร่าง
                    $sendEmergency = $isEmergency && $request->input('submit_action') !== 'draft';
                    $po->status = $sendEmergency ? 'emergency_pending_approval' : 'draft';
                    $po->parent_id = parentId();
                    $po->created_by = \Auth::id();
                    if (Schema::hasColumn('purchase_orders', 'vendor_id')) {
                        $po->setAttribute('vendor_id', $request->filled('vendor_id') ? (int) $request->vendor_id : null);
                    }
                    if (Schema::hasColumn('purchase_orders', 'is_emergency')) {
                        $po->setAttribute('is_emergency', $isEmergency);
                    }
                    if (Schema::hasColumn('purchase_orders', 'emergency_reason')) {
                        $po->setAttribute('emergency_reason', $isEmergency ? $request->emergency_reason : null);
                    }
                    if ($sendEmergency && Schema::hasColumn('purchase_orders', 'emergency_requested_at')) {
                        $po->setAttribute('emergency_requested_at', now());
                        $po->setAttribute('emergency_overdue_notified_at', null);
                    }
                    $po->purchase_request_id = $approvedPr?->id;
                    $po->save();

                    foreach ($request->items as $row) {
                        $item = new PurchaseOrderItem();
                        $item->purchase_order_id = $po->id;
                        $item->item_name = $row['item_name'];
                        $item->unit = $row['unit'];
                        $item->quantity = $row['quantity'];
                        $item->unit_price = $row['unit_price'];
                        if (!empty($row['stock_item_id'])) {
                            $item->stock_item_id = $row['stock_item_id'];
                        }
                        $item->save();
                    }

                    return $po;
                });
            } catch (InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage())->withInput();
            }
            $sendEmergency = $po->status === 'emergency_pending_approval';

            if ($sendEmergency) {
                // ข้อ 8: แจ้งผู้บริหารทันทีเมื่อออกใบสั่งซื้อฉุกเฉิน
                app(ProcurementNotifier::class)->emergencyOrderSubmitted($po->fresh(['items', 'creator']));
                return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('สร้างใบสั่งซื้อฉุกเฉินเรียบร้อย (รอการอนุมัติย้อนหลัง)'));
            }

            if ($submitNow) {
                return $this->submit(encrypt($po->id));
            }

            return redirect()->route('purchase-order.edit', encrypt($po->id))->with('success', __('สร้างใบสั่งซื้อเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show($id)
    {
        if (\Auth::user()->can('manage purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::with(['items', 'purchaseRequest', 'sentToVendorBy', 'closeRequests.requester', 'closeRequests.headApprover', 'closeRequests.executiveApprover', 'closeRequests.rejector'])
                ->where('parent_id', parentId())
                ->findOrFail($id);
            $signers = app(PurchaseOrderSigners::class)->for($po);
            return view('purchase-order.show', compact('po', 'signers'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function submit($id)
    {
        if (\Auth::user()->can('edit purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);
            if ($po->status !== 'draft') {
                return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
            }
            // PO ฉุกเฉินที่แก้ไขหลังไม่อนุมัติ ต้องกลับไปขออนุมัติย้อนหลังเหมือนเดิม
            if ($po->is_emergency) {
                $po->status = 'emergency_pending_approval';
                if (Schema::hasColumn('purchase_orders', 'emergency_requested_at')) {
                    $po->setAttribute('emergency_requested_at', now());
                    $po->setAttribute('emergency_overdue_notified_at', null);
                }
                $po->save();
                app(ProcurementNotifier::class)->emergencyOrderSubmitted($po->fresh(['items', 'creator']));

                return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งใบสั่งซื้อฉุกเฉินขออนุมัติย้อนหลังแล้ว'));
            }
            $po->status = 'pending';
            $po->save();
            app(ProcurementNotifier::class)->orderSubmitted($po);
            return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งใบสั่งซื้อให้หัวหน้าคลังอนุมัติแล้ว'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /** Flow 02: ผู้บริหารอนุมัติแล้ว คลังส่งใบสั่งซื้อให้ผู้ขาย จากนั้นจึงรับของได้ */
    public function sendToVendor(Request $request, $id)
    {
        if (!\Auth::user()->can('edit purchase order') && !\Auth::user()->can('create purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = is_numeric($id) ? (int) $id : (int) decrypt($id);

        try {
            $po = DB::transaction(function () use ($id) {
                $po = PurchaseOrder::where('parent_id', parentId())->lockForUpdate()->findOrFail($id);
                if ($po->status !== 'approved') {
                    throw new InvalidArgumentException(__('ส่งให้ผู้ขายได้เฉพาะใบสั่งซื้อที่ผู้บริหารอนุมัติแล้ว'));
                }
                $po->status = 'submitted';
                $po->sent_to_vendor_by = (int) \Auth::id();
                $po->sent_to_vendor_at = now();
                $po->save();
                $this->finalizeApprovedPurchaseOrder($po);

                return $po;
            });
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งใบสั่งซื้อให้ผู้ขายเรียบร้อยแล้ว'));
    }

    /**
     * Run post-approval hooks (Expense + VendorItemPrice) after a PO reaches 'submitted'.
     * Called when the warehouse sends the PO to the vendor and when an emergency PO is approved.
     */
    public function finalizeApprovedPurchaseOrder(PurchaseOrder $po): void
    {
        $freshPo = $po->fresh(['items']);
        if (!$freshPo) {
            return;
        }
        $this->purchaseOrderService->recordExpenseOnApproval($freshPo);
        $this->purchaseOrderService->recordVendorItemPrices($freshPo);
    }

    /**
     * ลงลายเซ็นผู้อนุมัติ ใช้รูปที่วาดส่งมา ถ้าไม่มีใช้ลายเซ็นในโปรไฟล์ คืน null เมื่อไม่ได้ตั้งไว้ เอกสารจะแสดงชื่อแทน
     *
     * @throws ValidationException
     */
    private function placeApproverSignature(PurchaseOrder $po, Request $request): ?string
    {
        $drawn = $request->filled('signature_order_approver');
        if ($drawn) {
            $this->purchaseOrderSignatureImageService->syncInlineSignatures($po, new Request($request->only('signature_order_approver')));
        }
        $this->purchaseOrderSignatureImageService->discardSignedAttachmentFile($po->fresh());
        $po->refresh();
        if (!$drawn) {
            $po->order_approver_signature = $this->approverSignatureService->copyToDocument(\Auth::user(), 'upload/purchase-order/pads');
        }

        return $po->order_approver_signature;
    }

    public function saveSignatures(Request $request, $id)
    {
        $validator = \Validator::make($request->all(), PurchaseOrderSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = is_numeric($id) ? (int) $id : (int) decrypt($id);
        $po = PurchaseOrder::with('items')->where('parent_id', parentId())->findOrFail($id);
        $user = \Auth::user();
        $userId = (int) \Auth::id();

        // Enforce 2-tier approval flow (B4): never jump directly from 'pending' to 'submitted'.
        if ($po->status === 'pending') {
            if (!$user->can('approve purchase order')) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if ((int) $po->created_by === $userId) {
                return redirect()->back()->with('error', __('ผู้สร้างใบสั่งซื้อไม่สามารถอนุมัติใบสั่งซื้อของตนเองได้'));
            }

            try {
                $signature = $this->placeApproverSignature($po, $request);
            } catch (ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
            }

            if (Schema::hasColumn('purchase_orders', 'head_approved_by')) {
                $po->head_approved_by = $userId;
            }
            if (Schema::hasColumn('purchase_orders', 'head_approved_at')) {
                $po->head_approved_at = now();
            }
            $po->head_approver_signature = null;
            if ($signature !== null) {
                // เก็บสำเนาแยก เพราะไฟล์เดิมจะถูกลบเมื่อผู้บริหารเซ็น
                $copy = 'warehouse/signatures/po-head-' . $po->id . '-' . \Str::uuid() . '.png';
                if (\Storage::disk('public')->exists($signature) && \Storage::disk('public')->copy($signature, $copy)) {
                    $po->head_approver_signature = $copy;
                }
            }
            $po->status = 'pending_executive_approval';
            $po->save();
            app(ProcurementNotifier::class)->orderHeadApproved($po);

            return redirect()->route('purchase-order.show', encrypt($po->id))->with([
                'success' => __('หัวหน้าคลังลงนามอนุมัติแล้ว ส่งต่อรอผู้บริหารอนุมัติ'),
                'warning' => $signature === null ? ApproverSignatureService::missingNotice() : null,
            ]);
        }

        if ($po->status === 'pending_executive_approval') {
            if (!$user->can('executive approve purchase order')) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if ((int) $po->created_by === $userId) {
                return redirect()->back()->with('error', __('ผู้สร้างใบสั่งซื้อไม่สามารถอนุมัติใบสั่งซื้อของตนเองได้'));
            }
            if ($po->head_approved_by !== null && (int) $po->head_approved_by === $userId) {
                return redirect()->back()->with('error', __('ผู้อนุมัติระดับหัวหน้าคลังไม่สามารถอนุมัติในขั้นตอนผู้บริหารซ้ำได้'));
            }

            try {
                $this->approvalGuardService->assertCanSign($po, 'order_approver', $userId);
            } catch (InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage())->withInput();
            }

            try {
                $signature = $this->placeApproverSignature($po, $request);
            } catch (ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
            }

            $this->approvalGuardService->recordSigner($po, 'order_approver', $userId);
            if (Schema::hasColumn('purchase_orders', 'executive_approved_by')) {
                $po->executive_approved_by = $userId;
            }
            if (Schema::hasColumn('purchase_orders', 'executive_approved_at')) {
                $po->executive_approved_at = now();
            }
            $po->executive_approver_signature = $signature;
            // ค่าใช้จ่ายและราคาผู้ขายบันทึกตอนคลังส่งใบสั่งซื้อให้ผู้ขาย ดู sendToVendor()
            $po->status = 'approved';
            $po->save();
            app(ProcurementNotifier::class)->orderApproved($po);

            return redirect()->route('purchase-order.show', encrypt($po->id))->with([
                'success' => __('ผู้บริหารอนุมัติใบสั่งซื้อเรียบร้อยแล้ว พร้อมส่งผู้ขาย'),
                'warning' => $signature === null ? ApproverSignatureService::missingNotice() : null,
            ]);
        }

        return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::with('items')->where('parent_id', parentId())->findOrFail($id);
            if ($po->status !== 'draft') {
                return redirect()->route('purchase-order.show', encrypt($po->id))->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $vendors = Schema::hasTable('vendors') ? Vendor::forDropdown(parentId())->toArray() : [];
            $stockItems = StockItem::where('parent_id', parentId())
                ->orderBy('name')
                ->get(['id', 'equipment_code', 'name', 'size', 'unit_price']);
            if (!\Auth::user()->can('view stock cost price') && !\Auth::user()->can('create purchase order')) {
                $stockItems->each(fn ($item) => $item->unit_price = 0);
            }

            return view('purchase-order.edit', compact('po', 'vendors', 'stockItems'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);
            if ($po->status !== 'draft') {
                return redirect()->back()->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $validator = \Validator::make($request->all(), [
                'to' => 'required|string|max:500',
                'order_date' => 'required|date',
                'is_vat_applicable' => 'sometimes|boolean',
                'delivery_date' => 'nullable|date',
                'delivery_location' => 'nullable|string|max:500',
                'payment_terms' => 'nullable|string|max:500',
                'payment_term_type' => 'nullable|in:credit,cod',
                'credit_days' => 'nullable|integer|min:0|max:365',
                'notes' => 'nullable|string|max:1000',
                'proposer' => 'nullable|string|max:255',
                'items' => 'required|array|min:1',
                'items.*.item_name' => 'required|string|max:255',
                'items.*.unit' => 'required|string|max:50',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.unit_price' => 'required|numeric|min:0',
                'store_address' => 'nullable|string|max:500',
                'store_phone' => 'nullable|string|max:50',
            ], $this->quantityMessages());
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }
            if ($po->purchaseRequest) {
                try {
                    app(PurchaseRequestOrderingService::class)->assertCanOrder($po->purchaseRequest, $request->items, (int) $po->id);
                } catch (InvalidArgumentException $e) {
                    return redirect()->back()->with('error', $e->getMessage())->withInput();
                }
            }

            $po->to = $request->to;
            $po->order_date = $request->order_date;
            $po->is_vat_applicable = $request->boolean('is_vat_applicable');
            $po->delivery_date = $request->delivery_date;
            $po->delivery_location = $request->delivery_location;
            $po->payment_terms = $request->payment_terms;
            if (Schema::hasColumn('purchase_orders', 'payment_term_type') && $request->has('payment_term_type')) {
                $paymentTermType = $request->input('payment_term_type', 'credit');
                if (!in_array($paymentTermType, ['credit', 'cod'], true)) {
                    $paymentTermType = 'credit';
                }
                $po->setAttribute('payment_term_type', $paymentTermType);
                if (Schema::hasColumn('purchase_orders', 'credit_days')) {
                    $po->setAttribute(
                        'credit_days',
                        $paymentTermType === 'credit'
                            ? ($request->filled('credit_days') ? (int) $request->input('credit_days') : 30)
                            : null
                    );
                }
            } elseif (Schema::hasColumn('purchase_orders', 'credit_days') && $request->filled('credit_days')) {
                $po->setAttribute('credit_days', (int) $request->input('credit_days'));
            }
            $po->notes = $request->notes;
            $po->proposer = $request->proposer;
            $po->store_address = $request->store_address;
            $po->store_phone = $request->store_phone;
            if (Schema::hasColumn('purchase_orders', 'vendor_id')) {
                $po->setAttribute('vendor_id', $request->filled('vendor_id') ? (int) $request->vendor_id : null);
            }
            $po->save();

            $po->items()->delete();
            foreach ($request->items as $row) {
                $item = new PurchaseOrderItem();
                $item->purchase_order_id = $po->id;
                $item->item_name = $row['item_name'];
                $item->unit = $row['unit'];
                $item->quantity = $row['quantity'];
                $item->unit_price = $row['unit_price'];
                if (!empty($row['stock_item_id'])) {
                    $item->stock_item_id = $row['stock_item_id'];
                }
                $item->save();
            }

            if ($request->input('submit_action') === 'submit') {
                return $this->submit(encrypt($po->id));
            }

            return redirect()->route('purchase-order.index')->with('success', __('แก้ไขใบสั่งซื้อเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function destroy($id)
    {
        if (! \Auth::user()->can('delete purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $id = decrypt($id);
            $po = PurchaseOrder::where('parent_id', parentId())->find($id);
            if ($po === null) {
                throw new InvalidArgumentException(__('ไม่พบข้อมูล'));
            }
            if (\App\Models\GoodsReceipt::where('purchase_order_id', $po->id)->exists()) {
                throw new InvalidArgumentException(__('ไม่สามารถลบได้ เนื่องจากมีใบรับของที่เกี่ยวข้อง'));
            }

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            $po->void($reason, (int) \Auth::id());
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchase-order.index')->with('success', __('ลบใบสั่งซื้อเรียบร้อย'));
    }

    public function reject(Request $request, $id)
    {
        $id = is_numeric($id) ? (int) $id : (int) decrypt($id);
        $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);
        $user = \Auth::user();
        $userId = (int) \Auth::id();

        if ($po->status === 'emergency_pending_approval') {
            return $this->rejectEmergency($request, (int) $po->id);
        }

        if (!in_array($po->status, ['pending', 'pending_executive_approval'], true)) {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }

        if ($po->status === 'pending_executive_approval') {
            if (!$user->can('executive approve purchase order')) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if ((int) $po->created_by === $userId) {
                return redirect()->back()->with('error', __('ผู้สร้างใบสั่งซื้อไม่สามารถปฏิเสธหรืออนุมัติใบสั่งซื้อของตนเองได้'));
            }
            if ($po->head_approved_by !== null && (int) $po->head_approved_by === $userId) {
                return redirect()->back()->with('error', __('ผู้อนุมัติระดับหัวหน้าคลังไม่สามารถดำเนินการในขั้นตอนผู้บริหารซ้ำได้'));
            }
        } else {
            if (!$user->can('approve purchase order')) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if ((int) $po->created_by === $userId) {
                return redirect()->back()->with('error', __('ผู้สร้างใบสั่งซื้อไม่สามารถปฏิเสธหรืออนุมัติใบสั่งซื้อของตนเองได้'));
            }
        }

        $reason = trim((string) $request->input('reject_reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', __('กรุณาระบุเหตุผลที่ไม่อนุมัติ'));
        }

        $po->status = 'rejected';
        $po->reject_reason = $reason;
        $po->save();
        app(ProcurementNotifier::class)->orderRejected($po);

        return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ปฏิเสธคำขอเรียบร้อย'));
    }

    /**
     * ไม่อนุมัติ PO ฉุกเฉินย้อนหลัง ของที่รับแล้วยังอยู่ในสต็อก แต่จ่ายเงินไม่ได้จนกว่าจะอนุมัติ
     */
    private function rejectEmergency(Request $request, int $id)
    {
        if (!\Auth::user()->can('approve emergency purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), ['reject_reason' => 'required|string|max:2000'], [
            'reject_reason.required' => __('กรุณาระบุเหตุผลที่ไม่อนุมัติ'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        try {
            $po = DB::transaction(function () use ($request, $id) {
                $po = PurchaseOrder::where('parent_id', parentId())->lockForUpdate()->findOrFail($id);
                if ($po->status !== 'emergency_pending_approval') {
                    throw new InvalidArgumentException(__('สถานะไม่ถูกต้อง'));
                }
                $this->approvalGuardService->assertCanSign($po, 'order_approver', (int) \Auth::id());
                $po->status = 'rejected';
                $po->reject_reason = trim((string) $request->input('reject_reason'));
                $po->save();

                return $po;
            });
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        app(WarehouseNotifier::class)->send(
            $po->created_by ? (int) $po->created_by : null,
            'ใบสั่งซื้อฉุกเฉินไม่ได้รับอนุมัติ',
            'PO ' . $po->reference_no . ' ไม่ได้รับอนุมัติ เหตุผล: ' . $po->reject_reason,
            route('purchase-order.show', encrypt($po->id)),
            'purchase_order',
            (int) $po->id
        );

        return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ไม่อนุมัติใบสั่งซื้อฉุกเฉินแล้ว'));
    }

    public function approveEmergency($id)
    {
        if (!\Auth::user()->can('approve emergency purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);

        try {
            $po = DB::transaction(function () use ($id) {
                $po = PurchaseOrder::with('items')->where('parent_id', parentId())->lockForUpdate()->findOrFail($id);
                if ($po->status !== 'emergency_pending_approval') {
                    throw new InvalidArgumentException(__('สถานะไม่ถูกต้อง'));
                }
                $this->approvalGuardService->assertCanSign($po, 'order_approver', (int) \Auth::id());
                $this->approvalGuardService->recordSigner($po, 'order_approver', (int) \Auth::id());
                $po->order_approver_signature = $this->approverSignatureService->copyToDocument(\Auth::user(), 'upload/purchase-order/pads');
                if (Schema::hasColumn('purchase_orders', 'emergency_approved_by')) {
                    $po->setAttribute('emergency_approved_by', (int) \Auth::id());
                }
                if (Schema::hasColumn('purchase_orders', 'emergency_approved_at')) {
                    $po->setAttribute('emergency_approved_at', now());
                }
                $po->status = 'submitted';
                $po->save();

                return $po;
            });
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $this->finalizeApprovedPurchaseOrder($po);
        $this->goodsReceiptService->closeFullyReceived($po, (int) \Auth::id());

        return redirect()->route('purchase-order.show', encrypt($po->id))->with([
            'success' => __('อนุมัติใบสั่งซื้อฉุกเฉินเรียบร้อย'),
            'warning' => $po->order_approver_signature === null ? ApproverSignatureService::missingNotice() : null,
        ]);
    }

    public function confirmReceived($id)
    {
        if (!\Auth::user()->can('edit goods receipt') && !\Auth::user()->can('edit purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $po = PurchaseOrder::with('items')->where('parent_id', parentId())->findOrFail($id);

        // รับของต้องบันทึกผลตรวจคุณภาพในใบรับของก่อนเสมอ
        return redirect()->route('goods-receipt.create', ['from_po' => encrypt($po->id)]);
    }

    public function closePartial(Request $request, $id)
    {
        // ข้อ 4: คลังขอปิดแบบรับไม่ครบ (การเงินขอปิดไม่ได้ จึงใช้ edit purchase order หรือ manage stock)
        if (!\Auth::user()->can('edit purchase order') && !\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'closed_reason' => 'required|string|max:2000',
        ], [
            'closed_reason.required' => __('กรุณาระบุเหตุผลการขอปิดใบสั่งซื้อแบบรับไม่ครบ'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = decrypt($id);
        $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);

        try {
            app(\App\Services\Warehouse\PurchaseOrderCloseService::class)->requestClose(
                $po,
                (int) \Auth::id(),
                (string) $request->input('closed_reason')
            );
            return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งคำขอปิดใบสั่งซื้อแบบรับไม่ครบเรียบร้อย รอหัวหน้าคลังพิจารณา'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function approveCloseRequest(Request $request, int $closeRequestId)
    {
        $closeRequest = \App\Models\PurchaseOrderCloseRequest::where('parent_id', parentId())->findOrFail($closeRequestId);
        $tier = $closeRequest->status === 'pending_executive' ? 'executive' : 'head';

        if ($tier === 'head' && !\Auth::user()->can('approve purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($tier === 'executive' && !\Auth::user()->can('executive approve purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $updated = app(\App\Services\Warehouse\PurchaseOrderCloseService::class)->approveClose(
                $closeRequest,
                (int) \Auth::id(),
                $tier,
                $request->input('note')
            );
            $msg = $updated->status === 'approved'
                ? __('ผู้บริหารอนุมัติปิดใบสั่งซื้อแบบรับไม่ครบเรียบร้อยแล้ว')
                : __('หัวหน้าคลังอนุมัติคำขอปิดแล้ว ส่งต่อรอผู้บริหารพิจารณา');
            return redirect()->route('purchase-order.show', encrypt($updated->purchase_order_id))->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectCloseRequest(Request $request, int $closeRequestId)
    {
        $closeRequest = \App\Models\PurchaseOrderCloseRequest::where('parent_id', parentId())->findOrFail($closeRequestId);
        $canHead = $closeRequest->status === 'pending_head' && \Auth::user()->can('approve purchase order');
        $canExec = $closeRequest->status === 'pending_executive' && \Auth::user()->can('executive approve purchase order');
        if (!$canHead && !$canExec) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reason = trim((string) $request->input('reject_reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', __('กรุณาระบุเหตุผลการไม่อนุมัติคำขอปิดใบสั่งซื้อ'));
        }

        try {
            $updated = app(\App\Services\Warehouse\PurchaseOrderCloseService::class)->rejectClose(
                $closeRequest,
                (int) \Auth::id(),
                $reason
            );
            return redirect()->route('purchase-order.show', encrypt($updated->purchase_order_id))->with('success', __('ไม่อนุมัติคำขอปิดใบสั่งซื้อแล้ว ใบสั่งซื้อยังคงรอรับของต่อ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancelCloseRequest(int $closeRequestId)
    {
        if (!\Auth::user()->can('edit purchase order') && !\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $closeRequest = \App\Models\PurchaseOrderCloseRequest::where('parent_id', parentId())->findOrFail($closeRequestId);
        try {
            $updated = app(\App\Services\Warehouse\PurchaseOrderCloseService::class)->cancelClose($closeRequest, (int) \Auth::id());
            return redirect()->route('purchase-order.show', encrypt($updated->purchase_order_id))->with('success', __('ยกเลิกคำขอปิดใบสั่งซื้อแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function print($id)
    {
        if (\Auth::user()->can('manage purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->findOrFail($id);
            $signers = app(PurchaseOrderSigners::class)->for($po);
            return view('purchase-order.print', compact('po', 'signers'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
