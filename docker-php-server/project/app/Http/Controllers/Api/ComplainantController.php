<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\complainant;
use App\Services\ComplainantService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ComplainantController extends Controller
{
    public function __construct(
        protected ComplainantService $complainantService,
    ) {
    }

    /**
     * ข้อมูลสำหรับฟอร์มสร้างร้องเรียน (รายชื่อผู้ใช้ / ความสำคัญ)
     */
    public function formData(Request $request)
    {
        $user = $request->user();
        if (! $this->complainantService->userCanCreateComplaint($user)) {
            return response()->json(['status' => 'error', 'message' => __('Permission denied.')], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->complainantService->formDataForApi(parentId(), $user),
        ]);
    }

    /**
     * สร้างเรื่องร้องเรียนใหม่
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (! $this->complainantService->userCanCreateComplaint($user)) {
            return response()->json(['status' => 'error', 'message' => __('Permission denied.')], 403);
        }

        $validator = \Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'against_id' => 'required|integer',
            'priority' => 'required|in:low,medium,high',
            'description' => 'nullable|string',
            'attachment' => 'nullable|array',
            'attachment.*' => 'file|max:' . fileMaxKb('document'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $payload = $request->only(['title', 'against_id', 'priority', 'description']);
        $payload['reported_by_id'] = (int) $user->id;

        try {
            $complainant = $this->complainantService->create(
                parentId(),
                $payload,
                $request->file('attachment', []) ?? []
            );
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->validator->errors()->first(),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => __('complainant successfully created.'),
            'data' => ['id' => $complainant->id],
        ], 201);
    }

    /**
     * รายการผู้ร้องเรียน (ดึงข้อมูลตามสิทธิ์ เหมือน complainant index)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $parentId = parentId();

        $query = complainant::where('parent_id', $parentId)
            ->with(['reportedUserData:id,name', 'againstUserData:id,name', 'complainantAttachments'])
            ->orderBy('id', 'desc');

        $this->complainantService->applyListVisibilityScope($query, $user);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $perPage = min((int) $request->input('per_page', 7), 50);
        $paginated = $query->paginate($perPage);
        $complainants = $paginated->items();

        $priorityMap = ComplainantService::PRIORITY_LABELS;
        $statusMap = ComplainantService::STATUS_LABELS;

        $data = collect($complainants)->map(function ($item) use ($priorityMap, $statusMap) {
            $attachments = $item->complainantAttachments->map(function ($file) {
                return [
                    'id' => $file->id,
                    'name' => ltrim(str_replace('upload/complainant', '', $file->file), '/'),
                    'url' => asset('storage/' . $file->file),
                ];
            })->values()->all();

            return [
                'id' => $item->id,
                'title' => $item->title,
                'reported_by_id' => $item->reported_by_id,
                'reported_by_name' => $item->reportedUserData?->name ?? '-',
                'against_id' => $item->against_id,
                'against_name' => $item->againstUserData?->name ?? '-',
                'priority' => $item->priority ?? 'low',
                'priority_label' => $priorityMap[$item->priority ?? 'low'] ?? $item->priority,
                'status' => $item->status ?? 'pending',
                'status_label' => $statusMap[$item->status ?? 'pending'] ?? $item->status,
                'attachments' => $attachments,
                'created_at' => $item->created_at?->toISOString(),
            ];
        })->values()->all();

        return response()->json([
            'status' => 'success',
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
     * รายละเอียดผู้ร้องเรียน
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $parentId = parentId();

        $item = complainant::where('parent_id', $parentId)
            ->with(['reportedUserData:id,name', 'againstUserData:id,name', 'complainantAttachments'])
            ->find($id);

        if (!$item) {
            return response()->json(['status' => 'error', 'message' => __('complainant not found.')], 404);
        }

        if (! $this->complainantService->userCanViewItem($item, $user)) {
            return response()->json(['status' => 'error', 'message' => __('Permission denied.')], 403);
        }

        $priorityMap = ComplainantService::PRIORITY_LABELS;
        $statusMap = ComplainantService::STATUS_LABELS;

        $attachments = $item->complainantAttachments->map(function ($file) {
            return [
                'id' => $file->id,
                'name' => ltrim(str_replace('upload/complainant', '', $file->file), '/'),
                'url' => asset('storage/' . $file->file),
            ];
        })->values()->all();

        $data = [
            'id' => $item->id,
            'title' => $item->title,
            'description' => $item->description ?? '',
            'reported_by_id' => $item->reported_by_id,
            'reported_by_name' => $item->reportedUserData?->name ?? '-',
            'against_id' => $item->against_id,
            'against_name' => $item->againstUserData?->name ?? '-',
            'priority' => $item->priority ?? 'low',
            'priority_label' => $priorityMap[$item->priority ?? 'low'] ?? $item->priority,
            'status' => $item->status ?? 'pending',
            'status_label' => $statusMap[$item->status ?? 'pending'] ?? $item->status,
            'attachments' => $attachments,
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
        ];

        $data['can_edit_status'] = $this->complainantService->userCanEditStatus($user);

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    /**
     * อัปเดตสถานะเรื่องร้องเรียน (พนักงานที่มีสิทธิ์ edit/manage complainant)
     */
    public function updateStatus(Request $request, $id)
    {
        $user = $request->user();
        $parentId = parentId();

        $validator = \Validator::make($request->all(), [
            'status' => 'required|in:pending,inprogress,resolved,closed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $item = $this->complainantService->updateStatus(
                $parentId,
                (int) $id,
                (string) $request->input('status'),
                $user
            );
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->validator->errors()->first(),
            ], 422);
        }

        $statusMap = ComplainantService::STATUS_LABELS;
        $priorityMap = ComplainantService::PRIORITY_LABELS;

        return response()->json([
            'status' => 'success',
            'message' => __('complainant successfully updated.'),
            'data' => [
                'id' => $item->id,
                'status' => $item->status,
                'status_label' => $statusMap[$item->status] ?? $item->status,
                'priority' => $item->priority,
                'priority_label' => $priorityMap[$item->priority ?? 'low'] ?? $item->priority,
                'updated_at' => $item->updated_at?->toISOString(),
            ],
        ]);
    }

    /**
     * Super Admin: รายการผู้ร้องเรียนทั้งหมด (ไม่กรอง parent_id)
     */
    public function superAdminIndex(Request $request)
    {
        $user = $request->user();
        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $query = complainant::with(['reportedUserData:id,name', 'againstUserData:id,name', 'complainantAttachments'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 7), 50);
        $paginated = $query->paginate($perPage);
        $complainants = $paginated->items();

        $priorityMap = ComplainantService::PRIORITY_LABELS;
        $statusMap = ComplainantService::STATUS_LABELS;

        $data = collect($complainants)->map(function ($item) use ($priorityMap, $statusMap) {
            $attachments = $item->complainantAttachments->map(function ($file) {
                return [
                    'id' => $file->id,
                    'name' => ltrim(str_replace('upload/complainant', '', $file->file), '/'),
                    'url' => asset('storage/' . $file->file),
                ];
            })->values()->all();

            return [
                'id' => $item->id,
                'title' => $item->title,
                'reported_by_id' => $item->reported_by_id,
                'reported_by_name' => $item->reportedUserData?->name ?? '-',
                'against_id' => $item->against_id,
                'against_name' => $item->againstUserData?->name ?? '-',
                'priority' => $item->priority ?? 'low',
                'priority_label' => $priorityMap[$item->priority ?? 'low'] ?? $item->priority,
                'status' => $item->status ?? 'pending',
                'status_label' => $statusMap[$item->status ?? 'pending'] ?? $item->status,
                'attachments' => $attachments,
                'created_at' => $item->created_at?->toISOString(),
            ];
        })->values()->all();

        return response()->json([
            'status' => 'success',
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
     * Super Admin: รายละเอียดผู้ร้องเรียน
     */
    public function superAdminShow(Request $request, $id)
    {
        $user = $request->user();
        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $item = complainant::with(['reportedUserData:id,name', 'againstUserData:id,name', 'complainantAttachments'])
            ->find($id);

        if (!$item) {
            return response()->json(['status' => 'error', 'message' => __('complainant not found.')], 404);
        }

        $priorityMap = ['low' => 'ต่ำ', 'medium' => 'ปานกลาง', 'high' => 'สูง'];
        $statusMap = ['pending' => 'รอดำเนินการ', 'inprogress' => 'กำลังดำเนินการ', 'resolved' => 'แก้ไขแล้ว', 'closed' => 'ปิด'];

        $attachments = $item->complainantAttachments->map(function ($file) {
            return [
                'id' => $file->id,
                'name' => ltrim(str_replace('upload/complainant', '', $file->file), '/'),
                'url' => asset('storage/' . $file->file),
            ];
        })->values()->all();

        $data = [
            'id' => $item->id,
            'title' => $item->title,
            'description' => $item->description ?? '',
            'reported_by_id' => $item->reported_by_id,
            'reported_by_name' => $item->reportedUserData?->name ?? '-',
            'against_id' => $item->against_id,
            'against_name' => $item->againstUserData?->name ?? '-',
            'priority' => $item->priority ?? 'low',
            'priority_label' => $priorityMap[$item->priority ?? 'low'] ?? $item->priority,
            'status' => $item->status ?? 'pending',
            'status_label' => $statusMap[$item->status ?? 'pending'] ?? $item->status,
            'attachments' => $attachments,
            'created_at' => $item->created_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
        ];

        return response()->json(['status' => 'success', 'data' => $data]);
    }
}
