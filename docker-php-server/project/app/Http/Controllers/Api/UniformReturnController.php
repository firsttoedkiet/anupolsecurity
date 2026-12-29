<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UniformReturn;
use App\Services\UniformReturnService;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * ข้อ 15 & 16 & 18: API รับซื้อคืนชุดสำหรับพนักงาน (รปภ. / สายตรวจ / พนักงาน)
 * ทุก endpoint กรองเฉพาะ guard_user_id = ผู้ล็อกอิน และ parent_id ของบริษัทตนเอง
 */
class UniformReturnController extends Controller
{
    public function __construct(
        protected UniformReturnService $uniformReturnService
    ) {
    }

    protected function canMobileBuyback($user): bool
    {
        if (!$user) {
            return false;
        }
        $type = strtolower(trim((string) ($user->type ?? '')));
        if (in_array($type, ['security guard', 'patrol'], true) || str_contains($type, 'patrol')) {
            return true;
        }

        return $user->can('create stock requisition') || $user->can('manage stock requisition');
    }

    protected function resolveParentId($user): int
    {
        $pid = (int) ($user->parent_id ?? 0);
        return $pid > 0 ? $pid : (int) $user->id;
    }

    /** GET /api/uniform-return/eligible-items */
    public function eligibleItems(Request $request)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $parentId = $this->resolveParentId($user);
        $history = $this->uniformReturnService->getEmployeeRequisitionHistory((int) $user->id, $parentId);

        return response()->json([
            'success' => true,
            'data' => $history->values()->all(),
        ]);
    }

    /** GET /api/uniform-return/my */
    public function myRequests(Request $request)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $parentId = $this->resolveParentId($user);
        $paginator = UniformReturn::with(['stockItem'])
            ->where('parent_id', $parentId)
            ->where('guard_user_id', (int) $user->id)
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()->map(fn (UniformReturn $r) => $this->formatForEmployee($r))->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /** POST /api/uniform-return */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $validated = $request->validate([
            'source_requisition_id' => 'required|integer',
            'stock_item_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:2000',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $return = $this->uniformReturnService->requestBuyback(
                $validated,
                $this->resolveParentId($user),
                (int) $user->id,
                $request->file('photos', [])
            );

            return response()->json([
                'success' => true,
                'message' => __('ส่งคำขอขายคืนแล้ว กรุณานำชุดไปให้คลังตรวจ'),
                'data' => $this->formatForEmployee($return->fresh(['stockItem'])),
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** GET /api/uniform-return/{id} */
    public function show(Request $request, int $id)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $return = UniformReturn::with(['stockItem'])
            ->where('parent_id', $this->resolveParentId($user))
            ->where('guard_user_id', (int) $user->id)
            ->find($id);

        if (!$return) {
            return response()->json(['success' => false, 'message' => __('ไม่พบคำขอรับซื้อคืนชุด')], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatForEmployee($return),
        ]);
    }

    /** POST /api/uniform-return/{id}/agreement */
    public function agreement(Request $request, int $id)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $return = UniformReturn::where('parent_id', $this->resolveParentId($user))
            ->where('guard_user_id', (int) $user->id)
            ->find($id);

        if (!$return) {
            return response()->json(['success' => false, 'message' => __('ไม่พบคำขอรับซื้อคืนชุด')], 404);
        }

        $validated = $request->validate([
            'agreed' => 'required|boolean',
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $updated = $this->uniformReturnService->recordEmployeeAgreement(
                $return,
                (bool) $validated['agreed'],
                $validated['notes'] ?? null,
                (int) $user->id
            );

            return response()->json([
                'success' => true,
                'message' => $updated->employee_agreed
                    ? __('บันทึกตกลงขายคืนแล้ว ส่งต่อรอหัวหน้าคลังอนุมัติ')
                    : __('บันทึกไม่ตกลงขายคืนแล้ว กรุณารับชุดคืนจากคลัง'),
                'data' => $this->formatForEmployee($updated->fresh(['stockItem'])),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** POST /api/uniform-return/{id}/resubmit */
    public function resubmit(Request $request, int $id)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $return = UniformReturn::where('parent_id', $this->resolveParentId($user))
            ->where('guard_user_id', (int) $user->id)
            ->find($id);

        if (!$return) {
            return response()->json(['success' => false, 'message' => __('ไม่พบคำขอรับซื้อคืนชุด')], 404);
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
                (int) $user->id,
                $request->file('photos', [])
            );

            return response()->json([
                'success' => true,
                'message' => __('แก้ไขและส่งคำขอขายคืนใหม่แล้ว รอคลังตรวจสภาพและตีราคาใหม่'),
                'data' => $this->formatForEmployee($updated->fresh(['stockItem'])),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** POST /api/uniform-return/{id}/acknowledge-return */
    public function acknowledgeReturn(Request $request, int $id)
    {
        $user = $request->user();
        if (!$this->canMobileBuyback($user)) {
            return response()->json(['success' => false, 'message' => __('Access denied.')], 403);
        }

        $return = UniformReturn::where('parent_id', $this->resolveParentId($user))
            ->where('guard_user_id', (int) $user->id)
            ->find($id);

        if (!$return) {
            return response()->json(['success' => false, 'message' => __('ไม่พบคำขอรับซื้อคืนชุด')], 404);
        }

        try {
            $updated = $this->uniformReturnService->acknowledgeItemReturn($return, (int) $user->id);

            return response()->json([
                'success' => true,
                'message' => __('บันทึกการรับคืนชุดเรียบร้อยแล้ว'),
                'data' => $this->formatForEmployee($updated->fresh(['stockItem'])),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * ส่งเฉพาะข้อมูลสำหรับพนักงาน ไม่ส่งราคาขายต่อ (resale_price) หรือกำไร
     */
    protected function formatForEmployee(UniformReturn $r): array
    {
        $photos = is_array($r->photo_paths)
            ? array_values(array_map(fn ($p) => asset('storage/' . ltrim((string) $p, '/')), $r->photo_paths))
            : [];

        return [
            'id' => $r->id,
            'return_no' => $r->return_no,
            'source_requisition_id' => $r->source_requisition_id,
            'stock_item_id' => $r->stock_item_id,
            'item_name' => $r->stockItem?->name ?? '-',
            'item_code' => $r->stockItem?->equipment_code ?? '-',
            'item_size' => $r->stockItem?->size,
            'quantity' => (int) $r->quantity,
            'condition_status' => $r->condition_status,
            'rejection_reason' => $r->rejection_reason,
            'original_price' => (float) $r->original_price,
            'refund_rate' => (float) $r->refund_rate,
            'refund_amount' => (float) $r->refund_amount,
            'approval_status' => $r->approval_status,
            'stage_label' => $r->stageLabel(),
            'employee_agreed' => $r->employee_agreed,
            'employee_agreed_at' => $r->employee_agreed_at ? btDate($r->employee_agreed_at, 'd/m/Y H:i') : null,
            'sendback_reason' => $r->sendback_reason,
            'finance_review_status' => $r->finance_review_status,
            'finance_paid_amount' => $r->finance_paid_amount !== null ? (float) $r->finance_paid_amount : null,
            'finance_paid_at' => $r->finance_paid_at ? btDate($r->finance_paid_at, 'd/m/Y H:i') : null,
            'item_return_status' => $r->item_return_status,
            'item_return_note' => $r->item_return_note,
            'notes' => $r->notes,
            'photo_urls' => $photos,
            'returned_at' => $r->returned_at ? btDate($r->returned_at, 'd/m/Y') : null,
            'can_agree' => $r->approval_status === 'pending' && $r->employee_agreed === null && ($r->condition_status ?? 'usable') === 'usable',
            'can_resubmit' => $r->approval_status === 'sent_back',
            'can_acknowledge_return' => $r->item_return_status === 'returned',
        ];
    }
}
