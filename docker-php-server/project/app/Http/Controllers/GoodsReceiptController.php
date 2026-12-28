<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\GoodsReceiptSignatureImageService;
use App\Services\StockMovementService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class GoodsReceiptController extends Controller
{
    public function __construct(
        protected GoodsReceiptSignatureImageService $goodsReceiptSignatureImageService,
        protected GoodsReceiptService $goodsReceiptService
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage goods receipt')) {
            $query = GoodsReceipt::with(['items', 'purchaseOrder', 'receivedByUser'])
                ->where('parent_id', parentId());
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            $goodsReceipts = $query->orderBy('created_at', 'desc')->paginate(20);

            return view('goods-receipt.index', compact('goodsReceipts'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create(Request $request)
    {
        if (\Auth::user()->can('create goods receipt')) {
            $po = null;
            if ($request->filled('from_po')) {
                try {
                    $poId = decrypt($request->from_po);
                    $po = PurchaseOrder::with('items')
                        ->where('parent_id', parentId())
                        ->whereIn('status', ['submitted', 'emergency_pending_approval'])
                        ->findOrFail($poId);
                } catch (\Exception $e) {
                    return redirect()->route('goods-receipt.create-from-po')->with('error', __('ไม่พบใบสั่งซื้อ'));
                }
            }
            $warehouses = Warehouse::forDropdown();
            $users = User::where('parent_id', parentId())->orWhere('id', parentId())->orderBy('name')->get()->pluck('name', 'id')->prepend(__('-- เลือก --'), '')->toArray();
            $receivedByPoItem = $po ? GoodsReceiptItem::getReceivedByPoItem($po->id) : [];
            $parentGrId = $request->filled('parent_gr_id') ? (int) $request->input('parent_gr_id') : null;

            return view('goods-receipt.create', compact('po', 'warehouses', 'users', 'receivedByPoItem', 'parentGrId'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function createFromPo(Request $request)
    {
        if (\Auth::user()->can('create goods receipt')) {
            $parentGrId = $request->filled('parent_gr_id') ? (int) $request->input('parent_gr_id') : null;
            if ($request->filled('po_id')) {
                $poId = is_numeric($request->po_id) ? (int) $request->po_id : (int) decrypt($request->po_id);
                $params = ['from_po' => encrypt($poId)];
                if ($parentGrId) {
                    $params['parent_gr_id'] = $parentGrId;
                }
                return redirect()->route('goods-receipt.create', $params);
            }

            $fullyReceivedIds = PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->where('status', 'submitted')
                ->get()
                ->filter(fn ($po) => $po->isFullyReceived())
                ->pluck('id')
                ->toArray();

            $purchaseOrders = PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->whereIn('status', ['submitted', 'emergency_pending_approval'])
                ->when(!empty($fullyReceivedIds), fn ($q) => $q->whereNotIn('id', $fullyReceivedIds))
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return view('goods-receipt.create-from-po', compact('purchaseOrders', 'parentGrId'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create goods receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), array_merge([
            'purchase_order_id' => 'required|string',
            'parent_gr_id' => 'nullable|integer|exists:goods_receipts,id',
            'receipt_date' => 'required|date',
            'received_by' => ['nullable', Rule::in(array_merge([parentId()], User::where('parent_id', parentId())->pluck('id')->toArray()))],
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes' => 'nullable|string|max:1000',
            'discrepancy_reason' => 'nullable|string|max:2000',
            'claim_note' => 'nullable|string|max:2000',
            'is_claim_required' => 'sometimes|boolean',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.unit' => 'required|string|max:50',
            'items.*.order_quantity' => 'required|numeric|min:0',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.claim_qty' => 'nullable|numeric|min:0',
            'items.*.quarantine_qty' => 'nullable|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], $this->inlineSignatureRules()), [
            'purchase_order_id.required' => __('ต้องอ้างอิงใบสั่งซื้อ (PO) ก่อนสร้างใบรับของ'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        try {
            $poId = decrypt($request->purchase_order_id);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('รหัสใบสั่งซื้อ (PO) ไม่ถูกต้อง'))->withInput();
        }

        $po = PurchaseOrder::with('items')
            ->where('parent_id', parentId())
            ->whereIn('status', ['submitted', 'emergency_pending_approval'])
            ->find($poId);
        if (!$po) {
            return redirect()->back()->with('error', __('ไม่พบใบสั่งซื้อ (PO) ที่พร้อมรับของ'))->withInput();
        }

        $receivedByPoItem = GoodsReceiptItem::getReceivedByPoItem($po->id);
        foreach ($request->items as $row) {
            $poItemId = $row['purchase_order_item_id'] ?? null;
            if (!$poItemId) {
                continue;
            }
            $poItem = $po->items->firstWhere('id', $poItemId);
            if (!$poItem) {
                continue;
            }
            $orderQty = (float) $poItem->quantity;
            $alreadyReceived = (float) ($receivedByPoItem[$poItemId] ?? 0);
            $remaining = max(0, $orderQty - $alreadyReceived);
            $receivedQty = (float) ($row['received_quantity'] ?? 0);
            if ($receivedQty > $remaining) {
                return redirect()->back()->with('error', __('รายการ :item รับได้สูงสุด :max :unit', ['item' => $poItem->item_name, 'max' => number_format($remaining, 2), 'unit' => $poItem->unit]))->withInput();
            }
        }

        $gr = new GoodsReceipt();
        $gr->reference_no = GoodsReceipt::generateReferenceNo(parentId());
        $gr->purchase_order_id = $po->id;
        $gr->receipt_date = $request->receipt_date;
        $gr->received_by = $request->received_by ?: null;
        $gr->warehouse_id = $request->warehouse_id ?: null;
        $gr->notes = $request->notes;
        $gr->status = 'draft';
        $gr->parent_id = parentId();
        $gr->created_by = \Auth::id();
        if (Schema::hasColumn('goods_receipts', 'discrepancy_reason')) {
            $gr->setAttribute('discrepancy_reason', $request->discrepancy_reason);
        }
        if (Schema::hasColumn('goods_receipts', 'claim_note')) {
            $gr->setAttribute('claim_note', $request->claim_note);
        }
        if (Schema::hasColumn('goods_receipts', 'is_claim_required')) {
            $gr->setAttribute('is_claim_required', $request->boolean('is_claim_required'));
        }
        if (Schema::hasColumn('goods_receipts', 'payment_term_type')) {
            $gr->setAttribute('payment_term_type', $po->payment_term_type ?? 'credit');
        }
        if (Schema::hasColumn('goods_receipts', 'parent_gr_id') && $request->filled('parent_gr_id')) {
            $parentGr = GoodsReceipt::where('parent_id', parentId())->find((int) $request->input('parent_gr_id'));
            if ($parentGr) {
                $gr->setAttribute('parent_gr_id', (int) $parentGr->id);
            }
        }
        $gr->save();

        $hasOrderedQtyCol = Schema::hasColumn('goods_receipt_items', 'ordered_qty');
        $hasBackorderQtyCol = Schema::hasColumn('goods_receipt_items', 'backorder_qty');
        $hasClaimQtyCol = Schema::hasColumn('goods_receipt_items', 'claim_qty');
        $hasQuarantineQtyCol = Schema::hasColumn('goods_receipt_items', 'quarantine_qty');
        $hasInspectionStatusCol = Schema::hasColumn('goods_receipt_items', 'inspection_status');

        foreach ($request->items as $row) {
            $poItem = null;
            $item = new GoodsReceiptItem();
            $item->goods_receipt_id = $gr->id;
            $item->item_name = $row['item_name'];
            $item->unit = $row['unit'];
            $item->order_quantity = $row['order_quantity'];
            $item->received_quantity = $row['received_quantity'];
            $item->unit_price = $row['unit_price'];
            $item->notes = $row['notes'] ?? null;
            if (!empty($row['purchase_order_item_id'])) {
                $item->purchase_order_item_id = $row['purchase_order_item_id'];
                $poItem = $po->items->firstWhere('id', $row['purchase_order_item_id']) ?? PurchaseOrderItem::find($row['purchase_order_item_id']);
                if ($poItem && $poItem->stock_item_id) {
                    $item->stock_item_id = $poItem->stock_item_id;
                }
            }
            if (!empty($row['stock_item_id'])) {
                $item->stock_item_id = $row['stock_item_id'];
            }

            $orderQty = $poItem ? (float) $poItem->quantity : (float) $row['order_quantity'];
            $alreadyReceived = $poItem ? (float) ($receivedByPoItem[$poItem->id] ?? 0) : 0.0;
            $receivedQty = (float) $row['received_quantity'];
            $backorderQty = max(0, $orderQty - $alreadyReceived - $receivedQty);

            if ($hasOrderedQtyCol) {
                $item->setAttribute('ordered_qty', (int) round($orderQty));
            }
            if ($hasBackorderQtyCol) {
                $item->setAttribute('backorder_qty', (int) round($backorderQty));
            }
            if ($hasClaimQtyCol) {
                $item->setAttribute('claim_qty', (int) round((float) ($row['claim_qty'] ?? 0)));
            }
            if ($hasQuarantineQtyCol) {
                $qQty = (int) round((float) ($row['quarantine_qty'] ?? 0));
                $item->setAttribute('quarantine_qty', $qQty);
                if ($hasInspectionStatusCol) {
                    $item->setAttribute('inspection_status', $qQty > 0 ? ($receivedQty > 0 ? 'partial' : 'quarantined') : 'passed');
                }
            }
            $item->save();
        }

        try {
            $this->goodsReceiptSignatureImageService->syncInlineSignatures($gr, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->goodsReceiptSignatureImageService->discardSignedAttachmentFile($gr->fresh());

        return redirect()->route('goods-receipt.edit', encrypt($gr->id))->with('success', __('สร้างใบรับของเรียบร้อย'));
    }

    public function show($id)
    {
        if (\Auth::user()->can('manage goods receipt')) {
            $id = is_numeric($id) ? (int) $id : (int) decrypt($id);
            $gr = GoodsReceipt::with(['items.purchaseOrderItem', 'purchaseOrder.items', 'warehouse', 'receivedByUser', 'verifier', 'parentReceipt'])
                ->where('parent_id', parentId())
                ->findOrFail($id);

            $threeWayService = app(FinanceThreeWayMatchService::class);
            if (Schema::hasColumn('goods_receipts', 'payment_term_type') && empty($gr->payment_term_type)) {
                $gr->payment_term_type = $threeWayService->resolvePaymentTermType($gr);
            }
            $acceptedBreakdown = $threeWayService->calculateAcceptedBreakdown($gr);
            $acceptedAmount = $acceptedBreakdown['grand_total'];
            $goodsReceipt = $gr;

            return view('goods-receipt.show', compact('gr', 'goodsReceipt', 'acceptedAmount', 'acceptedBreakdown'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function confirm($id)
    {
        if (!\Auth::user()->can('edit goods receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $pid = parentId();
        $gr = GoodsReceipt::where('parent_id', $pid)->findOrFail($id);

        // TOR WH-08: ห้ามผู้จัดทำใบรับของยืนยันการรับเอง
        if ($gr->created_by !== null && (int) $gr->created_by === (int) \Auth::id()) {
            return redirect()->back()->with('error', __('ผู้จัดทำเอกสารไม่สามารถยืนยันการรับของเองได้'));
        }

        if ($gr->status !== 'draft') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        if (!$gr->receiver_signature) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นผู้รับของก่อนกดรับของ'));
        }

        try {
            $gr = $this->goodsReceiptService->confirmReceipt($gr, (int) \Auth::id());

            return redirect()->route('goods-receipt.show', encrypt($gr->id))->with('success', __('ยืนยันการรับของเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit goods receipt')) {
            $id = decrypt($id);
            $gr = GoodsReceipt::with(['items', 'parentReceipt'])->where('parent_id', parentId())->findOrFail($id);
            if ($gr->status !== 'draft') {
                return redirect()->route('goods-receipt.show', encrypt($gr->id))->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $warehouses = Warehouse::forDropdown();
            $users = User::where('parent_id', parentId())->orWhere('id', parentId())->orderBy('name')->get()->pluck('name', 'id')->prepend(__('-- เลือก --'), '')->toArray();

            return view('goods-receipt.edit', compact('gr', 'warehouses', 'users'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit goods receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($id);
        if ($gr->status !== 'draft') {
            return redirect()->back()->with('error', __('ไม่สามารถแก้ไขได้'));
        }

        $validator = \Validator::make($request->all(), array_merge([
            'parent_gr_id' => 'nullable|integer|exists:goods_receipts,id',
            'receipt_date' => 'required|date',
            'received_by' => ['nullable', Rule::in(array_merge([parentId()], User::where('parent_id', parentId())->pluck('id')->toArray()))],
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes' => 'nullable|string|max:1000',
            'discrepancy_reason' => 'nullable|string|max:2000',
            'claim_note' => 'nullable|string|max:2000',
            'is_claim_required' => 'sometimes|boolean',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.unit' => 'required|string|max:50',
            'items.*.order_quantity' => 'required|numeric|min:0',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.claim_qty' => 'nullable|numeric|min:0',
            'items.*.quarantine_qty' => 'nullable|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], $this->inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $po = null;
        $receivedByPoItem = [];
        if ($gr->purchase_order_id) {
            $po = PurchaseOrder::with('items')->where('parent_id', parentId())->find($gr->purchase_order_id);
            if ($po) {
                $receivedByPoItem = GoodsReceiptItem::whereHas('goodsReceipt', fn ($q) => $q->where('purchase_order_id', $po->id)->where('status', 'received')->where('id', '!=', $gr->id))
                    ->whereNotNull('purchase_order_item_id')
                    ->selectRaw('purchase_order_item_id, SUM(received_quantity) as total')
                    ->groupBy('purchase_order_item_id')
                    ->pluck('total', 'purchase_order_item_id')
                    ->toArray();

                foreach ($request->items as $row) {
                    $poItemId = $row['purchase_order_item_id'] ?? null;
                    if (!$poItemId) {
                        continue;
                    }
                    $poItem = $po->items->firstWhere('id', $poItemId);
                    if (!$poItem) {
                        continue;
                    }
                    $orderQty = (float) $poItem->quantity;
                    $alreadyReceived = (float) ($receivedByPoItem[$poItemId] ?? 0);
                    $remaining = max(0, $orderQty - $alreadyReceived);
                    $receivedQty = (float) ($row['received_quantity'] ?? 0);
                    if ($receivedQty > $remaining) {
                        return redirect()->back()->with('error', __('รายการ :item รับได้สูงสุด :max :unit', ['item' => $poItem->item_name, 'max' => number_format($remaining, 2), 'unit' => $poItem->unit]))->withInput();
                    }
                }
            }
        }

        $gr->receipt_date = $request->receipt_date;
        $gr->received_by = $request->received_by ?: null;
        $gr->warehouse_id = $request->warehouse_id ?: null;
        $gr->notes = $request->notes;
        if (Schema::hasColumn('goods_receipts', 'discrepancy_reason')) {
            $gr->setAttribute('discrepancy_reason', $request->discrepancy_reason);
        }
        if (Schema::hasColumn('goods_receipts', 'claim_note')) {
            $gr->setAttribute('claim_note', $request->claim_note);
        }
        if (Schema::hasColumn('goods_receipts', 'is_claim_required')) {
            $gr->setAttribute('is_claim_required', $request->boolean('is_claim_required'));
        }
        if (Schema::hasColumn('goods_receipts', 'payment_term_type')) {
            $gr->setAttribute('payment_term_type', $po->payment_term_type ?? 'credit');
        }
        if (Schema::hasColumn('goods_receipts', 'parent_gr_id') && $request->filled('parent_gr_id')) {
            $parentGr = GoodsReceipt::where('parent_id', parentId())->find((int) $request->input('parent_gr_id'));
            if ($parentGr && (int) $parentGr->id !== (int) $gr->id) {
                $gr->setAttribute('parent_gr_id', (int) $parentGr->id);
            }
        }
        $gr->save();

        $hasOrderedQtyCol = Schema::hasColumn('goods_receipt_items', 'ordered_qty');
        $hasBackorderQtyCol = Schema::hasColumn('goods_receipt_items', 'backorder_qty');
        $hasClaimQtyCol = Schema::hasColumn('goods_receipt_items', 'claim_qty');
        $hasQuarantineQtyCol = Schema::hasColumn('goods_receipt_items', 'quarantine_qty');
        $hasInspectionStatusCol = Schema::hasColumn('goods_receipt_items', 'inspection_status');

        $gr->items()->delete();
        foreach ($request->items as $row) {
            $poItem = null;
            $item = new GoodsReceiptItem();
            $item->goods_receipt_id = $gr->id;
            $item->item_name = $row['item_name'];
            $item->unit = $row['unit'];
            $item->order_quantity = $row['order_quantity'];
            $item->received_quantity = $row['received_quantity'];
            $item->unit_price = $row['unit_price'];
            $item->notes = $row['notes'] ?? null;
            if (!empty($row['purchase_order_item_id'])) {
                $item->purchase_order_item_id = $row['purchase_order_item_id'];
                $poItem = $po ? $po->items->firstWhere('id', $row['purchase_order_item_id']) : \App\Models\PurchaseOrderItem::find($row['purchase_order_item_id']);
                if (empty($row['stock_item_id']) && $poItem && $poItem->stock_item_id) {
                    $item->stock_item_id = $poItem->stock_item_id;
                }
            }
            if (!empty($row['stock_item_id'])) {
                $item->stock_item_id = $row['stock_item_id'];
            }

            $orderQty = $poItem ? (float) $poItem->quantity : (float) $row['order_quantity'];
            $alreadyReceived = $poItem ? (float) ($receivedByPoItem[$poItem->id] ?? 0) : 0.0;
            $receivedQty = (float) $row['received_quantity'];
            $backorderQty = max(0, $orderQty - $alreadyReceived - $receivedQty);

            if ($hasOrderedQtyCol) {
                $item->setAttribute('ordered_qty', (int) round($orderQty));
            }
            if ($hasBackorderQtyCol) {
                $item->setAttribute('backorder_qty', (int) round($backorderQty));
            }
            if ($hasClaimQtyCol) {
                $item->setAttribute('claim_qty', (int) round((float) ($row['claim_qty'] ?? 0)));
            }
            if ($hasQuarantineQtyCol) {
                $qQty = (int) round((float) ($row['quarantine_qty'] ?? 0));
                $item->setAttribute('quarantine_qty', $qQty);
                if ($hasInspectionStatusCol) {
                    $item->setAttribute('inspection_status', $qQty > 0 ? ($receivedQty > 0 ? 'partial' : 'quarantined') : 'passed');
                }
            }
            $item->save();
        }

        try {
            $this->goodsReceiptSignatureImageService->syncInlineSignatures($gr, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->goodsReceiptSignatureImageService->discardSignedAttachmentFile($gr->fresh());

        return redirect()->route('goods-receipt.index')->with('success', __('แก้ไขใบรับของเรียบร้อย'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete goods receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($id);
        if ($gr->status !== 'draft') {
            return redirect()->back()->with('error', __('สามารถลบเฉพาะใบรับของแบบร่างเท่านั้น'));
        }
        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }
        try {
            $gr->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('goods-receipt.index')->with('success', __('ลบใบรับของเรียบร้อย'));
    }

    public function print($id)
    {
        if (\Auth::user()->can('manage goods receipt')) {
            $id = decrypt($id);
            $gr = GoodsReceipt::with(['items', 'purchaseOrder', 'receivedByUser'])
                ->where('parent_id', parentId())
                ->findOrFail($id);

            return view('goods-receipt.print', compact('gr'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /**
     * @return array<string, string>
     */
    private function inlineSignatureRules(): array
    {
        return [
            'signature_receiver' => 'nullable|string|max:750000',
            'signature_clear_receiver' => 'nullable|in:0,1',
        ];
    }
}
