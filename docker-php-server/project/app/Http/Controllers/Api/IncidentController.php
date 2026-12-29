<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\LineManagementMulticastRecipientService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class IncidentController extends Controller
{
    public function __construct(
        protected LineMessagingService $lineMessagingService,
        protected LineMessageTemplateService $lineMessageTemplateService,
        protected LineManagementMulticastRecipientService $lineManagementMulticastRecipientService,
    ) {}

    /**
     * รายการเหตุการณ์ทั้งหมด (สำหรับ owner/admin)
     */
    public function index(Request $request)
    {
        $parentId = parentId();

        $query = Incident::where('parent_id', $parentId)
            ->with(['clients:id,name', 'guards:id,name'])
            ->orderBy('id', 'desc');

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        $perPage = min((int) $request->input('per_page', 8), 50);
        $paginated = $query->paginate($perPage);
        $incidents = $paginated->items();

        $severityMap = [
            'general' => 'ทั่วไป',
            'urgent' => 'เร่งด่วน',
            'emergency' => 'ฉุกเฉิน',
        ];

        $data = collect($incidents)->map(function ($item) use ($severityMap) {
            $photos = [];
            if ($item->incident_photos) {
                $decoded = is_string($item->incident_photos) ? json_decode($item->incident_photos, true) : $item->incident_photos;
                if (is_array($decoded)) {
                    $photos = array_map(fn($p) => asset('storage/upload/incident/' . $p), $decoded);
                }
            }

            return [
                'id' => $item->id,
                'name' => $item->name,
                'client_name' => $item->clients?->name ?? '-',
                'guard_name' => $item->guards?->name ?? '-',
                'incident_location' => $item->incident_location,
                'date_time' => $item->date_time,
                'severity' => $item->severity ?? 'general',
                'severity_label' => $severityMap[$item->severity ?? 'general'] ?? $item->severity,
                'incident_no' => $item->incident_no,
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
     * รายละเอียดเหตุการณ์ (สำหรับ owner/admin)
     */
    public function show(Request $request, $id)
    {
        $parentId = parentId();
        $incident = Incident::where('parent_id', $parentId)
            ->with(['clients:id,name', 'guards:id,name'])
            ->findOrFail($id);

        $data = $incident->toArray();
        $data['client_name'] = $incident->clients?->name ?? '-';
        $data['guard_name'] = $incident->guards?->name ?? '-';

        // แปลง photos ให้มี URL
        $photos = [];
        if ($incident->incident_photos) {
            $decoded = is_string($incident->incident_photos) ? json_decode($incident->incident_photos, true) : $incident->incident_photos;
            if (is_array($decoded)) {
                $photos = array_map(fn($p) => asset('storage/upload/incident/' . $p), $decoded);
            }
        }
        $data['photo_urls'] = $photos;

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    /**
     * Super Admin: รายการเหตุการณ์ทั้งหมดไม่กรอง parent_id
     */
    public function superAdminIndex(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $query = Incident::with(['clients:id,name', 'guards:id,name'])
            ->orderBy('id', 'desc');

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        $perPage = min((int) $request->input('per_page', 8), 50);
        $paginated = $query->paginate($perPage);
        $incidents = $paginated->items();

        $severityMap = [
            'general' => 'ทั่วไป',
            'urgent' => 'เร่งด่วน',
            'emergency' => 'ฉุกเฉิน',
        ];

        $data = collect($incidents)->map(function ($item) use ($severityMap) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'client_name' => $item->clients?->name ?? '-',
                'guard_name' => $item->guards?->name ?? '-',
                'incident_location' => $item->incident_location,
                'date_time' => $item->date_time,
                'severity' => $item->severity ?? 'general',
                'severity_label' => $severityMap[$item->severity ?? 'general'] ?? $item->severity,
                'incident_no' => $item->incident_no,
                'parent_id' => $item->parent_id,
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
     * Super Admin: รายละเอียดเหตุการณ์ ไม่กรอง parent_id
     */
    public function superAdminShow(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $incident = Incident::with(['clients:id,name', 'guards:id,name'])->findOrFail($id);

        $data = $incident->toArray();
        $data['client_name'] = $incident->clients?->name ?? '-';
        $data['guard_name'] = $incident->guards?->name ?? '-';

        $photos = [];
        if ($incident->incident_photos) {
            $decoded = is_string($incident->incident_photos) ? json_decode($incident->incident_photos, true) : $incident->incident_photos;
            if (is_array($decoded)) {
                $photos = array_map(fn($p) => asset('storage/upload/incident/' . $p), $decoded);
            }
        }
        $data['photo_urls'] = $photos;

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    /**
     * รายชื่อ Client ที่ถูกมอบหมายให้ Guard คนนี้ (จาก Scheduling ที่ active อยู่)
     */
    public function clients(Request $request)
    {
        $user = $request->user();
        if ($user->type !== 'security guard' && $user->type !== 'security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $today = Carbon::now()->toDateString();
        $clientIds = Scheduling::where('guard_id', $user->id)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->whereNotNull('client')
            ->pluck('client')
            ->unique()
            ->filter()
            ->values()
            ->toArray();

        if (empty($clientIds)) {
            return response()->json([
                'success' => true,
                'data' => [],
            ], 200);
        }

        $clients = User::whereIn('id', $clientIds)
            ->where('type', 'client')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $clients->map(fn ($c) => ['id' => $c->id, 'name' => $c->name]),
        ], 200);
    }

    /**
     * ส่งรายงานเหตุการณ์ (สร้าง incident ใหม่)
     */
    public function submit(Request $request)
    {
        $user = $request->user();
        if ($user->type !== 'security guard' && $user->type !== 'security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $validator = \Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'client_id' => 'required|integer',
            'reporter_institution_name' => 'required|string|max:255',
            'reporter_address' => 'required|string',
            'reporter_phone_number' => 'required|string|max:50',
            'incident_location' => 'required|string',
            'date_time' => 'required|string',
            'gender' => 'required|in:Male,Female',
            'age' => 'required|integer|min:0|max:150',
            'phone_number' => 'required|string|max:50',
            'incident_no' => 'required|string|max:100',
            'occupation' => 'required|string|max:255',
            'incident_occurred_reason' => 'required|string',
            'incident_occurred_place' => 'required|string',
            'injury_or_damage_note' => 'required|string',
            'conversion_with_person' => 'required|string',
            'severity' => 'nullable|in:general,urgent,emergency',
            'incident_photo' => 'nullable|array',
            'incident_photo.*' => 'image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $today = Carbon::now()->toDateString();
        $allowedClientIds = Scheduling::where('guard_id', $user->id)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->whereNotNull('client')
            ->pluck('client')
            ->unique()
            ->values()
            ->toArray();

        if (!in_array((int) $request->client_id, $allowedClientIds)) {
            return response()->json([
                'success' => false,
                'message' => __('Client is not assigned to you.'),
            ], 422);
        }

        $incident = new Incident();
        $incident->name = $request->name;
        $incident->parent_id = $user->parent_id;
        $incident->client_id = $request->client_id;
        $incident->reporter_institution_name = $request->reporter_institution_name;
        $incident->reporter_address = $request->reporter_address;
        $incident->reporter_phone_number = $request->reporter_phone_number;
        $incident->incident_location = $request->incident_location;
        $incident->date_time = $request->date_time;
        $incident->guard_id = $user->id;
        $incident->gender = $request->gender;
        $incident->age = (int) $request->age;
        $incident->phone_number = $request->phone_number;
        $incident->incident_no = $request->incident_no;
        $incident->occupation = $request->occupation;
        $incident->incident_occurred_reason = $request->incident_occurred_reason;
        $incident->incident_occurred_place = $request->incident_occurred_place;
        $incident->injury_or_damage_note = $request->injury_or_damage_note;
        $incident->conversion_with_person = $request->conversion_with_person;
        $incident->severity = $request->input('severity', 'general');

        if ($request->hasFile('incident_photo')) {
            $images = [];
            foreach ($request->file('incident_photo') as $image) {
                $name = Str::uuid() . '.' . $image->getClientOriginalExtension();
                $image->storeAs('upload/incident', $name, 'public');
                $images[] = $name;
            }
            $incident->incident_photos = json_encode($images);
        }

        $incident->save();

        // ส่ง Line Notification OA หลัก — ผู้รับตาม config('line.main_oa_line_notice_user_types')
        try {
            $parentId = $user->parent_id;

            $lineUserIds = $this->lineManagementMulticastRecipientService->mainOaMulticastLineUserIds(
                $parentId,
                LineManagementMulticastRecipientService::MAIN_OA_CONTEXT_INCIDENT
            );

            if (! empty($lineUserIds)) {
                $incident->load('clients');
                $message = $this->lineMessageTemplateService->getIncidentReportMessage($incident, $user->name);
                $this->lineMessagingService->multicast($lineUserIds, $message, null, 'incident');
            }
        } catch (\Exception $e) {
            Log::error('Line Incident Notification Error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'ส่งรายงานเหตุการณ์เรียบร้อยแล้ว',
            'data' => ['id' => $incident->id],
        ], 200);
    }

    /**
     * ประวัติรายงานเหตุการณ์ของ guard
     */
    public function history(Request $request)
    {
        $user = $request->user();
        if ($user->type !== 'security guard' && $user->type !== 'security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $perPage = (int) $request->input('per_page', 10);
        $items = Incident::where('guard_id', $user->id)
            ->with('clients:id,name')
            ->orderBy('date_time', 'desc')
            ->paginate($perPage);

        $data = collect($items->items())->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'client_name' => $item->clients ? $item->clients->name : '-',
                'incident_location' => $item->incident_location,
                'severity' => $item->severity ?? 'general',
                'date_time' => $item->date_time ? btDate($item->date_time, 'd/m/Y H:i') : '-',
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $items->currentPage(),
                'total_pages' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ], 200);
    }
}
