<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcceptTheDebt;
use App\Models\ContractUser;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\AcceptTheDebtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AcceptTheDebtController extends Controller
{
    public function __construct(
        protected AcceptTheDebtService $acceptTheDebtService
    ) {
    }

    /**
     * รายการหนังสือยอมรับสภาพหนี้ของ guard เอง
     */
    public function history(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard' && $user->type !== 'security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (!$user->can('manage accept the debt') && !$user->can('show accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $perPage = (int) $request->input('per_page', 15);
        $status = $request->input('status', '');

        $query = AcceptTheDebt::where('guard_id', $user->id)
            ->orderBy('document_date', 'desc')
            ->orderBy('id', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $paginated = $query->paginate($perPage);

        $data = $paginated->map(function ($item) {
            return [
                'id' => $item->id,
                'document_no' => $item->document_no,
                'document_date' => $item->document_date?->format('d/m/Y'),
                'debtor_name' => $item->debtor_name,
                'amount' => (float) $item->amount,
                'status' => $item->status,
                'status_label' => $item->status === AcceptTheDebt::STATUS_COMPLETED ? 'เสร็จสิ้น' : 'รอดำเนินการ',
                'created_at' => $item->created_at?->format('d/m/Y H:i'),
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
     * รายละเอียดหนังสือยอมรับสภาพหนี้
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'security guard' && $user->type !== 'security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (!$user->can('manage accept the debt') && !$user->can('show accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $record = AcceptTheDebt::with('installments')
            ->where('id', (int) $id)
            ->where('guard_id', $user->id)
            ->first();

        if (!$record) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        $installments = $record->installments->map(function ($i) {
            return [
                'installment_date' => $i->installment_date?->format('d/m/Y'),
                'amount' => (float) $i->amount,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $record->id,
                'document_no' => $record->document_no,
                'document_date' => $record->document_date?->format('d/m/Y'),
                'debtor_name' => $record->debtor_name,
                'employee_code' => $record->employee_code,
                'start_date' => $record->start_date?->format('d/m/Y'),
                'department' => $record->department,
                'company_name' => $record->company_name,
                'amount' => (float) $record->amount,
                'description' => $record->description,
                'incident_date' => $record->incident_date?->format('d/m/Y'),
                'status' => $record->status,
                'status_label' => $record->status === AcceptTheDebt::STATUS_COMPLETED ? 'เสร็จสิ้น' : 'รอดำเนินการ',
                'attachment' => $record->attachment,
                'attachment_url' => $record->attachment
                    ? url('storage/upload/accept-the-debt/' . $record->attachment)
                    : null,
                'installments' => $installments,
                'created_at' => $record->created_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * รายการหนังสือยอมรับสภาพหนี้ทั้งหมด (สำหรับ owner/manager)
     */
    public function managerList(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('manage accept the debt') && ! $user->can('show accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $perPage = (int) $request->input('per_page', 15);
        $status = $request->input('status', '');

        $query = AcceptTheDebt::with('installments')
            ->where('parent_id', $pid)
            ->orderBy('document_date', 'desc')
            ->orderBy('id', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $paginated = $query->paginate($perPage);

        $data = $paginated->map(function ($item) {
            $guardName = $item->guard_id ? optional(\App\Models\User::find($item->guard_id))->name : null;

            return [
                'id' => $item->id,
                'document_no' => $item->document_no,
                'document_date' => $item->document_date?->format('d/m/Y'),
                'debtor_name' => $item->debtor_name,
                'guard_name' => $guardName ?? '-',
                'amount' => (float) $item->amount,
                'status' => $item->status,
                'status_label' => $item->status === AcceptTheDebt::STATUS_COMPLETED ? 'เสร็จสิ้น' : 'รอดำเนินการ',
                'created_at' => $item->created_at?->format('d/m/Y H:i'),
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
     * รายละเอียดหนังสือยอมรับสภาพหนี้ (สำหรับ owner/manager)
     */
    public function managerShow(Request $request, $id)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('manage accept the debt') && ! $user->can('show accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        $record = AcceptTheDebt::with('installments')
            ->where('id', (int) $id)
            ->where('parent_id', $pid)
            ->first();

        if (! $record) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        $installments = $record->installments->map(function ($i) {
            return [
                'installment_date' => $i->installment_date?->format('d/m/Y'),
                'installment_date_ymd' => $i->installment_date?->format('Y-m-d'),
                'amount' => (float) $i->amount,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $record->id,
                'guard_id' => $record->guard_id,
                'document_no' => $record->document_no,
                'document_date' => $record->document_date?->format('d/m/Y'),
                'document_date_ymd' => $record->document_date?->format('Y-m-d'),
                'debtor_name' => $record->debtor_name,
                'employee_code' => $record->employee_code,
                'start_date' => $record->start_date?->format('d/m/Y'),
                'start_date_ymd' => $record->start_date?->format('Y-m-d'),
                'department' => $record->department,
                'company_name' => $record->company_name,
                'amount' => (float) $record->amount,
                'description' => $record->description,
                'incident_date' => $record->incident_date?->format('d/m/Y'),
                'incident_date_ymd' => $record->incident_date?->format('Y-m-d'),
                'status' => $record->status,
                'status_label' => $record->status === AcceptTheDebt::STATUS_COMPLETED ? 'เสร็จสิ้น' : 'รอดำเนินการ',
                'attachment' => $record->attachment,
                'attachment_url' => $record->attachment
                    ? url('storage/upload/accept-the-debt/' . $record->attachment)
                    : null,
                'installments' => $installments,
                'created_at' => $record->created_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * ข้อมูลฟอร์มสร้าง/แก้ไข (guards list)
     */
    public function managerFormData(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('create accept the debt') && ! $user->can('edit accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $guards = User::where('parent_id', $pid)
            ->whereIn('type', ['security guard', 'security_guard'])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($g) => ['id' => (int) $g->id, 'name' => $g->name])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => ['guards' => $guards],
        ]);
    }

    /**
     * โหลดข้อมูลเจ้าหน้าที่เมื่อเลือก guard
     */
    public function managerGuardDetails(Request $request, $guardId)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('create accept the debt') && ! $user->can('edit accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $guardId = (int) $guardId;
        $found = User::where('parent_id', $pid)
            ->whereIn('type', ['security guard', 'security_guard'])
            ->find($guardId);

        if (! $found) {
            return response()->json(['success' => false, 'message' => 'ไม่พบเจ้าหน้าที่'], 404);
        }

        $details = $this->fetchGuardDetails($guardId, $pid);

        return response()->json(['success' => true, 'data' => $details]);
    }

    private function fetchGuardDetails(int $guardId, ?int $parentId = null): array
    {
        $user = User::with(['guards.types'])->find($guardId);
        $pid = $parentId ?? $user->parent_id ?? 0;
        $contractUser = ContractUser::where('user_id', $guardId)
            ->where('parent_id', $pid)
            ->orderByDesc('id')
            ->first();

        $employeeCode = $contractUser?->contract_number ?? formatGuardNumber($guardId);
        $startDate = null;
        if ($contractUser?->start_date) {
            $startDate = \Carbon\Carbon::parse($contractUser->start_date)->format('Y-m-d');
        } elseif ($user?->guards?->join_date) {
            $startDate = \Carbon\Carbon::parse($user->guards->join_date)->format('Y-m-d');
        }
        $department = $contractUser?->unit_name ?? null;

        if (empty($department) && in_array($user?->type ?? '', ['security guard', 'security_guard'])) {
            $sched = Scheduling::where('guard_id', $guardId)
                ->where('end_date', '>=', now()->toDateString())
                ->with('clients')
                ->latest()
                ->first();
            $department = $sched?->clients?->name ?? null;
        }

        $settings = settings();
        $companyName = $settings['company_name'] ?? null;

        return [
            'debtor_name' => $user->name ?? '',
            'employee_code' => $employeeCode ?? '',
            'start_date' => $startDate ?? '',
            'department' => $department ?? '',
            'company_name' => $companyName ?? '',
        ];
    }

    /**
     * สร้างหนังสือยอมรับสภาพหนี้
     */
    public function managerStore(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('create accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        $validator = Validator::make($request->all(), [
            'document_date' => 'required|date',
            'document_no' => 'nullable|string|max:100',
            'guard_id' => 'required|exists:users,id',
            'debtor_name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'department' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'incident_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $guardId = (int) $request->guard_id;
        $guard = User::where('parent_id', $pid)->whereIn('type', ['security guard', 'security_guard'])->find($guardId);
        if (! $guard) {
            return response()->json(['success' => false, 'message' => 'ไม่พบเจ้าหน้าที่'], 422);
        }

        $data = [
            'parent_id' => $pid,
            'guard_id' => $guardId,
            'document_date' => $request->document_date,
            'document_no' => $request->document_no ?: null,
            'debtor_name' => $request->debtor_name,
            'employee_code' => $request->employee_code ?: null,
            'start_date' => $request->start_date ?: null,
            'department' => $request->department ?: null,
            'company_name' => $request->company_name ?: null,
            'amount' => $request->amount,
            'description' => $request->description ?: null,
            'incident_date' => $request->incident_date ?: null,
        ];

        $installments = $request->input('installments', []);
        if (is_array($installments)) {
            $installments = array_values(array_filter($installments, fn ($i) => ! empty($i['installment_date']) || (isset($i['amount']) && (float) $i['amount'] > 0)));
        } else {
            $installments = [];
        }

        $record = $this->acceptTheDebtService->create($data, $installments);

        return response()->json([
            'success' => true,
            'message' => 'สร้างหนังสือยอมรับสภาพหนี้สำเร็จ',
            'data' => ['id' => $record->id],
        ]);
    }

    /**
     * แก้ไขหนังสือยอมรับสภาพหนี้
     */
    public function managerUpdate(Request $request, $id)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('edit accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $record = AcceptTheDebt::where('id', (int) $id)->where('parent_id', $pid)->first();

        if (! $record) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        if ($record->status !== AcceptTheDebt::STATUS_PENDING) {
            return response()->json(['success' => false, 'message' => 'สามารถแก้ไขได้เฉพาะเอกสารที่อยู่ในสถานะรอดำเนินการเท่านั้น'], 422);
        }

        $validator = Validator::make($request->all(), [
            'document_date' => 'required|date',
            'document_no' => 'nullable|string|max:100',
            'guard_id' => 'required|exists:users,id',
            'debtor_name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'department' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'incident_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $guardId = (int) $request->guard_id;
        $guard = User::where('parent_id', $pid)->whereIn('type', ['security guard', 'security_guard'])->find($guardId);
        if (! $guard) {
            return response()->json(['success' => false, 'message' => 'ไม่พบเจ้าหน้าที่'], 422);
        }

        $data = [
            'document_date' => $request->document_date,
            'guard_id' => $guardId,
            'document_no' => $request->document_no ?: null,
            'debtor_name' => $request->debtor_name,
            'employee_code' => $request->employee_code ?: null,
            'start_date' => $request->start_date ?: null,
            'department' => $request->department ?: null,
            'company_name' => $request->company_name ?: null,
            'amount' => $request->amount,
            'description' => $request->description ?: null,
            'incident_date' => $request->incident_date ?: null,
        ];

        $installments = $request->input('installments', []);
        if (is_array($installments)) {
            $installments = array_values(array_filter($installments, fn ($i) => ! empty($i['installment_date']) || (isset($i['amount']) && (float) $i['amount'] > 0)));
        } else {
            $installments = [];
        }

        $this->acceptTheDebtService->update($record, $data, $installments);

        return response()->json([
            'success' => true,
            'message' => 'อัปเดตหนังสือยอมรับสภาพหนี้สำเร็จ',
        ]);
    }

    /**
     * ลบหนังสือยอมรับสภาพหนี้
     */
    public function managerDestroy(Request $request, $id)
    {
        $user = $request->user();
        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (! $user->can('delete accept the debt')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $record = AcceptTheDebt::where('id', (int) $id)->where('parent_id', $pid)->first();

        if (! $record) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        if ($record->status !== AcceptTheDebt::STATUS_PENDING) {
            return response()->json(['success' => false, 'message' => 'สามารถลบได้เฉพาะเอกสารที่อยู่ในสถานะรอดำเนินการเท่านั้น'], 422);
        }

        $this->acceptTheDebtService->delete($record);

        return response()->json([
            'success' => true,
            'message' => 'ลบหนังสือยอมรับสภาพหนี้สำเร็จ',
        ]);
    }
}
