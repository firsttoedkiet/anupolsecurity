<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NoticeBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class NoticeBoardController extends Controller
{
    private function getParentId($user): int
    {
        return in_array($user->type, ['owner', 'super admin']) ? (int) $user->id : (int) $user->parent_id;
    }

    private function formatNote(NoticeBoard $note): array
    {
        $attachmentUrl = null;
        if (!empty($note->attachment)) {
            $path = 'upload/applicant/attachment/' . $note->attachment;
            if (Storage::disk('public')->exists($path)) {
                $attachmentUrl = asset('storage/' . $path);
            }
        }

        $imageUrl = null;
        if (!empty($note->thumbnail)) {
            $path = 'upload/applicant/thumbnail/' . $note->thumbnail;
            if (Storage::disk('public')->exists($path)) {
                $imageUrl = asset('storage/' . $path);
            }
        }

        return [
            'id' => $note->id,
            'title' => $note->title,
            'type' => $note->type ?? 'announcement',
            'description' => $note->description,
            'attachment' => $note->attachment,
            'attachment_url' => $attachmentUrl,
            'image_url' => $imageUrl,
            'created_at' => $note->created_at?->toISOString(),
            'updated_at' => $note->updated_at?->toISOString(),
        ];
    }

    /**
     * รายการ Note (Notice Board) ตาม parent ของ user ที่ล็อกอิน
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $parentId = $this->getParentId($user);

        $query = NoticeBoard::where('parent_id', $parentId)
            ->orderBy('id', 'desc');

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $perPage = min((int) $request->input('per_page', 4), 50);
        $paginated = $query->paginate($perPage);
        $notes = $paginated->items();

        $data = collect($notes)->map(fn ($note) => $this->formatNote($note))->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'notes' => $data,
            ],
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ], 200);
    }

    /**
     * แสดง Note รายการเดียว
     */
    public function show(Request $request, int $id)
    {
        $user = $request->user();
        $parentId = $this->getParentId($user);

        $note = NoticeBoard::where('id', $id)->where('parent_id', $parentId)->first();

        if (!$note) {
            return response()->json([
                'status' => 'error',
                'message' => __('Note not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->formatNote($note),
        ], 200);
    }

    /**
     * สร้าง Note ใหม่ (title, description บังคับ; attachment ไม่บังคับ)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'type' => 'nullable|in:urgent,announcement',
            'description' => 'required|string',
            'attachment' => 'nullable|file|max:' . fileMaxKb('document'),
            'thumbnail' => 'nullable|image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = $request->user();
        $parentId = $this->getParentId($user);

        $noteFileName = '';
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = $file->getClientOriginalExtension();
            $noteFileName = $name . '_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/attachment', $noteFileName, 'public');
        }

        $thumbnailFileName = '';
        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $ext = $file->getClientOriginalExtension();
            $thumbnailFileName = 'thumb_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/thumbnail', $thumbnailFileName, 'public');
        }

        $note = new NoticeBoard();
        $note->title = $request->title;
        $note->type = $request->input('type', 'announcement');
        $note->description = $request->description;
        $note->attachment = $noteFileName;
        $note->thumbnail = $thumbnailFileName;
        $note->parent_id = $parentId;
        $note->save();

        return response()->json([
            'status' => 'success',
            'message' => __('Note successfully created.'),
            'data' => $this->formatNote($note),
        ], 201);
    }

    /**
     * แก้ไข Note
     */
    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $parentId = $this->getParentId($user);

        $note = NoticeBoard::where('id', $id)->where('parent_id', $parentId)->first();

        if (!$note) {
            return response()->json([
                'status' => 'error',
                'message' => __('Note not found.'),
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'type' => 'nullable|in:urgent,announcement',
            'description' => 'required|string',
            'attachment' => 'nullable|file|max:' . fileMaxKb('document'),
            'thumbnail' => 'nullable|image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        if ($request->hasFile('attachment')) {
            if ($note->attachment) {
                Storage::disk('public')->delete('upload/applicant/attachment/' . $note->attachment);
            }
            $file = $request->file('attachment');
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = $file->getClientOriginalExtension();
            $noteFileName = $name . '_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/attachment', $noteFileName, 'public');
            $note->attachment = $noteFileName;
        }

        if ($request->hasFile('thumbnail')) {
            if ($note->thumbnail) {
                Storage::disk('public')->delete('upload/applicant/thumbnail/' . $note->thumbnail);
            }
            $file = $request->file('thumbnail');
            $ext = $file->getClientOriginalExtension();
            $thumbnailFileName = 'thumb_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/thumbnail', $thumbnailFileName, 'public');
            $note->thumbnail = $thumbnailFileName;
        }

        $note->title = $request->title;
        $note->type = $request->input('type', 'announcement');
        $note->description = $request->description;
        $note->save();

        return response()->json([
            'status' => 'success',
            'message' => __('Note successfully updated.'),
            'data' => $this->formatNote($note),
        ], 200);
    }

    /**
     * Super Admin: รายการ Note ทั้งหมดไม่กรอง parent_id
     */
    public function superAdminIndex(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $query = NoticeBoard::orderBy('id', 'desc');

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $perPage = min((int) $request->input('per_page', 4), 50);
        $paginated = $query->paginate($perPage);
        $notes = $paginated->items();
        $data = collect($notes)->map(fn ($note) => $this->formatNote($note))->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'notes' => $data,
            ],
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ], 200);
    }

    /**
     * Super Admin: สร้าง Note ไม่กรอง parent_id (ใช้ user id เป็น parent)
     */
    public function superAdminStore(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'type' => 'nullable|in:urgent,announcement',
            'description' => 'required|string',
            'attachment' => 'nullable|file|max:' . fileMaxKb('document'),
            'thumbnail' => 'nullable|image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $noteFileName = '';
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = $file->getClientOriginalExtension();
            $noteFileName = $name . '_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/attachment', $noteFileName, 'public');
        }

        $thumbnailFileName = '';
        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $ext = $file->getClientOriginalExtension();
            $thumbnailFileName = 'thumb_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/thumbnail', $thumbnailFileName, 'public');
        }

        $note = new NoticeBoard();
        $note->title = $request->title;
        $note->type = $request->input('type', 'announcement');
        $note->description = $request->description;
        $note->attachment = $noteFileName;
        $note->thumbnail = $thumbnailFileName;
        $note->parent_id = $user->id;
        $note->save();

        return response()->json([
            'status' => 'success',
            'message' => __('Note successfully created.'),
            'data' => $this->formatNote($note),
        ], 201);
    }

    /**
     * Super Admin: แก้ไข Note ไม่กรอง parent_id
     */
    public function superAdminUpdate(Request $request, int $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $note = NoticeBoard::find($id);

        if (!$note) {
            return response()->json(['status' => 'error', 'message' => __('Note not found.')], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'type' => 'nullable|in:urgent,announcement',
            'description' => 'required|string',
            'attachment' => 'nullable|file|max:' . fileMaxKb('document'),
            'thumbnail' => 'nullable|image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        if ($request->hasFile('attachment')) {
            if ($note->attachment) {
                Storage::disk('public')->delete('upload/applicant/attachment/' . $note->attachment);
            }
            $file = $request->file('attachment');
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = $file->getClientOriginalExtension();
            $noteFileName = $name . '_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/attachment', $noteFileName, 'public');
            $note->attachment = $noteFileName;
        }

        if ($request->hasFile('thumbnail')) {
            if ($note->thumbnail) {
                Storage::disk('public')->delete('upload/applicant/thumbnail/' . $note->thumbnail);
            }
            $file = $request->file('thumbnail');
            $ext = $file->getClientOriginalExtension();
            $thumbnailFileName = 'thumb_' . time() . '.' . $ext;
            $file->storeAs('upload/applicant/thumbnail', $thumbnailFileName, 'public');
            $note->thumbnail = $thumbnailFileName;
        }

        $note->title = $request->title;
        $note->type = $request->input('type', 'announcement');
        $note->description = $request->description;
        $note->save();

        return response()->json([
            'status' => 'success',
            'message' => __('Note successfully updated.'),
            'data' => $this->formatNote($note),
        ], 200);
    }

    /**
     * Super Admin: ลบ Note ไม่กรอง parent_id
     */
    public function superAdminDestroy(Request $request, int $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $note = NoticeBoard::find($id);

        if (!$note) {
            return response()->json(['status' => 'error', 'message' => __('Note not found.')], 404);
        }

        if ($note->attachment) {
            Storage::disk('public')->delete('upload/applicant/attachment/' . $note->attachment);
        }
        if ($note->thumbnail) {
            Storage::disk('public')->delete('upload/applicant/thumbnail/' . $note->thumbnail);
        }
        $note->delete();

        return response()->json([
            'status' => 'success',
            'message' => __('Note successfully deleted.'),
        ], 200);
    }

    /**
     * ลบ Note
     */
    public function destroy(Request $request, int $id)
    {
        $user = $request->user();
        $parentId = $this->getParentId($user);

        $note = NoticeBoard::where('id', $id)->where('parent_id', $parentId)->first();

        if (!$note) {
            return response()->json([
                'status' => 'error',
                'message' => __('Note not found.'),
            ], 404);
        }

        if ($note->attachment) {
            Storage::disk('public')->delete('upload/applicant/attachment/' . $note->attachment);
        }
        if ($note->thumbnail) {
            Storage::disk('public')->delete('upload/applicant/thumbnail/' . $note->thumbnail);
        }
        $note->delete();

        return response()->json([
            'status' => 'success',
            'message' => __('Note successfully deleted.'),
        ], 200);
    }
}
