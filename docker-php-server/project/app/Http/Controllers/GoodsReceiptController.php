<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\GoodsReceiptSignatureImageService;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GoodsReceiptController extends Controller
{
    public function __construct(
        protected GoodsReceiptSignatureImageService $goodsReceiptSignatureImageService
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
                        ->where('status', 'submitted')
                        ->findOrFail($poId);
                } catch (\Exception $e) {
                    return redirect()->route('goods-receipt.create-from-po')->with('error', __('ไม่พบใบสั่งซื้อ'));
                }
            }
            $warehouses = Warehouse::forDropdown();
            $users = User::where('parent_id', parentId())->orWhere('id', parentId())->orderBy('name')->get()->pluck('name', 'id')->prepend(__('-- เลือก --'), '')->toArray();
            $receivedByPoItem = $po ? GoodsReceiptItem::getReceivedByPoItem($po->id) : [];

            return view('goods-receipt.create', compact('po', 'warehouses', 'users', 'receivedByPoItem'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function createFromPo()
    {
        if (\Auth::user()->can('create goods receipt')) {
            $fullyReceivedIds = PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->where('status', 'submitted')
                ->get()
                ->filter(fn ($po) => $po->isFullyReceived())
                ->pluck('id')
                ->toArray();

            $purchaseOrders = PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->where('status', 'submitted')
                ->when(!empty($fullyReceivedIds), fn ($q) => $q->whereNotIn('id', $fullyReceivedIds))
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return view('goods-receipt.create-from-po', compact('purchaseOrders'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create goods receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), array_merge([
            'receipt_date' => 'required|date',
            'received_by' => ['nullable', Rule::in(array_merge([parentId()], User::where('parent_id', parentId())->pluck('id')->toArray()))],
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.unit' => 'required|string|max:50',
            'items.*.order_quantity' => 'required|numeric|min:0',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], $this->inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        if ($request->filled('purchase_order_id')) {
            try {
                $poId = decrypt($request->purchase_order_id);
                $po = PurchaseOrder::with('items')->where('parent_id', parentId())->where('status', 'submitted')->find($poId);
                if ($po) {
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
                            return redirect()->back()->with('error', __('รายการ :item รับได้สูงสุด :max :unit', ['item' => $poItem->item_name, 'max' => number_format($remaining, 2), 'unit' => $poItem->unit]));
                        }
                    }
                }
            } catch (\Exception $e) {
            }
        }

        $gr = new GoodsReceipt();
        $gr->reference_no = GoodsReceipt::generateReferenceNo(parentId());
        $gr->receipt_date = $request->receipt_date;
        $gr->received_by = $request->received_by ?: null;
        $gr->warehouse_id = $request->warehouse_id ?: null;
        $gr->notes = $request->notes;
        $gr->status = 'draft';
        $gr->parent_id = parentId();
        $gr->created_by = \Auth::id();
        if ($request->filled('purchase_order_id')) {
            try {
                $poId = decrypt($request->purchase_order_id);
                $po = PurchaseOrder::where('parent_id', parentId())->where('status', 'submitted')->find($poId);
                if ($po) {
                    $gr->purchase_order_id = $po->id;
                }
            } catch (\Exception $e) {
            }
        }
        $gr->save();

        foreach ($request->items as $row) {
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
                $poItem = PurchaseOrderItem::find($row['purchase_order_item_id']);
                if ($poItem && $poItem->stock_item_id) {
                    $item->stock_item_id = $poItem->stock_item_id;
                }
            }
            if (!empty($row['stock_item_id'])) {
                $item->stock_item_id = $row['stock_item_id'];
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
            $id = decrypt($id);
            $gr = GoodsReceipt::with(['items', 'purchaseOrder', 'warehouse', 'receivedByUser'])
                ->where('parent_id', parentId())
                ->findOrFail($id);

            return view('goods-receipt.show', compact('gr'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function confirm($id)
    {
        if (!\Auth::user()->can('edit goods receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $gr = GoodsReceipt::with('items')->where('parent_id', parentId())->findOrFail($id);
        if ($gr->status !== 'draft') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        if (!$gr->receiver_signature) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นผู้รับของก่อนกดรับของ'));
        }

        $service = app(StockMovementService::class);
        foreach ($gr->items as $gri) {
            if ($gri->stock_item_id && $gri->received_quantity > 0) {
                try {
                    $service->receive(
                        (int) $gri->stock_item_id,
                        (int) round($gri->received_quantity),
                        null,
                        parentId(),
                        \Auth::id(),
                        (int) $gr->id,
                        'GR ' . $gr->reference_no
                    );
                } catch (\Exception $e) {
                    return redirect()->back()->with('error', __('รายการ :item: :msg', ['item' => $gri->item_name, 'msg' => $e->getMessage()]));
                }
            }
        }
        $gr->status = 'received';
        $gr->save();

        return redirect()->route('goods-receipt.show', encrypt($gr->id))->with('success', __('ยืนยันการรับของเรียบร้อย'));
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit goods receipt')) {
            $id = decrypt($id);
            $gr = GoodsReceipt::with('items')->where('parent_id', parentId())->findOrFail($id);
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
            'receipt_date' => 'required|date',
            'received_by' => ['nullable', Rule::in(array_merge([parentId()], User::where('parent_id', parentId())->pluck('id')->toArray()))],
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.unit' => 'required|string|max:50',
            'items.*.order_quantity' => 'required|numeric|min:0',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], $this->inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $gr->receipt_date = $request->receipt_date;
        $gr->received_by = $request->received_by ?: null;
        $gr->warehouse_id = $request->warehouse_id ?: null;
        $gr->notes = $request->notes;
        $gr->save();

        $gr->items()->delete();
        foreach ($request->items as $row) {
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
                if (empty($row['stock_item_id'])) {
                    $poItem = \App\Models\PurchaseOrderItem::find($row['purchase_order_item_id']);
                    if ($poItem && $poItem->stock_item_id) {
                        $item->stock_item_id = $poItem->stock_item_id;
                    }
                }
            }
            if (!empty($row['stock_item_id'])) {
                $item->stock_item_id = $row['stock_item_id'];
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
        $this->goodsReceiptSignatureImageService->deleteAllStoredFiles($gr);
        $gr->delete();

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
