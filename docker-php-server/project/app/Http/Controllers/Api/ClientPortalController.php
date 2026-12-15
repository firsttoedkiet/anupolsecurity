<?php

namespace App\Http\Controllers\Api;

use App\Exports\ClientPortalLocationDetailSheetsExport;
use App\Http\Controllers\Controller;
use App\Services\ClientPortalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientPortalController extends Controller
{
    public function __construct(
        protected ClientPortalService $service
    ) {
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        try {
            $payload = $this->service->buildProfilePayload($user);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $payload,
        ]);
    }

    public function schedules(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $to = isset($validated['to'])
            ? Carbon::parse($validated['to'])->toDateString()
            : Carbon::today()->addDays(30)->toDateString();
        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->toDateString()
            : Carbon::today()->toDateString();

        if ($from > $to) {
            return response()->json([
                'status' => 'error',
                'message' => __('Invalid date range.'),
            ], 422);
        }

        $user = $request->user();
        try {
            $data = $this->service->schedulesForRange($user, $from, $to);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function scheduleShow(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->scheduleDetail($user, $id);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->dashboardSummary($user);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->invoicesList($user);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function invoiceShow(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->invoiceDetail($user, $id);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function receipts(Request $request): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->receiptsList($user);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function receiptShow(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->receiptDetail($user, $id);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function incidents(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 15);

        $user = $request->user();
        try {
            $data = $this->service->incidentsListPayload($user, $perPage);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function incidentShow(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->incidentDetail($user, $id);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function notes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'max:64'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 15);
        $type = isset($validated['type']) ? (string) $validated['type'] : null;

        $user = $request->user();
        try {
            $data = $this->service->notesIndex($user, $type, $perPage);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function noteShow(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->noteShow($user, $id);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function spotChecks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'guard_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        try {
            $data = $this->service->spotChecksSiteDaySummaries(
                $user,
                $validated['date_from'] ?? null,
                $validated['date_to'] ?? null,
                isset($validated['guard_id']) ? (int) $validated['guard_id'] : null,
                $validated['status'] ?? null
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => ['summaries' => $data],
        ]);
    }

    public function spotCheckSiteDayDetail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_location_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['nullable', 'string', 'max:32'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        try {
            $data = $this->service->spotCheckSiteDayDetail(
                $user,
                (int) $validated['client_location_id'],
                $validated['date'],
                $validated['status'] ?? null,
                isset($validated['page']) ? (int) $validated['page'] : 1
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function attendances(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'guard_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        try {
            $data = $this->service->attendancesList(
                $user,
                $validated['date_from'] ?? null,
                $validated['date_to'] ?? null,
                isset($validated['guard_id']) ? (int) $validated['guard_id'] : null
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function attendanceShow(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        try {
            $data = $this->service->attendanceDetail($user, $id);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function overview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'assignment_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $user = $request->user();
        try {
            $data = $this->service->overviewIndex(
                $user,
                $validated['assignment_date'] ?? null
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * ส่งออกรายละเอียดไซต์ (จุดย่อย, ประวัติเข้างาน, ประวัติเช็คจุด)
     */
    public function locationDetailExport(Request $request, int $clientLocationId): BinaryFileResponse|JsonResponse
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'date_scope' => ['nullable', 'in:query,all'],
        ]);
        if (! empty($validated['date_from']) && ! empty($validated['date_to']) && $validated['date_from'] > $validated['date_to']) {
            return response()->json([
                'status' => 'error',
                'message' => __('The end date must be on or after the start date.'),
            ], 422);
        }

        $dateScope = $validated['date_scope'] ?? 'query';
        $dateFrom = $dateScope === 'all' ? null : ($validated['date_from'] ?? null);
        $dateTo = $dateScope === 'all' ? null : ($validated['date_to'] ?? null);

        $user = $request->user();
        try {
            $data = $this->service->locationDetailPayloadForExcel(
                $user,
                $clientLocationId,
                $dateFrom,
                $dateTo
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        $locId = (int) ($data['location']['id'] ?? $clientLocationId);
        $scopeSuffix = $dateScope === 'all' ? 'all-dates' : 'by-date';
        $filename = 'client-portal-site-'.$locId.'-'.$scopeSuffix.'.xlsx';

        return Excel::download(
            new ClientPortalLocationDetailSheetsExport($data, $dateScope),
            $filename,
            ExcelFormat::XLSX
        );
    }

    public function guardActivityOverview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'guard_id' => ['required', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'sched_page' => ['nullable', 'integer', 'min:1'],
            'att_page' => ['nullable', 'integer', 'min:1'],
            'spot_page' => ['nullable', 'integer', 'min:1'],
        ]);
        if (! empty($validated['date_from']) && ! empty($validated['date_to']) && $validated['date_from'] > $validated['date_to']) {
            return response()->json([
                'status' => 'error',
                'message' => __('Invalid date range.'),
            ], 422);
        }
        $user = $request->user();
        try {
            $data = $this->service->guardActivityForPortal(
                $user,
                (int) $validated['guard_id'],
                $validated['date_from'] ?? null,
                $validated['date_to'] ?? null,
                (int) ($validated['sched_page'] ?? 1),
                (int) ($validated['att_page'] ?? 1),
                (int) ($validated['spot_page'] ?? 1)
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function locationDetailOverview(Request $request, int $clientLocationId): JsonResponse
    {
        $validated = $request->validate([
            'sub_sites_page' => ['nullable', 'integer', 'min:1'],
            'attendance_page' => ['nullable', 'integer', 'min:1'],
            'spot_page' => ['nullable', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            return response()->json([
                'status' => 'error',
                'message' => __('The end date must be on or after the start date.'),
            ], 422);
        }
        $user = $request->user();
        try {
            $data = $this->service->locationDetailForPortal(
                $user,
                $clientLocationId,
                (int) ($validated['sub_sites_page'] ?? 1),
                (int) ($validated['attendance_page'] ?? 1),
                (int) ($validated['spot_page'] ?? 1),
                $dateFrom,
                $dateTo
            );
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 403);
        }

        if ($data === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Not found.'),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
