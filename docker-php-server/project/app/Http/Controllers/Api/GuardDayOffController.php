<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserDayOffEntry;
use App\Repositories\DayOffRepository;
use App\Services\DayOffOwnerManagerLineNotificationService;
use App\Services\DayOffService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardDayOffController extends Controller
{
    public function __construct(
        private DayOffRepository $dayOffRepository,
        private DayOffService $dayOffService,
        private DayOffOwnerManagerLineNotificationService $dayOffOwnerManagerLineNotificationService,
    ) {
    }

    /**
     * รปภ. / ผู้ใช้ที่มอบหมายวันหยุดได้ — บันทึกวันหยุดของตนเองเท่านั้น
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $parentId = parentId();

        $deny = $this->denyIfNotAssignable($parentId, (int) $user->id);
        if ($deny !== null) {
            return $deny;
        }

        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'doff_type' => ['nullable', 'in:single,range'],
            'doff_from' => ['nullable', 'date'],
            'doff_to' => ['nullable', 'date'],
        ]);

        $filters = [
            'entry_type' => $request->input('doff_type') ?: null,
            'date_from' => $request->input('doff_from') ?: null,
            'date_to' => $request->input('doff_to') ?: null,
        ];

        $perPage = min((int) $request->input('per_page', 20), 50);
        $entries = $this->dayOffRepository->paginateEntriesForUser($parentId, (int) $user->id, $filters, $perPage);

        $data = collect($entries->items())->map(function (UserDayOffEntry $row) {
            $isSingle = $row->entry_type === UserDayOffEntry::ENTRY_SINGLE;

            return [
                'id' => $row->id,
                'entry_type' => $row->entry_type,
                'off_date' => $row->off_date?->format('Y-m-d'),
                'range_start' => $row->range_start?->format('Y-m-d'),
                'range_end' => $row->range_end?->format('Y-m-d'),
                'note' => $row->note,
                'label' => $isSingle
                    ? ($row->off_date?->format('Y-m-d') ?? '')
                    : trim(($row->range_start?->format('Y-m-d') ?? '').' — '.($row->range_end?->format('Y-m-d') ?? '')),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $entries->currentPage(),
                'total_pages' => $entries->lastPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    public function show(Request $request, int $entry): JsonResponse
    {
        $user = $request->user();
        $parentId = parentId();

        $deny = $this->denyIfNotAssignable($parentId, (int) $user->id);
        if ($deny !== null) {
            return $deny;
        }

        try {
            $row = $this->dayOffRepository->findEntryForParentOrFail($entry, $parentId, (int) $user->id);
        } catch (ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => __('Record not found.')], 404);
        }

        $isSingle = $row->entry_type === UserDayOffEntry::ENTRY_SINGLE;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $row->id,
                'entry_type' => $row->entry_type,
                'off_date' => $row->off_date?->format('Y-m-d'),
                'range_start' => $row->range_start?->format('Y-m-d'),
                'range_end' => $row->range_end?->format('Y-m-d'),
                'note' => $row->note ?? '',
                'label' => $isSingle
                    ? ($row->off_date?->format('Y-m-d') ?? '')
                    : trim(($row->range_start?->format('Y-m-d') ?? '').' — '.($row->range_end?->format('Y-m-d') ?? '')),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $parentId = parentId();

        $deny = $this->denyIfNotAssignable($parentId, (int) $user->id);
        if ($deny !== null) {
            return $deny;
        }

        $request->validate([
            'entry_type' => ['required', 'in:single,range'],
            'off_date' => ['required_if:entry_type,single', 'nullable', 'date'],
            'range_start' => ['required_if:entry_type,range', 'nullable', 'date'],
            'range_end' => ['required_if:entry_type,range', 'nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $createdEntry = null;
        try {
            DB::transaction(function () use ($parentId, $user, $request, &$createdEntry): void {
                $attributes = $this->dayOffService->validatedAttributesForStore(
                    $parentId,
                    (int) $user->id,
                    $request->only(['entry_type', 'off_date', 'range_start', 'range_end', 'note'])
                );
                $createdEntry = $this->dayOffRepository->create($attributes);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->validator->errors()->toArray(),
            ], 422);
        }

        if ($createdEntry instanceof UserDayOffEntry) {
            $this->dayOffOwnerManagerLineNotificationService->notifyOwnersAndManagers(
                $parentId,
                $createdEntry,
                trim((string) ($user->name ?? '')),
                false
            );
        }

        return response()->json([
            'success' => true,
            'message' => __('day off saved'),
        ]);
    }

    public function update(Request $request, int $entry): JsonResponse
    {
        $user = $request->user();
        $parentId = parentId();

        $deny = $this->denyIfNotAssignable($parentId, (int) $user->id);
        if ($deny !== null) {
            return $deny;
        }

        try {
            $row = $this->dayOffRepository->findEntryForParentOrFail($entry, $parentId, (int) $user->id);
        } catch (ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => __('Record not found.')], 404);
        }

        $request->validate([
            'entry_type' => ['required', 'in:single,range'],
            'off_date' => ['required_if:entry_type,single', 'nullable', 'date'],
            'range_start' => ['required_if:entry_type,range', 'nullable', 'date'],
            'range_end' => ['required_if:entry_type,range', 'nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($parentId, $user, $request, $row): void {
                $attributes = $this->dayOffService->validatedAttributesForStore(
                    $parentId,
                    (int) $user->id,
                    $request->only(['entry_type', 'off_date', 'range_start', 'range_end', 'note']),
                    $row->id
                );
                $this->dayOffRepository->update($row, $attributes);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->validator->errors()->toArray(),
            ], 422);
        }

        $row->refresh();
        $this->dayOffOwnerManagerLineNotificationService->notifyOwnersAndManagers(
            $parentId,
            $row,
            trim((string) ($user->name ?? '')),
            true
        );

        return response()->json([
            'success' => true,
            'message' => __('day off updated'),
        ]);
    }

    public function destroy(Request $request, int $entry): JsonResponse
    {
        $user = $request->user();
        $parentId = parentId();

        $deny = $this->denyIfNotAssignable($parentId, (int) $user->id);
        if ($deny !== null) {
            return $deny;
        }

        try {
            $row = $this->dayOffRepository->findEntryForParentOrFail($entry, $parentId, (int) $user->id);
        } catch (ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => __('Record not found.')], 404);
        }

        $this->dayOffRepository->delete($row);

        return response()->json([
            'success' => true,
            'message' => __('day off deleted'),
        ]);
    }

    private function denyIfNotAssignable(int $parentId, int $userId): ?JsonResponse
    {
        try {
            $this->dayOffRepository->findAssignableUserOrFail($parentId, $userId);
        } catch (ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => __('Permission Denied.'),
            ], 403);
        }

        return null;
    }
}
