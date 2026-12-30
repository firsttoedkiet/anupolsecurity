<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\PurchaseRequestSignatureImageService;
use App\Services\Warehouse\ProcurementNotifier;
use App\Services\Warehouse\PurchaseRequestSigners;
use App\Services\WarehouseApprovalGuardService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PurchaseRequestController extends Controller
{
    public function __construct(
        protected PurchaseRequestSignatureImageService $purchaseRequestSignatureImageService,
        protected WarehouseApprovalGuardService $approvalGuardService,
        protected ProcurementNotifier $procurementNotifier,
        protected ApproverSignatureService $approverSignatureService
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage purchase request')) {
            $query = PurchaseRequest::with(['requester', 'items'])
                ->where('parent_id', parentId());
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง
            $purchaseRequests = applyListSearchSort(
                $query,
                $request,
                ['document_no' => true, 'reference_no' => true, 'requester_name' => true, 'department' => true],
                ['document_no', 'reference_no', 'department', 'requester_name', 'request_date', 'status', 'created_at', 'id',
                    'total_amount' => static fn ($q, string $dir) => $q->orderByGrandTotal($dir)],
                'created_at', 'desc'
            )->paginate(20)->withQueryString();
            return view('purchase-request.index', compact('purchaseRequests'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        if (\Auth::user()->can('create purchase request')) {
            $users = User::where('parent_id', parentId())->orderBy('name')->get()->pluck('name', 'id');
            $users->prepend(__('Select'), '');
            $stockItems = StockItem::with(['category', 'warehouse'])
                ->where('parent_id', parentId())
                ->whereNotNull('warehouse_id')
                ->orderBy('name')
                ->get();
            $stockItemsJson = $stockItems->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                'code' => $i->equipment_code,
                'unit_price' => (float) $i->unit_price,
            ])->values()->toJson();
            $categories = StockCategory::forDropdown();
            $categoryShowSize = StockCategory::whereIn('id', array_keys($categories))
                ->get()->pluck('show_size', 'id')->toArray();
            $warehouses = Warehouse::forDropdown(null, 'new');
            $canCreateStock = \Auth::user()->can('create stock');
            return view('purchase-request.create', compact('users', 'stockItems', 'stockItemsJson', 'categories', 'categoryShowSize', 'warehouses', 'canCreateStock'));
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
        if (\Auth::user()->can('create purchase request')) {
            // WPF-01: ปุ่มบันทึกและส่งใช้สิทธิ์เดียวกับปุ่มส่งในหน้ารายละเอียด
            $submitNow = $request->input('submit_action') === 'submit';
            if ($submitNow && !\Auth::user()->can('edit purchase request')) {
                return redirect()->back()->with('error', __('Permission Denied.'))->withInput();
            }
            $validator = \Validator::make($request->all(), [
                'department' => 'required|string|max:255',
                'requester_id' => 'required|exists:users,id',
                'request_date' => 'required|date',
                'purchase_reason' => 'required|string|max:1000',
                'is_vat_applicable' => 'sometimes|boolean',
                'items' => 'required|array|min:1',
                'items.*.stock_item_id' => 'required|exists:stock_items,id',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.unit_price' => 'required|numeric|min:0',
                'items.*.required_date' => 'required|date',
            ], $this->quantityMessages());
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $user = User::find($request->requester_id);
            $pr = new PurchaseRequest();
            $pr->document_no = PurchaseRequest::generateDocumentNo(parentId());
            $pr->reference_no = PurchaseRequest::generateReferenceNo(parentId());
            $pr->department = $request->department;
            $pr->requester_id = $request->requester_id;
            $pr->requester_name = $user->name ?? null;
            $pr->request_date = $request->request_date;
            $pr->purchase_reason = $request->purchase_reason;
            $pr->is_vat_applicable = $request->boolean('is_vat_applicable');
            $pr->status = 'draft';
            $pr->parent_id = parentId();
            $pr->created_by = \Auth::id();
            $pr->save();

            foreach ($request->items as $row) {
                $si = StockItem::find($row['stock_item_id']);
                $item = new PurchaseRequestItem();
                $item->purchase_request_id = $pr->id;
                $item->stock_item_id = $row['stock_item_id'];
                $item->item_name = $si->name . ($si->size ? ' (' . $si->size . ')' : '');
                $item->unit = $row['unit'] ?? 'ชิ้น';
                $item->quantity = $row['quantity'];
                $item->unit_price = $row['unit_price'];
                $item->required_date = $row['required_date'];
                $item->save();
            }

            if ($submitNow) {
                return $this->submit(encrypt($pr->id));
            }

            return redirect()->route('purchase-request.edit', encrypt($pr->id))->with('success', __('สร้างใบขอสั่งซื้อเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show($id)
    {
        if (\Auth::user()->can('manage purchase request')) {
            $id = decrypt($id);
            $pr = PurchaseRequest::with(['requester', 'items', 'preparerSigner', 'reviewerSigner', 'approverSigner', 'creator'])
                ->where('parent_id', parentId())
                ->findOrFail($id);
            $signers = app(PurchaseRequestSigners::class)->for($pr);
            return view('purchase-request.show', compact('pr', 'signers'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit purchase request')) {
            $id = decrypt($id);
            $pr = PurchaseRequest::with('items')->where('parent_id', parentId())->findOrFail($id);
            if ($pr->status !== 'draft') {
                return redirect()->route('purchase-request.show', encrypt($pr->id))->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $users = User::where('parent_id', parentId())->orderBy('name')->get()->pluck('name', 'id');
            $users->prepend(__('Select'), '');
            $stockItems = StockItem::with(['category', 'warehouse'])
                ->where('parent_id', parentId())
                ->whereNotNull('warehouse_id')
                ->orderBy('name')
                ->get();
            $stockItemsJson = $stockItems->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                'code' => $i->equipment_code,
                'unit_price' => (float) $i->unit_price,
            ])->values()->toJson();
            $categories = StockCategory::forDropdown();
            $categoryShowSize = StockCategory::whereIn('id', array_keys($categories))
                ->get()->pluck('show_size', 'id')->toArray();
            $warehouses = Warehouse::forDropdown(null, 'new');
            $canCreateStock = \Auth::user()->can('create stock');
            return view('purchase-request.edit', compact('pr', 'users', 'stockItems', 'stockItemsJson', 'categories', 'categoryShowSize', 'warehouses', 'canCreateStock'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit purchase request')) {
            $id = decrypt($id);
            $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
            if ($pr->status !== 'draft') {
                return redirect()->back()->with('error', __('ไม่สามารถแก้ไขได้'));
            }
            $validator = \Validator::make($request->all(), [
                'department' => 'required|string|max:255',
                'requester_id' => 'required|exists:users,id',
                'request_date' => 'required|date',
                'purchase_reason' => 'required|string|max:1000',
                'is_vat_applicable' => 'sometimes|boolean',
                'items' => 'required|array|min:1',
                'items.*.stock_item_id' => 'required|exists:stock_items,id',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.unit_price' => 'required|numeric|min:0',
                'items.*.required_date' => 'required|date',
            ], $this->quantityMessages());
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }

            $user = User::find($request->requester_id);
            $pr->department = $request->department;
            $pr->requester_id = $request->requester_id;
            $pr->requester_name = $user->name ?? null;
            $pr->request_date = $request->request_date;
            $pr->purchase_reason = $request->purchase_reason;
            $pr->is_vat_applicable = $request->boolean('is_vat_applicable');
            $pr->save();

            $pr->items()->delete();
            foreach ($request->items as $row) {
                $si = StockItem::find($row['stock_item_id']);
                $item = new PurchaseRequestItem();
                $item->purchase_request_id = $pr->id;
                $item->stock_item_id = $row['stock_item_id'];
                $item->item_name = $si->name . ($si->size ? ' (' . $si->size . ')' : '');
                $item->unit = $row['unit'] ?? 'ชิ้น';
                $item->quantity = $row['quantity'];
                $item->unit_price = $row['unit_price'];
                $item->required_date = $row['required_date'];
                $item->save();
            }

            if ($request->input('submit_action') === 'submit') {
                return $this->submit(encrypt($pr->id));
            }

            return redirect()->route('purchase-request.index')->with('success', __('แก้ไขใบขอสั่งซื้อเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete purchase request')) {
            $id = decrypt($id);
            $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
            if ($pr->status !== 'draft') {
                return redirect()->back()->with('error', __('สามารถลบเฉพาะใบขอสั่งซื้อแบบร่างเท่านั้น'));
            }
            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }
            try {
                $pr->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
            return redirect()->route('purchase-request.index')->with('success', __('ลบใบขอสั่งซื้อเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function submit($id)
    {
        if (\Auth::user()->can('edit purchase request')) {
            $id = decrypt($id);
            $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
            if ($pr->status !== 'draft') {
                return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
            }
            if (trim((string) $pr->purchase_reason) === '') {
                return redirect()->route('purchase-request.edit', encrypt($pr->id))->with('error', __('กรุณาระบุเหตุผลในการจัดซื้อก่อนส่งอนุมัติ'));
            }
            // ลายเซ็นผู้จัดทำมาจากโปรไฟล์ของคนที่กดส่ง ถ้าไม่ได้ตั้งไว้เอกสารแสดงชื่อแทน
            $signature = $this->approverSignatureService->copyToDocument(\Auth::user(), 'upload/purchase-request/pads');
            $pr->preparer_signature = $signature;
            $this->approvalGuardService->recordSigner($pr, 'preparer', (int) \Auth::id());
            $pr->reject_reason = null;
            $pr->status = 'pending';
            $pr->save();
            $this->procurementNotifier->requestSubmitted($pr);
            return redirect()->route('purchase-request.show', encrypt($pr->id))->with([
                'success' => __('ส่งใบขอซื้อให้หัวหน้าคลังอนุมัติแล้ว'),
                'warning' => $signature === null ? ApproverSignatureService::missingNotice() : null,
            ]);
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('approve purchase request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), PurchaseRequestSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = decrypt($id);
        $userId = (int) \Auth::id();
        $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
        if ($pr->status !== 'pending') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        if ($pr->isMaker($userId)) {
            return redirect()->back()->with('error', __('ผู้จัดทำเอกสารไม่สามารถอนุมัติรายการของตนเองได้'));
        }
        try {
            $this->approvalGuardService->assertCanSign($pr, 'approver', $userId, 'approve purchase request');
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        $signature = null;
        if ($request->filled('signature_approver')) {
            try {
                // รับเฉพาะช่องผู้อนุมัติ ช่องอื่นลงแทนกันไม่ได้
                $this->purchaseRequestSignatureImageService->syncInlineSignatures($pr, new Request($request->only('signature_approver')));
            } catch (ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
            }
            $signature = $pr->approver_signature;
        } else {
            $signature = $this->approverSignatureService->copyToDocument(\Auth::user(), 'upload/purchase-request/pads');
        }
        $this->purchaseRequestSignatureImageService->discardSignedAttachmentFile($pr->fresh());
        $pr->refresh();
        $pr->approver_signature = $signature;
        $this->approvalGuardService->recordSigner($pr, 'approver', $userId);
        $pr->status = 'submitted';
        $pr->reject_reason = null;
        $pr->save();
        $this->procurementNotifier->requestApproved($pr);

        return redirect()->route('purchase-request.show', encrypt($pr->id))->with([
            'success' => __('อนุมัติใบขอซื้อแล้ว ส่งต่อให้จัดซื้อออกใบสั่งซื้อ'),
            'warning' => $signature === null ? ApproverSignatureService::missingNotice() : null,
        ]);
    }

    public function reject(Request $request, $id)
    {
        $id = is_numeric($id) ? (int) $id : (int) decrypt($id);
        $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
        $user = \Auth::user();

        if ($pr->status !== 'pending') {
            return redirect()->back()->with('error', __('สถานะไม่ถูกต้อง'));
        }
        if (!$user->can('approve purchase request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($pr->isMaker((int) $user->id)) {
            return redirect()->back()->with('error', __('ผู้จัดทำเอกสารไม่สามารถส่งกลับแก้ไขรายการของตนเองได้'));
        }

        $reason = trim((string) $request->input('reject_reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', __('กรุณาระบุหมายเหตุ / เหตุผลที่ส่งกลับแก้ไข'));
        }

        $pr->status = 'rejected';
        $pr->reject_reason = $reason;
        $pr->save();
        $this->procurementNotifier->requestRejected($pr);

        return redirect()->route('purchase-request.show', encrypt($pr->id))->with('success', __('ส่งกลับแก้ไขใบขอสั่งซื้อเรียบร้อย'));
    }

    public function print($id)
    {
        // ผู้ทำใบสั่งซื้อเปิดดูใบขอซื้อที่อ้างอิงจากหน้าใบสั่งซื้อได้
        if (\Auth::user()->canAny(['manage purchase request', 'manage purchase order', 'create purchase order', 'approve purchase order'])) {
            $id = decrypt($id);
            $pr = PurchaseRequest::with(['requester', 'items', 'preparerSigner', 'reviewerSigner', 'approverSigner', 'creator'])
                ->where('parent_id', parentId())
                ->findOrFail($id);
            $signers = app(PurchaseRequestSigners::class)->for($pr);
            return view('purchase-request.print', compact('pr', 'signers'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
