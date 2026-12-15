<?php

namespace App\Http\Controllers;

use App\Repositories\PatrolOperationRecordRepository;
use App\Services\PatrolOperationRecordService;
use App\Services\PatrolOperationRecordSignatureImageService;
use App\Services\PatrolOperationRecordVisitGridService;
use App\Services\PatrolWorkService;
use App\Services\SafectStockReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PatrolOperationRecordController extends Controller
{
    public function __construct(
        protected PatrolOperationRecordService $patrolOperationRecordService,
        protected PatrolOperationRecordRepository $patrolOperationRecordRepository,
        protected PatrolOperationRecordVisitGridService $visitGridService,
        protected PatrolWorkService $patrolWorkService,
    ) {
    }

    public function index()
    {
        if (! \Auth::user()->can('manage patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->patrolOperationRecordRepository->paginateForParent(parentId());

        return view('patrol-operation-record.index', compact('records'));
    }

    public function create()
    {
        if (! \Auth::user()->can('create patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $periodMonth = (int) old('period_month', now()->month);
        $periodYearBe = (int) old('period_year_be', now()->year + 543);
        $patrolStaffUsers = $this->patrolWorkService->patrolRoleUsersForParent($parentId);
        $patrolRoleName = $this->patrolWorkService->patrolRoleName();

        $prefillRows = [];
        $preparedUserId = (int) old('prepared_user_id', 0);
        if ($preparedUserId > 0) {
            $prefillRows = $this->visitGridService->buildRowsFromVisits(
                $parentId,
                $periodMonth,
                $periodYearBe,
                $preparedUserId,
            );
        }
        $defaultRowCount = max(5, count($prefillRows) + 3);

        return view('patrol-operation-record.create', compact(
            'defaultRowCount',
            'periodMonth',
            'periodYearBe',
            'prefillRows',
            'patrolStaffUsers',
            'patrolRoleName',
        ));
    }

    public function prefillGrid(Request $request): JsonResponse
    {
        if (! \Auth::user()->can('create patrol operation record') && ! \Auth::user()->can('edit patrol operation record')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $validated = $request->validate([
            'period_month' => 'required|integer|min:1|max:12',
            'period_year_be' => 'required|integer|min:2500|max:2700',
            'prepared_user_id' => 'required|integer|min:1',
        ]);

        $parentId = parentId();
        $preparedUserId = (int) $validated['prepared_user_id'];

        if (! $this->patrolWorkService->isPatrolRoleUserForParent($parentId, $preparedUserId)) {
            return response()->json(['message' => __('patrol operation record invalid preparer')], 422);
        }

        $rows = $this->visitGridService->buildRowsFromVisits(
            $parentId,
            (int) $validated['period_month'],
            (int) $validated['period_year_be'],
            $preparedUserId,
        );

        return response()->json(['rows' => $rows]);
    }

    public function store(Request $request)
    {
        if (! \Auth::user()->can('create patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->patrolOperationRecordService->createRecord(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('patrol-operation-record.show', encrypt($record->id))
            ->with('success', __('patrol operation record saved'));
    }

    public function show($id)
    {
        if (! \Auth::user()->can('manage patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->patrolOperationRecordRepository->findForParentOrFail(decrypt($id), parentId());

        return view('patrol-operation-record.show', compact('record'));
    }

    public function edit($id)
    {
        if (! \Auth::user()->can('edit patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $record = $this->patrolOperationRecordRepository->findForParentOrFail(decrypt($id), $parentId);
        $patrolStaffUsers = $this->patrolWorkService->patrolRoleUsersForAssignmentForm(
            $parentId,
            $record->prepared_user_id ? (int) $record->prepared_user_id : null,
        );
        $patrolRoleName = $this->patrolWorkService->patrolRoleName();

        return view('patrol-operation-record.edit', compact('record', 'patrolStaffUsers', 'patrolRoleName'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->patrolOperationRecordRepository->findForParentOrFail(decrypt($id), parentId());

        try {
            $this->patrolOperationRecordService->updateRecord($record, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('patrol-operation-record.show', encrypt($record->id))
            ->with('success', __('patrol operation record saved'));
    }

    public function destroy($id, PatrolOperationRecordSignatureImageService $signatureImageService)
    {
        if (! \Auth::user()->can('delete patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->patrolOperationRecordRepository->findForParentOrFail(decrypt($id), parentId());
        $signatureImageService->deleteStoredSignatures($record);
        $this->patrolOperationRecordRepository->delete($record);

        return redirect()->route('patrol-operation-record.index')
            ->with('success', __('patrol operation record deleted'));
    }

    public function print($id)
    {
        if (! \Auth::user()->can('manage patrol operation record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->patrolOperationRecordRepository->findForParentOrFail(decrypt($id), parentId());
        $calendar = app(SafectStockReportService::class);
        $effectiveDays = $calendar->effectiveDayCount((int) $record->period_month, (int) $record->period_year_be);
        $yearAd = $calendar->gregorianYearFromBe((int) $record->period_year_be);

        return view('patrol-operation-record.print', compact('record', 'effectiveDays', 'yearAd', 'calendar'));
    }
}
