<?php

namespace App\Http\Controllers;

use App\Models\AssetTransfer;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptInvoiceRevision;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\StockCount;
use App\Models\StockRequisition;
use App\Models\UniformReturn;
use App\Models\UnitAssetRegister;
use App\Models\User;
use App\Services\AssetTransferWorkflowService;
use App\Services\PurchaseRequestSignatureImageService;
use App\Services\StockCountService;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\StockRequisitionAccess;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use App\Services\Warehouse\ProcurementNotifier;
use App\Services\Warehouse\StockRequisitionDeductionCapService;
use App\Services\Warehouse\WarehouseSignatureStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class WarehouseE2eController extends Controller
{
    public function __construct(
        protected StockRequisitionE2eService $reqE2e,
        protected StockRequisitionAccess $access,
        protected UniformReturnService $uniformReturnService,
        protected AssetTransferWorkflowService $assetTransferWorkflow,
        protected StockCountService $stockCountService,
        protected FinanceThreeWayMatchService $threeWayMatchService,
        protected WarehouseSignatureStorage $signatureStorage
    ) {
    }

    // ==================== FLOW 01: Stock Requisition E2E ====================

    /** ลำดับอนุมัติใบเบิก: เจ้าหน้าที่คลัง → หัวหน้าคลัง → ผู้บริหาร แต่ละคนทำได้เฉพาะขั้นของตัวเอง */
    private function requisitionForTier(string $tier, $id): StockRequisition
    {
        abort_unless($this->access->approvalTier(Auth::user()) === $tier, 403, __('คุณไม่มีสิทธิ์อนุมัติใบเบิกในขั้นนี้'));

        return StockRequisition::where('parent_id', parentId())->findOrFail($this->resolveId($id));
    }

    /** หมายเหตุไม่บังคับกรอก */
    private function approvalNote(Request $request): ?string
    {
        return $request->validate(['approval_note' => 'nullable|string|max:2000'])['approval_note'] ?? null;
    }

    /** ใช้ลายเซ็นที่วาด ถ้าไม่ได้วาดใช้ลายเซ็นในโปรไฟล์ ถ้าไม่มีทั้งคู่คืน null และเอกสารจะแสดงชื่อแทน */
    private function approvalSignature(Request $request, string $field): ?string
    {
        if (!$request->filled($field)) {
            return app(ApproverSignatureService::class)->copyToDocument(Auth::user(), 'warehouse/signatures');
        }

        return $this->signatureStorage->store($request->input($field), 'warehouse/signatures');
    }

    public function staffApproveRequisition(Request $request, $id)
    {
        $req = $this->requisitionForTier(StockRequisitionAccess::TIER_STAFF, $id);
        $note = $this->approvalNote($request);

        try {
            $updated = $this->reqE2e->staffApprove($req, (int) Auth::id(), $this->approvalSignature($request, 'signature_staff'), $note);

            return redirect()->route('stock-requisition.show', encrypt($updated->id))->with('success', __('ตรวจใบเบิกแล้ว ส่งต่อหัวหน้าคลังอนุมัติ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function headApproveRequisition(Request $request, $id)
    {
        $req = $this->requisitionForTier(StockRequisitionAccess::TIER_HEAD, $id);
        $note = $this->approvalNote($request);

        try {
            $signature = $this->approvalSignature($request, 'signature_head');
            $itemChargeable = is_array($request->input('item_chargeable')) ? $request->input('item_chargeable') : [];
            $updated = $this->reqE2e->headApprove($req, (int) Auth::id(), $signature, null, $note, $itemChargeable);
            $msg = $updated->status === 'pending_executive_approval'
                ? __('หัวหน้าคลังอนุมัติแล้ว ส่งต่อผู้บริหารอนุมัติ')
                : __('หัวหน้าคลังอนุมัติใบเบิกเรียบร้อยแล้ว');
            return redirect()->route('stock-requisition.show', encrypt($updated->id))->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function executiveApproveRequisition(Request $request, $id)
    {
        $req = $this->requisitionForTier(StockRequisitionAccess::TIER_EXECUTIVE, $id);
        $note = $this->approvalNote($request);

        try {
            $signature = $this->approvalSignature($request, 'signature_executive');
            $updated = $this->reqE2e->executiveApprove($req, (int) Auth::id(), $signature, $note);
            return redirect()->route('stock-requisition.show', encrypt($updated->id))->with('success', __('ผู้บริหารอนุมัติใบเบิกเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function confirmReceiptRequisition(Request $request, $id)
    {
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        if ((int) $req->requester_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', __('เฉพาะผู้ขอเบิกเท่านั้นที่ยืนยันรับหรือแจ้งปัญหาการรับสินค้าได้'));
        }
        if ($req->disbursed_by !== null && (int) $req->disbursed_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้จ่ายสินค้าไม่สามารถยืนยันรับสินค้าแทนผู้รับได้'));
        }

        try {
            $updated = $this->reqE2e->confirmReceipt($req, (int) Auth::id());
            return redirect()->route('stock-requisition.show', encrypt($updated->id))->with('success', $updated->status === 'completed'
                ? __('ยืนยันรับสินค้าเรียบร้อยแล้ว')
                : __('ยืนยันรับสินค้ารอบนี้แล้ว รอคลังจ่ายส่วนที่เหลือ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectRequisition(Request $request, int $id)
    {
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);

        // ส่งกลับได้เฉพาะผู้ที่ใบเบิกกำลังรออยู่ในขั้นนั้น
        $stage = $req->approvalStage();
        if ($stage === null) {
            return redirect()->back()->with('error', __('สามารถปฏิเสธได้เฉพาะใบเบิกที่ยังไม่ได้อนุมัติหรือจ่ายสินค้า'));
        }
        abort_unless($this->access->approvalTier(Auth::user()) === $stage, 403, __('คุณไม่มีสิทธิ์อนุมัติใบเบิกในขั้นนี้'));
        $validated = $request->validate(['rejection_reason' => 'required|string|max:2000']);

        if ((int) $req->created_by === (int) Auth::id() || (int) $req->requester_id === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้ขอเบิกไม่สามารถอนุมัติหรือปฏิเสธคำขอเบิกของตนเองได้'));
        }

        try {
            $this->reqE2e->reject($req, (int) Auth::id(), $validated['rejection_reason']);
            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('ปฏิเสธและส่งกลับใบเบิกให้ผู้ขอแก้ไขแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function disburseRequisition(Request $request, int $id)
    {
        abort_unless($this->access->canDisburse(Auth::user()), 403, __('เฉพาะเจ้าหน้าที่คลังเท่านั้นที่บันทึกจ่ายสินค้าได้'));
        $validated = $request->validate([
            'delivery_method' => 'nullable|in:office,post,courier',
            'items' => 'nullable|array',
            'items.*' => 'integer|min:0',
        ]);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        if (in_array((int) Auth::id(), [(int) $req->requester_id, (int) $req->created_by], true)) {
            return redirect()->back()->with('error', __('ไม่สามารถจ่ายสินค้าใบเบิกที่ตนเองจัดทำหรือเป็นผู้ขอได้'));
        }

        try {
            $this->reqE2e->disburse(
                $req,
                (int) Auth::id(),
                $validated['items'] ?? null,
                $validated['delivery_method'] ?? null
            );
            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('บันทึกการจ่ายสินค้าเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reportDiscrepancy(Request $request, int $id)
    {
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);

        if ((int) $req->requester_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', __('เฉพาะผู้ขอเบิกเท่านั้นที่ยืนยันรับหรือแจ้งปัญหาการรับสินค้าได้'));
        }
        if ($req->disbursed_by !== null && (int) $req->disbursed_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้จ่ายสินค้าไม่สามารถแจ้งปัญหาการรับสินค้าแทนผู้รับได้'));
        }

        $validated = $request->validate([
            'discrepancy_type' => 'required|in:short,shortage,wrong_item,both',
            'discrepancy_notes' => 'required|string|max:2000',
            'received_qty' => 'nullable|array',
            'received_qty.*' => 'integer|min:0',
            'items' => 'nullable|array',
            'items.*.received_qty' => 'nullable|integer|min:0',
            'discrepancy_received_items' => 'nullable',
        ]);

        $receivedQtyMap = $validated['received_qty'] ?? [];
        if (!empty($validated['items']) && is_array($validated['items'])) {
            foreach ($validated['items'] as $itemId => $itemData) {
                if (is_array($itemData) && array_key_exists('received_qty', $itemData) && $itemData['received_qty'] !== null && $itemData['received_qty'] !== '') {
                    $receivedQtyMap[$itemId] = (int) $itemData['received_qty'];
                }
            }
        }

        try {
            $this->reqE2e->reportDiscrepancy(
                $req,
                (int) Auth::id(),
                $validated['discrepancy_type'],
                $receivedQtyMap,
                $validated['discrepancy_notes'],
                $request->input('discrepancy_received_items')
            );
            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('บันทึกแจ้งรับสินค้าไม่ครบ/ไม่ถูกต้องและแจ้งคลังแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** คลังตรวจและยืนยันรายการที่ผู้เบิกแจ้งว่าขาดหรือผิด */
    public function checkDiscrepancy(Request $request, int $id)
    {
        abort_unless($this->access->canDisburse(Auth::user()), 403, __('เฉพาะเจ้าหน้าที่คลังเท่านั้นที่ทำขั้นตอนนี้ได้'));
        $validated = $request->validate([
            'discrepancy_type' => 'required|in:short,wrong_item,both',
            'discrepancy_check_note' => 'required|string|max:2000',
            'received_qty' => 'required|array',
            'received_qty.*' => 'required|integer|min:0',
        ]);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->reqE2e->confirmDiscrepancyCheck(
                $req,
                (int) Auth::id(),
                $validated['discrepancy_type'],
                array_map('intval', $validated['received_qty']),
                $validated['discrepancy_check_note']
            );
            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('บันทึกผลตรวจและแจ้งผู้เบิกแล้ว กรุณาเลือกวิธีแก้'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function resolveDiscrepancy(Request $request, int $id)
    {
        abort_unless($this->access->canDisburse(Auth::user()), 403, __('เฉพาะเจ้าหน้าที่คลังเท่านั้นที่ทำขั้นตอนนี้ได้'));
        $validated = $request->validate([
            'resolution_action' => 'required|in:resolved,reissue,shortage_pr',
            'resolution_notes' => 'nullable|string|max:2000',
        ]);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->reqE2e->resolveDiscrepancy($req, (int) Auth::id(), $validated['resolution_action'], $validated['resolution_notes'] ?? null);
            // ของทดแทนยังไม่ถูกส่งในขั้นนี้ ข้อความต้องบอกงานที่เหลือ
            $message = match (true) {
                $validated['resolution_action'] === 'shortage_pr' => __('เปิดใบขอซื้อของที่ขาดและแจ้งจัดซื้อแล้ว'),
                $req->fresh()->status === 'partially_disbursed' => __('บันทึกวิธีแก้แล้ว กรุณาเตรียมของและเลือกช่องทางจัดส่ง'),
                default => __('บันทึกการแก้ไขรายการไม่ถูกต้องเรียบร้อยแล้ว'),
            };

            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', $message);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function createShortagePr(int $id)
    {
        if (!Auth::user()->can('manage stock') && !Auth::user()->can('create purchase request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);

        try {
            $pr = $this->reqE2e->createShortagePrFromRequisition($req, (int) Auth::id());
            return redirect()->route('purchase-request.show', encrypt($pr->id))->with('success', __('สร้างใบขอซื้อเฉพาะส่วนที่ขาดจากใบเบิกเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function confirmPayrollDeduction(Request $request, int $id)
    {
        if (!app(\App\Services\StockRequisitionAccess::class)->canVerifyPayroll(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['payroll_period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);

        try {
            $updated = $this->reqE2e->confirmPayrollDeductionAndNotify($req, (int) Auth::id(), $validated['payroll_period']);
            $msg = $updated->payroll_deduction_status === 'deducted'
                ? __('บันทึกหักเงินเดือนเรียบร้อยแล้ว')
                : __('ตรวจสอบยอดแล้ว ระบบจะบันทึกหักเงินเดือนเมื่อผู้เบิกยืนยันรับของ');
            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** Feedback #27: ตัวอย่างงวดหักเงินเดือนก่อนส่งใบเบิก */
    public function deductionPreview(Request $request): JsonResponse
    {
        $validated = $request->validate(['amount' => 'required|numeric|min:0|max:1000000', 'user_id' => 'nullable|integer']);
        $userId = (int) Auth::id();
        if (!empty($validated['user_id']) && $this->access->actsForOthers(Auth::user())) {
            $userId = (int) User::where('parent_id', parentId())->findOrFail((int) $validated['user_id'])->id;
        }

        return response()->json(['success' => true, 'data' => app(StockRequisitionDeductionCapService::class)
            ->previewForDisplay($userId, (int) parentId(), (float) $validated['amount'])]);
    }

    /** Feedback #27: รับเงินสดของใบที่เลือกชำระเงินสด */
    public function confirmCashPayment(Request $request, int $id)
    {
        return $this->receiveCash($request, $id, 'confirmCashPayment', __('บันทึกรับเงินสดแล้ว'), false);
    }

    /** Feedback #27: รับชำระยอดค้างเป็นเงินสดแยก เช่นกรณีลาออก งวดที่เหลือจะไม่ถูกหักจากเงินเดือน */
    public function settleRemainingCash(Request $request, int $id)
    {
        return $this->receiveCash($request, $id, 'settleRemainingBalanceByCash', __('บันทึกรับชำระยอดค้างแล้ว'), true);
    }

    private function receiveCash(Request $request, int $id, string $action, string $message, bool $needsProof)
    {
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        abort_unless($this->access->canReceiveCash(Auth::user(), $req), 403, __('คุณไม่มีสิทธิ์บันทึกรับเงินของใบเบิกนี้'));
        $validated = $request->validate([
            'cash_paid_amount' => 'required|numeric|min:0.01',
            'cash_paid_at' => 'required|date|before_or_equal:today',
            'cash_receipt_no' => 'nullable|string|max:100',
            'cash_receipt_attachment' => ($needsProof ? 'required' : 'nullable') . '|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        try {
            $attachment = null;
            if ($file = $request->file('cash_receipt_attachment')) {
                $attachment = \Str::uuid() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/stock-requisition', $attachment, 'public');
            }
            $this->reqE2e->{$action}($req, (int) Auth::id(), [
                'amount' => $validated['cash_paid_amount'],
                'paid_at' => $validated['cash_paid_at'],
                'receipt_no' => $validated['cash_receipt_no'] ?? null,
                'attachment' => $attachment,
            ]);

            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', $message);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /** Feedback #28: HR รับทราบหรือแจ้งปัญหาของใบเบิก */
    public function hrReviewRequisition(Request $request, int $id)
    {
        abort_unless($this->access->canHrReview(Auth::user()), 403, __('Permission Denied.'));
        $req = StockRequisition::where('parent_id', parentId())->findOrFail($id);
        $validated = $request->validate([
            'hr_review_status' => ['required', Rule::in(array_keys(StockRequisition::$hrReviewStatuses))],
            'hr_review_note' => 'nullable|string|max:2000',
        ]);

        try {
            $this->reqE2e->recordHrReview($req, (int) Auth::id(), $validated['hr_review_status'], $validated['hr_review_note'] ?? null);

            return redirect()->route('stock-requisition.show', encrypt($req->id))->with('success', __('บันทึกผลตรวจของ HR แล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    // ==================== FLOW 02: PR / PO Revise & Cancel ====================

    public function revisePurchaseRequest(int $id)
    {
        if (!Auth::user()->can('edit purchase request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
        if ($pr->status !== 'rejected') {
            return redirect()->back()->with('error', __('สามารถส่งแก้ไขได้เฉพาะใบขอซื้อที่ถูกปฏิเสธเท่านั้น'));
        }
        app(PurchaseRequestSignatureImageService::class)->clearSignatures($pr);
        $pr->status = 'draft';
        $pr->save();
        return redirect()->route('purchase-request.edit', encrypt($pr->id))->with('success', __('เปิดใบขอซื้อกลับเป็นแบบร่างเพื่อแก้ไขแล้ว'));
    }

    public function cancelPurchaseRequest(Request $request, int $id)
    {
        if (!Auth::user()->can('edit purchase request') && !Auth::user()->can('delete purchase request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['cancel_reason' => 'required|string|max:2000']);
        $pr = PurchaseRequest::where('parent_id', parentId())->findOrFail($id);
        if (!in_array($pr->status, ['draft', 'pending', 'rejected'], true)) {
            return redirect()->back()->with('error', __('ไม่สามารถยกเลิกใบขอซื้อในสถานะนี้ได้'));
        }
        if ($pr->purchaseOrders()->exists()) {
            return redirect()->back()->with('error', __('ไม่สามารถยกเลิกใบขอซื้อที่มีใบสั่งซื้อเชื่อมโยงอยู่แล้ว'));
        }
        $previousStatus = $pr->status;
        $pr->status = 'cancelled';
        $pr->cancel_reason = $validated['cancel_reason'];
        $pr->cancelled_by = (int) Auth::id();
        $pr->cancelled_at = now();
        $pr->save();
        app(ProcurementNotifier::class)->requestCancelled($pr, $previousStatus);
        return redirect()->route('purchase-request.show', encrypt($pr->id))->with('success', __('ยกเลิกใบขอซื้อเรียบร้อยแล้ว'));
    }

    public function revisePurchaseOrder(int $id)
    {
        if (!Auth::user()->can('edit purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);
        if ($po->status !== 'rejected') {
            return redirect()->back()->with('error', __('สามารถส่งแก้ไขได้เฉพาะใบสั่งซื้อที่ถูกปฏิเสธเท่านั้น'));
        }
        // มีใบรับของแล้วแก้รายการไม่ได้ เพราะใบรับของผูกกับรายการเดิม
        if ($po->is_emergency && GoodsReceipt::where('purchase_order_id', $po->id)->exists()) {
            $po->status = 'emergency_pending_approval';
            if (\Illuminate\Support\Facades\Schema::hasColumn('purchase_orders', 'emergency_requested_at')) {
                $po->setAttribute('emergency_requested_at', now());
                $po->setAttribute('emergency_overdue_notified_at', null);
            }
            $po->save();
            app(\App\Services\Warehouse\ProcurementNotifier::class)->emergencyOrderSubmitted($po->fresh(['items', 'creator']));

            return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ส่งขออนุมัติย้อนหลังอีกครั้งแล้ว'));
        }
        // แก้ไขแล้วต้องพิจารณาใหม่ทั้งสองขั้น จึงล้างการอนุมัติเดิมของหัวหน้าคลัง
        $po->forceFill([
            'status' => 'draft', 'head_approved_by' => null, 'head_approved_at' => null,
            'head_approver_signature' => null, 'order_approver_signature' => null, 'order_approver_signed_by' => null,
        ])->save();
        return redirect()->route('purchase-order.edit', encrypt($po->id))->with('success', __('เปิดใบสั่งซื้อกลับเป็นแบบร่างเพื่อแก้ไขแล้ว'));
    }

    public function cancelPurchaseOrder(Request $request, int $id)
    {
        if (!Auth::user()->can('edit purchase order') && !Auth::user()->can('delete purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['cancel_reason' => 'required|string|max:2000']);
        $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($id);
        if (!in_array($po->status, ['draft', 'pending', 'pending_executive_approval', 'approved', 'rejected'], true)) {
            return redirect()->back()->with('error', __('ไม่สามารถยกเลิกใบสั่งซื้อในสถานะนี้ได้'));
        }
        if (GoodsReceipt::where('purchase_order_id', $po->id)->exists()) {
            return redirect()->back()->with('error', __('ไม่สามารถยกเลิกใบสั่งซื้อที่มีใบรับของเชื่อมโยงอยู่แล้ว'));
        }
        $previousStatus = $po->status;
        $po->status = 'cancelled';
        $po->cancel_reason = $validated['cancel_reason'];
        $po->cancelled_by = (int) Auth::id();
        $po->cancelled_at = now();
        $po->save();
        app(ProcurementNotifier::class)->orderCancelled($po, $previousStatus);
        return redirect()->route('purchase-order.show', encrypt($po->id))->with('success', __('ยกเลิกใบสั่งซื้อเรียบร้อยแล้ว'));
    }

    public function headApprovePurchaseOrder(Request $request, $id)
    {
        if (!Auth::user()->can('approve purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($this->resolveId($id));
        if ($po->status !== 'pending') {
            return redirect()->back()->with('error', __('ใบสั่งซื้อไม่ได้อยู่ในสถานะรอหัวหน้าคลังอนุมัติ'));
        }
        if ((int) $po->created_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้สร้างใบสั่งซื้อไม่สามารถอนุมัติใบสั่งซื้อของตนเองได้'));
        }

        try {
            $signature = $this->approvalSignature($request, 'head_approver_signature');
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        $po->head_approved_by = (int) Auth::id();
        $po->head_approved_at = now();
        $po->head_approver_signature = $signature;
        $po->status = 'pending_executive_approval';
        $po->save();
        app(ProcurementNotifier::class)->orderHeadApproved($po);

        return redirect()->route('purchase-order.show', encrypt($po->id))->with([
            'success' => __('หัวหน้าคลังอนุมัติใบสั่งซื้อแล้ว ส่งต่อรอผู้บริหารอนุมัติ'),
            'warning' => $signature === null ? ApproverSignatureService::missingNotice() : null,
        ]);
    }

    public function executiveApprovePurchaseOrder(Request $request, $id)
    {
        if (!Auth::user()->can('executive approve purchase order')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $po = PurchaseOrder::where('parent_id', parentId())->findOrFail($this->resolveId($id));
        if ($po->status !== 'pending_executive_approval') {
            return redirect()->back()->with('error', __('ใบสั่งซื้อไม่ได้อยู่ในสถานะรอผู้บริหารอนุมัติ'));
        }
        if ((int) $po->created_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้สร้างใบสั่งซื้อไม่สามารถอนุมัติใบสั่งซื้อของตนเองได้'));
        }
        if ($po->head_approved_by !== null && (int) $po->head_approved_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้อนุมัติระดับหัวหน้าคลังไม่สามารถอนุมัติในขั้นตอนผู้บริหารซ้ำได้'));
        }

        try {
            $signature = $this->approvalSignature($request, 'executive_approver_signature');
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        $po->executive_approved_by = (int) Auth::id();
        $po->executive_approved_at = now();
        $po->executive_approver_signature = $signature;
        $po->order_approver_signature = $signature;
        $po->order_approver_signed_by = (int) Auth::id();
        $po->status = 'approved';
        $po->save();
        app(ProcurementNotifier::class)->orderApproved($po);

        return redirect()->route('purchase-order.show', encrypt($po->id))->with([
            'success' => __('ผู้บริหารอนุมัติใบสั่งซื้อเรียบร้อยแล้ว พร้อมส่งผู้ขาย'),
            'warning' => $signature === null ? ApproverSignatureService::missingNotice() : null,
        ]);
    }

    public function vendorReplacementGoodsReceipt(Request $request, $id)
    {
        if (!$this->canResubmitInvoice(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'action' => 'required|in:contact_vendor,mark_reshipped',
            'vendor_replacement_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));
        $action = (string) $request->input('action');

        if ($action === 'contact_vendor') {
            $gr->vendor_replacement_status = 'purchasing_contacted';
        } else {
            $gr->vendor_replacement_status = 'vendor_reshipped';
            $gr->vendor_reshipped_at = now();
        }
        if ($request->filled('vendor_replacement_notes')) {
            $gr->vendor_replacement_notes = $request->input('vendor_replacement_notes');
        }
        $gr->save();

        $msg = $action === 'contact_vendor'
            ? __('บันทึกการประสานผู้ขายเพื่อส่งคืน/เปลี่ยนสินค้าแล้ว')
            : __('บันทึกผู้ขายจัดส่งสินค้าทดแทนแล้ว รอคลังตรวจรับของทดแทน');

        return redirect()->route('goods-receipt.show', encrypt($gr->id))->with('success', $msg);
    }

    // ==================== FLOW 03: Uniform Buyback E2E ====================

    public function employeeUniformHistory(int $guardUserId)
    {
        if (!Auth::user()->can('manage stock')) {
            return response()->json(['message' => 'Permission Denied.'], 403);
        }
        $history = $this->uniformReturnService->getEmployeeRequisitionHistory($guardUserId, (int) parentId());
        return response()->json(['data' => $history]);
    }

    public function submitBuyback(Request $request)
    {
        if (!Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'buyback_request_id' => 'required|integer',
            'guard_user_id' => 'nullable|exists:users,id',
            'source_requisition_id' => 'nullable|exists:stock_requisitions,id',
            'stock_item_id' => 'required|exists:stock_items,id',
            'quantity' => 'required|integer|min:1',
            'months_worked' => 'required|integer|min:0',
            'returned_at' => 'required|date',
            'condition_status' => 'required|in:usable,rejected',
            'original_price' => 'nullable|numeric|min:0',
            'refund_amount' => 'required_if:condition_status,usable|nullable|numeric|min:0|max:9999999999',
            'resale_price' => 'nullable|numeric|min:0',
            'repair_cost' => 'nullable|numeric|min:0',
            'rejection_reason' => 'required_if:condition_status,rejected|nullable|string|max:2000',
            'disposition_notes' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'refund_amount.required_if' => __('กรุณาระบุราคาที่เสนอรับซื้อคืน (บาท)'),
        ]);

        try {
            $buybackRequest = !empty($validated['buyback_request_id'])
                ? UniformReturn::where('parent_id', parentId())->findOrFail($validated['buyback_request_id'])
                : null;
            $return = $this->uniformReturnService->submitBuybackRequest(
                $validated,
                (int) parentId(),
                (int) Auth::id(),
                $buybackRequest,
                $request->file('photos', [])
            );
            return redirect()->route('uniform-return.show', $return->id)->with('success', __('บันทึกคำขอรับซื้อคืนชุดเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function approveBuyback(Request $request, int $id)
    {
        if (!Auth::user()->can('approve uniform buyback')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'refund_amount' => 'nullable|numeric|min:0|max:9999999999',
            'resale_price' => 'nullable|numeric|min:0',
            'repair_cost' => 'nullable|numeric|min:0',
            'approval_signature' => 'nullable|string|max:2000',
        ]);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($id);

        if ((int) $return->created_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้จัดทำรายการไม่สามารถอนุมัติหรือปฏิเสธการรับซื้อคืนของตนเองได้'));
        }

        try {
            $updated = $this->uniformReturnService->approveBuyback(
                $return,
                (int) Auth::id(),
                isset($validated['refund_amount']) ? (float) $validated['refund_amount'] : null,
                isset($validated['resale_price']) ? (float) $validated['resale_price'] : null,
                isset($validated['repair_cost']) ? (float) $validated['repair_cost'] : null,
                $validated['approval_signature'] ?? app(ApproverSignatureService::class)->copyToDocument(Auth::user(), 'warehouse/signatures')
            );
            if ($updated->approval_status !== 'approved') {
                return redirect()->route('uniform-return.show', $return->id)->with('warning', __('เปลี่ยนราคารับซื้อคืนแล้ว ต้องให้พนักงานตกลงใหม่ก่อนอนุมัติ'));
            }
            return redirect()->route('uniform-return.show', $return->id)->with('success', __('อนุมัติรับซื้อคืนแล้ว รอคลังตรวจนับและรับเข้าสต็อกมือสอง'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function employeeAgreementBuyback(Request $request, $id)
    {
        $validated = $request->validate([
            'agreed' => 'required|boolean',
            'notes' => 'nullable|string|max:2000',
        ]);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        if ((int) $return->guard_user_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', __('เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่สามารถยืนยันตกลงหรือไม่ตกลงขายคืนได้'));
        }

        try {
            $updated = $this->uniformReturnService->recordEmployeeAgreement(
                $return,
                (bool) $validated['agreed'],
                $validated['notes'] ?? null,
                (int) Auth::id()
            );
            if ($updated->approval_status === 'sent_back') {
                return redirect()->route('uniform-return.show', $updated->id)->with('warning', $updated->sendback_reason);
            }
            $msg = $updated->employee_agreed
                ? __('บันทึกพนักงานตกลงขายคืนแล้ว ส่งต่อรออนุมัติเครดิต')
                : __('บันทึกพนักงานไม่ตกลงขายคืนแล้ว รอคลังคืนชุด');
            return redirect()->route('uniform-return.show', $updated->id)->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function sendBackBuyback(Request $request, $id)
    {
        if (!Auth::user()->can('approve uniform buyback')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['sendback_reason' => 'required|string|max:2000']);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->uniformReturnService->sendBackBuyback($return, (int) Auth::id(), $validated['sendback_reason']);
            return redirect()->route('uniform-return.show', $updated->id)->with('success', __('ส่งกลับคำขอรับซื้อคืนให้พนักงานแก้ไขแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function resubmitBuyback(Request $request, $id)
    {
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));
        if ((int) $return->guard_user_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', __('เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่สามารถแก้ไขและส่งคำขอขายคืนใหม่ได้'));
        }
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:2000',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $updated = $this->uniformReturnService->resubmitBuyback(
                $return,
                $validated,
                (int) Auth::id(),
                $request->file('photos', [])
            );
            return redirect()->route('uniform-return.show', $updated->id)->with('success', __('แก้ไขและส่งคำขอขายคืนใหม่แล้ว รอคลังตรวจสภาพและตีราคาใหม่'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function warehouseIntakeBuyback(Request $request, $id)
    {
        if (!Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'counted_qty' => 'required|integer|min:0',
            'intake_condition' => ['required', Rule::in(array_keys(UniformReturn::$intakeConditions))],
        ]);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->uniformReturnService->warehouseIntake($return, (int) Auth::id(), (int) $validated['counted_qty'], $validated['intake_condition']);
            return redirect()->route('uniform-return.show', $updated->id)->with('success', __('ตรวจนับและรับเข้าสต็อกมือสองเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function warehouseIntakeDiscrepancyBuyback(Request $request, $id)
    {
        if (!Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'discrepancy_reason' => 'required|string|max:2000',
            'counted_qty' => 'required|integer|min:0',
            'intake_condition' => ['required', Rule::in(array_keys(UniformReturn::$intakeConditions))],
            'return_to_sent_back' => 'nullable|boolean',
        ]);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->uniformReturnService->reportWarehouseIntakeDiscrepancy(
                $return,
                (int) Auth::id(),
                $validated['discrepancy_reason'],
                $request->has('return_to_sent_back') ? (bool) $validated['return_to_sent_back'] : true,
                (int) $validated['counted_qty'],
                $validated['intake_condition']
            );
            return redirect()->route('uniform-return.show', $updated->id)->with('success', $updated->approval_status === 'approved'
                ? __('บันทึกผลการแก้ไขแล้ว กรุณาตรวจนับอีกครั้ง')
                : __('บันทึกผลตรวจนับไม่ตรงและส่งกลับแก้ไขเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function financePayoutBuyback(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'action' => 'required|in:fix_required,payment_pending,failed,paid',
            'finance_paid_amount' => 'nullable|numeric|min:0',
            'finance_payment_info' => 'nullable|string|max:2000',
            'finance_payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
            'return_to_warehouse' => 'nullable|boolean',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));
        // Flow 03.2: การเงินตรวจผู้รับเงิน บัญชี และยอด ก่อนส่งจ่าย
        if (in_array($request->input('action'), ['payment_pending', 'paid'], true)
            && $return->finance_review_status !== 'payment_pending'
            && !$request->boolean('payee_checked')) {
            return redirect()->back()->with('error', __('กรุณาตรวจผู้รับเงิน บัญชี และยอดจ่าย แล้วติ๊กยืนยันก่อนจ่ายเงิน'))->withInput();
        }

        try {
            $updated = $this->uniformReturnService->processFinancePayout(
                $return,
                (string) $request->input('action'),
                $request->input('finance_payment_info'),
                $request->file('finance_payment_proof'),
                (int) Auth::id(),
                $request->boolean('return_to_warehouse'),
                $request->filled('finance_paid_amount') ? (float) $request->input('finance_paid_amount') : null
            );
            return redirect()->route('uniform-return.show', $updated->id)->with('success', __('บันทึกสถานะการจ่ายเงินคืนชุดพนักงานเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function returnItemBuyback(Request $request, int $id)
    {
        if (!Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['item_return_note' => 'nullable|string|max:2000']);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->uniformReturnService->returnItemToEmployee($return, (int) Auth::id(), $validated['item_return_note'] ?? null);
            return redirect()->route('uniform-return.show', $return->id)->with('success', __('บันทึกคืนชุดแล้ว รอพนักงานรับทราบ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function acknowledgeReturnBuyback(Request $request, int $id)
    {
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($id);
        if ((int) $return->guard_user_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', __('เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่สามารถกดรับทราบการคืนชุดได้'));
        }

        try {
            $this->uniformReturnService->acknowledgeItemReturn($return, (int) Auth::id());
            return redirect()->route('uniform-return.show', $return->id)->with('success', __('รับชุดคืนและรับทราบเหตุผลแล้ว ปิดคำขอ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** ข้อ 17: การเงินบันทึกกรณีจ่ายเงินพนักงานผิดยอดหรือผิดคน พร้อมหลักฐานแล้วปิดรายการ */
    public function recordBuybackPayoutCorrection(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'error_type' => 'required|in:wrong_amount,wrong_person,both',
            'actual_paid_amount' => 'required|numeric|min:0',
            'actual_payee' => 'nullable|string|max:255',
            'remedy' => 'required|string|max:2000',
            'evidence' => 'required|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $return = UniformReturn::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $this->uniformReturnService->recordPayoutCorrection(
                $return,
                $request->only(['error_type', 'actual_paid_amount', 'actual_payee', 'remedy']),
                $request->file('evidence'),
                (int) Auth::id()
            );
            return redirect()->route('uniform-return.show', $return->id)->with('success', __('บันทึกการแก้ไขการจ่ายเงินและปิดรายการเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function rejectBuyback(Request $request, int $id)
    {
        if (!Auth::user()->can('approve uniform buyback')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['rejection_reason' => 'required|string|max:2000']);
        $return = UniformReturn::where('parent_id', parentId())->findOrFail($id);

        if ((int) $return->created_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ผู้จัดทำรายการไม่สามารถอนุมัติหรือปฏิเสธการรับซื้อคืนของตนเองได้'));
        }

        try {
            $this->uniformReturnService->rejectBuyback($return, (int) Auth::id(), $validated['rejection_reason']);
            return redirect()->route('uniform-return.show', $return->id)->with('success', __('ปฏิเสธการรับซื้อคืนชุดเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // ==================== FLOW 04: Asset Transfer OP Workflow ====================

    public function createAssetTransferRequest(Request $request, int $id)
    {
        if (!Auth::user()->can('edit unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'destination_type' => 'required|in:warehouse,site',
            'transfer_type' => 'nullable|in:move,withdraw,swap',
            'to_client_location_id' => ['nullable', 'required_if:destination_type,site', Rule::exists('client_locations', 'id')->where('parent_id', parentId())],
            'scheduled_date' => 'nullable|date',
            'reason' => 'nullable|string|max:2000',
        ]);
        if (!config('warehouse.asset_transfer_enabled')) {
            return redirect()->back()->with('error', __('ปิดใช้การคืนหรือย้ายอุปกรณ์อยู่'));
        }
        $register = UnitAssetRegister::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->assetTransferWorkflow->createRequest($register, $validated, (int) parentId(), (int) Auth::id());
            return redirect()->route('unit-asset-register.show', $register->id)->with('success', __('สร้างคำขอคืน/ย้ายอุปกรณ์ประจำหน้างานเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function handOverAssetTransfer(Request $request, int $id)
    {
        if (!Auth::user()->can('edit unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'serial_numbers' => 'nullable|string|max:2000',
            'condition_notes' => 'nullable|string|max:2000',
        ]);
        $transfer = AssetTransfer::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->assetTransferWorkflow->handOver($transfer, $validated, (int) Auth::id());
            return redirect()->back()->with('success', __('บันทึกการส่งมอบอุปกรณ์จากหน้างานแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function receiveAssetTransfer(Request $request, int $id)
    {
        $validated = $request->validate([
            'is_matched' => 'required|boolean',
            'warehouse_condition' => 'nullable|in:available,repair',
            'exception_notes' => 'nullable|string|max:2000',
        ]);
        $transfer = AssetTransfer::where('parent_id', parentId())->findOrFail($id);
        if (!$this->canReceiveAsset($transfer)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->assetTransferWorkflow->receiveAndVerify($transfer, $validated, (int) Auth::id());
            return redirect()->back()->with('success', __('บันทึกผลการตรวจรับอุปกรณ์เรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function resolveAssetTransferException(Request $request, int $id)
    {
        $validated = $request->validate([
            'exception_resolution' => 'required|string|max:2000',
            'warehouse_condition' => 'nullable|in:available,repair',
        ]);
        $transfer = AssetTransfer::where('parent_id', parentId())->findOrFail($id);
        if (!$this->canReceiveAsset($transfer)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->assetTransferWorkflow->resolveException(
                $transfer,
                $validated['exception_resolution'],
                $validated['warehouse_condition'] ?? null,
                (int) Auth::id()
            );
            return redirect()->back()->with('success', __('บันทึกผลพิจารณาและปิดรายการเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // ==================== FLOW 05: Stock Count 3-Stage + Recount ====================

    public function verifyStockCountStep2(int $id)
    {
        if (!Auth::user()->can('verify stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $count = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->verifyStep2($count, (int) Auth::id());
            return redirect()->route('stock-count.show', $count->id)->with('success', __('บันทึกผลการทวนสอบโดยผู้ตรวจคนที่สองเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function approveStockCountAdjustment(int $id)
    {
        if (!Auth::user()->can('approve stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $count = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->approveAdjustment($count, (int) Auth::id());
            return redirect()->route('stock-count.show', $count->id)->with('success', __('อนุมัติปรับยอดสต็อกเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** คลังแจ้งสาเหตุและจำนวนที่ขอปรับ หลังระบบพบผลต่าง */
    public function explainStockCountVariance(Request $request, int $id)
    {
        if (!Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.adjustment_reason' => 'required|string|max:1000',
            'items.*.proposed_adjust_qty' => 'required|integer',
        ]);
        $count = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->explainVariance($count, $validated['items'], (int) Auth::id());
            return redirect()->route('stock-count.show', $count->id)->with('success', __('บันทึกสาเหตุและจำนวนที่ขอปรับแล้ว ส่งหัวหน้าคลังตรวจสอบ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function requestStockCountRecount(Request $request, int $id)
    {
        $validated = $request->validate(['reject_reason' => 'required|string|max:2000']);
        $count = StockCount::where('parent_id', parentId())->findOrFail($id);
        // หัวหน้าคลังส่งนับใหม่ตอนตรวจผล ส่วนขั้นอนุมัติปรับยอดเป็นการตัดสินของผู้อนุมัติ
        $permission = $count->status === 'verified_pending_approval' ? 'approve stock count' : 'verify stock count';
        if (!Auth::user()->can($permission)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->stockCountService->requestRecount($count, (int) Auth::id(), $validated['reject_reason']);
            return redirect()->route('stock-count.show', $count->id)->with('success', __('ส่งกลับใบตรวจนับเพื่อให้นับซ้ำเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function holdStockCountAdjustment(Request $request, $id)
    {
        $validated = $request->validate([
            'hold_reason' => 'required|string|max:2000',
            'disbursement_issue' => 'nullable|boolean',
            // เลขใบเบิกที่ผิด หรือ missing เมื่อจ่ายของโดยไม่มีใบเบิก
            'faulty_requisition' => 'required_if:disbursement_issue,1|nullable|string|max:20',
        ]);
        $issue = $request->boolean('disbursement_issue');
        $user = Auth::user();
        if (!$user->can('verify stock count') && !$user->can('approve stock count') && !($issue && $user->can('count stock'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $count = StockCount::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            if ($issue) {
                $faulty = $validated['faulty_requisition'];
                $this->stockCountService->returnToDisbursement($count, (int) Auth::id(), $validated['hold_reason'], $faulty === 'missing' ? null : (int) $faulty);
            } else {
                $this->stockCountService->holdAdjustment($count, (int) Auth::id(), $validated['hold_reason']);
            }
            return redirect()->route('stock-count.show', $count->id)->with('success', __('พักรายการตรวจนับเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function resumeStockCountFromHold(Request $request, $id)
    {
        if (!Auth::user()->can('verify stock count') && !Auth::user()->can('approve stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate([
            'target_status' => 'required|in:verified_pending_approval,recount',
            'note' => 'nullable|string|max:2000',
        ]);
        $count = StockCount::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $resumed = $this->stockCountService->resumeFromHold(
                $count,
                (int) Auth::id(),
                $validated['target_status'],
                $validated['note'] ?? null
            );
            $msg = match ($resumed->status) {
                'recount' => __('ปลดพักรายการและส่งกลับให้นับซ้ำเรียบร้อยแล้ว'),
                'counted' => __('ปลดพักแล้ว ต้องทวนสอบผลนับก่อนส่งอนุมัติปรับยอด'),
                default => __('ปลดพักรายการและส่งเข้าสู่ขั้นตอนอนุมัติปรับยอดเรียบร้อยแล้ว'),
            };
            return redirect()->route('stock-count.show', $count->id)->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // ==================== FLOW 02: Finance 3-Way Match (Wave 5) ====================

    public function verifyThreeWayMatch(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'invoice_no' => 'required|string|max:100',
            'invoice_amount' => 'required|numeric|min:0',
            'action' => 'required|in:match,hold',
            'items_checked' => 'nullable|boolean',
            'hold_reason' => 'required_if:action,hold|nullable|string|max:2000',
            'discrepancy_type' => ['required_if:action,hold', 'nullable', Rule::in(array_keys(GoodsReceiptInvoiceRevision::$discrepancyTypes))],
            'missing_documents' => [Rule::requiredIf($request->input('action') === 'hold' && $request->input('discrepancy_type') === 'incomplete_documents'), 'nullable', 'array'],
            'missing_documents.*' => [Rule::in(array_keys(GoodsReceiptInvoiceRevision::$missingDocOptions))],
            'finance_notes' => 'nullable|string|max:2000',
            'vendor_invoice_attachment' => GoodsReceipt::VENDOR_INVOICE_RULE,
        ], [
            'hold_reason.required_if' => __('กรุณาระบุรายละเอียดสาเหตุ'),
            'discrepancy_type.required_if' => __('กรุณาเลือกประเภทความผิดพลาด'),
            'missing_documents.required' => __('กรุณาเลือกเอกสารที่ขาด'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->verifyMatch($gr, $request->only([
                'invoice_no',
                'invoice_amount',
                'action',
                'items_checked',
                'hold_reason',
                'discrepancy_type',
                'missing_documents',
                'finance_notes',
            ]), (int) Auth::id(), $request->file('vendor_invoice_attachment'));

            $message = $updated->three_way_match_status === 'matched'
                ? __('ยืนยันว่าเอกสารตรงกันเรียบร้อย')
                : __('ระงับจ่ายและแจ้งจัดซื้อเรียบร้อย');

            $redirect = redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', $message);
            $duplicates = $this->threeWayMatchService->duplicateInvoiceReceipts($updated);

            return $duplicates === [] ? $redirect : $redirect->with('warning', __('เลขใบแจ้งหนี้นี้ใช้กับใบรับของ :receipts ของผู้ขายเดียวกันแล้ว กรุณาตรวจสอบก่อนจ่ายเงิน', ['receipts' => implode(', ', $duplicates)]));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function sendThreeWayInvoiceToVendor(Request $request, $id)
    {
        if (!$this->canResubmitInvoice(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'contact_note' => 'required|string|max:2000',
            'vendor_response_due_at' => 'nullable|date|after_or_equal:today',
        ], [
            'contact_note.required' => __('กรุณาระบุช่องทางที่ส่งหรือหมายเหตุ'),
            'vendor_response_due_at.after_or_equal' => __('วันนัดรับเอกสารต้องเป็นวันนี้หรือหลังจากนี้'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $this->threeWayMatchService->markSentToVendor($gr, $validator->validated(), (int) Auth::id());

            return redirect()
                ->route('goods-receipt.show', encrypt($gr->id))
                ->with('success', __('บันทึกการส่งกลับผู้ขายแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function resubmitThreeWayInvoice(Request $request, $id)
    {
        if (!$this->canResubmitInvoice(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'invoice_no' => 'required|string|max:100',
            'invoice_amount' => 'required|numeric|min:0',
            'finance_notes' => 'nullable|string|max:2000',
            'vendor_invoice_attachment' => GoodsReceipt::VENDOR_INVOICE_RULE,
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->resubmitInvoice($gr, $request->only([
                'invoice_no',
                'invoice_amount',
                'finance_notes',
            ]), (int) Auth::id(), $request->file('vendor_invoice_attachment'));

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', __('ส่งใบแจ้งหนี้ฉบับแก้ไขให้ฝ่ายการเงินตรวจสอบเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function recordAp(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'ap_due_date' => 'required|date',
            'finance_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->recordAp(
                $gr,
                (string) $request->input('ap_due_date'),
                $request->input('finance_notes'),
                (int) Auth::id()
            );

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', __('บันทึกตั้งเจ้าหนี้เรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function confirmPayment(Request $request, $id)
    {
        if (!$this->canVerifyFinance(Auth::user())) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf,webp|max:5120',
            'finance_notes' => 'nullable|string|max:2000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $gr = GoodsReceipt::where('parent_id', parentId())->findOrFail($this->resolveId($id));

        try {
            $updated = $this->threeWayMatchService->confirmPayment(
                $gr,
                $request->file('payment_proof'),
                $request->input('finance_notes'),
                (int) Auth::id()
            );

            return redirect()
                ->route('goods-receipt.show', encrypt($updated->id))
                ->with('success', __('บันทึกการชำระเงินเรียบร้อย'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /** คืนคลังให้ผู้ดูแลสต็อกรับ ย้ายหน่วยงานให้ผู้ดูแลทะเบียนรับ และผู้ส่งต้องไม่รับเอง */
    private function canReceiveAsset(AssetTransfer $transfer): bool
    {
        $permission = $transfer->destination_type === 'warehouse' ? 'manage stock' : 'edit unit asset register';

        return Auth::user()->can($permission) && (int) $transfer->handed_over_by !== (int) Auth::id();
    }

    private function canVerifyFinance($user): bool
    {
        if (!$user) {
            return false;
        }

        // Strict Draw.io Finance Swimlane: only Finance/Accounting permissions
        return $user->can('verify 3way match')
            || $user->can('manage expense')
            || $user->can('manage purchase tax report');
    }

    private function canResubmitInvoice($user): bool
    {
        if (!$user) {
            return false;
        }

        // Strict Draw.io Purchasing Swimlane: only Purchasing permissions
        return $user->can('manage purchase order')
            || $user->can('edit purchase order')
            || $user->can('create purchase order');
    }

    private function resolveId($id): int
    {
        if (is_numeric($id)) {
            return (int) $id;
        }

        return (int) decrypt($id);
    }
}
