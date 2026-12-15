<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Services\PurchaseOrderService;
use App\Services\PurchaseOrderSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PurchaseOrderController extends Controller
{
    public function __construct(
        protected PurchaseOrderService $purchaseOrderService,
        protected PurchaseOrderSignatureImageService $purchaseOrderSignatureImageService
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
            $purchaseOrders = $query->orderBy('created_at', 'desc')->paginate(20);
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
            }
            return view('purchase-order.create', compact('pr'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function createFromPr()
    {
        if (\Auth::user()->can('create purchase order')) {
            $purchaseRequests = PurchaseRequest::with('items')
                ->where('parent_id', parentId())
                ->where('status', 'submitted')
                ->orderBy('created_at', 'desc')
                ->paginate(20);
            return view('purchase-order.create-from-pr', compact('purchaseRequests'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create purchase order')) {
            $validator = \Validator::make($request->all(), [
                'to' => 'required|string|max:500',
                'order_date' => 'required|date',
                'is_vat_applicable' => 'sometimes|boolean',
                'delivery_date' => 'nullable|date',
                'delivery_location' => 'nullable|string|max:500',
                'payment_terms' => 'nullable|string|max:500',
                'notes' => 'nullable|string|max:1000',
                'proposer' => 'nullable|string|max:255',
                'store_address' => 'nullable|string|max:500',
                'store_phone' => 'nullable|string|max:50',
                'items' => 'required|array|min:1',
                'items.*.item_name' => 'required|string|max:255',
                'items.*.unit' => 'required|string|max:50',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_price' => 'required|numeric|min:0',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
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
            $po->notes = $request->notes;
            $po->proposer = $request->proposer;
            $po->store_address = $request->store_address;
            $po->store_phone = $request->store_phone;
            $po->status = 'draft';
            $po->parent_id = parentId();
            $po->created_by = \Auth::id();
            if ($request->filled('purchase_request_id')) {
                try {
                    $prId = decrypt($request->purchase_request_id);
                    $pr = PurchaseRequest::where('parent_id', parentId())->where('status', 'submitted')->find($prId);
                    if ($pr) {
                        $po->purchase_request_id = $prId;
                    }
                } catch (\Exception $e) {
                }
            }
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

            return redirect()->route('purchase-order.edit', encrypt($po->id))->with('success', __('สร้างใบสั่งซื้อเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show($id)
    {
        if (\Auth::user()->can('manage purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::with(['items', 'purchaseRequest'])
                ->where('parent_id', parentId())
                ->findOrFail($id);
            return view('purchase-order.show', compact('po'));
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
            $po->status = 'pending';
            $po->save();
            return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งใบสั่งซื้อเรียบร้อย กรุณาลงลายเซ็นผู้อนุมัติในเอกสาร'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), PurchaseOrderSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = decrypt($id);
        $po = PurchaseOrder::with('items')->where('parent_id', parentId())->findOrFail($id);
        if ($po->status !== 'pending') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }

        try {
            $this->purchaseOrderSignatureImageService->syncInlineSignatures($po, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->purchaseOrderSignatureImageService->discardSignedAttachmentFile($po->fresh());
        $po->refresh();
        if (!$this->purchaseOrderSignatureImageService->hasApproverSignature($po)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นผู้อนุมัติ'))->withInput();
        }
        $po->status = 'submitted';
        $po->save();

        $this->purchaseOrderService->recordExpenseOnApproval($po->fresh());

        return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งเอกสารเรียบร้อย'));
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::with('items')->where('parent_id', parentId())->findOrFail($id);
            if ($po->status !== 'draft') {
                return redirect()->route('purchase-order.show', encrypt($po->id))->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            return view('purchase-order.edit', compact('po'));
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
                'notes' => 'nullable|string|max:1000',
                'proposer' => 'nullable|string|max:255',
                'items' => 'required|array|min:1',
                'items.*.item_name' => 'required|string|max:255',
                'items.*.unit' => 'required|string|max:50',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_price' => 'required|numeric|min:0',
                'store_address' => 'nullable|string|max:500',
                'store_phone' => 'nullable|string|max:50',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $po->to = $request->to;
            $po->order_date = $request->order_date;
            $po->is_vat_applicable = $request->boolean('is_vat_applicable');
            $po->delivery_date = $request->delivery_date;
            $po->delivery_location = $request->delivery_location;
            $po->payment_terms = $request->payment_terms;
            $po->notes = $request->notes;
            $po->proposer = $request->proposer;
            $po->store_address = $request->store_address;
            $po->store_phone = $request->store_phone;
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
            $this->purchaseOrderService->deletePurchaseOrder(decrypt($id), parentId());
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchase-order.index')->with('success', __('ลบใบสั่งซื้อเรียบร้อย'));
    }

    public function reject(Request $request, $id)
    {
        if (\Auth::user()->can('edit purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);
            if (!in_array($po->status, ['draft', 'pending'])) {
                return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
            }
            $po->status = 'rejected';
            $po->reject_reason = $request->reject_reason;
            $po->save();
            return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ปฏิเสธคำขอเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function print($id)
    {
        if (\Auth::user()->can('manage purchase order')) {
            $id = decrypt($id);
            $po = PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->findOrFail($id);
            return view('purchase-order.print', compact('po'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
