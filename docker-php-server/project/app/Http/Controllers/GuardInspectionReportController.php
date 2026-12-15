<?php

namespace App\Http\Controllers;

use App\Repositories\GuardInspectionReportRepository;
use App\Services\GuardInspectionReportPrefillService;
use App\Services\GuardInspectionReportRowAttachmentService;
use App\Services\GuardInspectionReportService;
use App\Services\GuardInspectionReportSignatureService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GuardInspectionReportController extends Controller
{
    public function __construct(
        protected GuardInspectionReportService $guardInspectionReportService,
        protected GuardInspectionReportRepository $guardInspectionReportRepository,
        protected GuardInspectionReportSignatureService $guardInspectionReportSignatureService,
        protected GuardInspectionReportRowAttachmentService $guardInspectionReportRowAttachmentService,
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reports = $this->guardInspectionReportRepository->paginateForParent(parentId());

        return view('guard-inspection-report.index', compact('reports'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();

        return view('guard-inspection-report.create', array_merge(
            $this->guardInspectionReportService->getOperationsOfficerOptionsForParent($parentId),
            [
                'clientOptions' => $this->guardInspectionReportService->getClientOptionsForParent($parentId),
            ]
        ));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $report = $this->guardInspectionReportService->createReport(parentId(), $request->all(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('guard-inspection-report.show', encrypt($report->id))
            ->with('success', __('บันทึกใบรายงานการตรวจสำเร็จ'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->guardInspectionReportRepository->findForParentOrFail(decrypt($id), parentId());

        return view('guard-inspection-report.show', compact('report'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->guardInspectionReportRepository->findForParentOrFail(decrypt($id), parentId());

        $parentId = parentId();

        return view('guard-inspection-report.edit', array_merge(
            $this->guardInspectionReportService->getOperationsOfficerOptionsForParent($parentId),
            [
                'clientOptions' => $this->guardInspectionReportService->getClientOptionsForParent($parentId),
                'report' => $report,
            ]
        ));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->guardInspectionReportRepository->findForParentOrFail(decrypt($id), parentId());

        try {
            $this->guardInspectionReportService->updateReport($report, $request->all(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('guard-inspection-report.show', encrypt($report->id))
            ->with('success', __('บันทึกใบรายงานการตรวจสำเร็จ'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->guardInspectionReportRepository->findForParentOrFail(decrypt($id), parentId());
        $report->load('rows');
        $this->guardInspectionReportSignatureService->deleteAllStoredFilesForReport($report);
        $this->guardInspectionReportRowAttachmentService->deleteAllStoredFilesForReport($report);
        $this->guardInspectionReportRepository->delete($report);

        return redirect()->route('guard-inspection-report.index')
            ->with('success', __('ลบใบรายงานการตรวจสำเร็จ'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('manage guard inspection report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->guardInspectionReportRepository->findForParentOrFail(decrypt($id), parentId());

        return view('guard-inspection-report.print', compact('report'));
    }

    public function prefillRows(Request $request, GuardInspectionReportPrefillService $prefillService)
    {
        if (!\Auth::user()->can('create guard inspection report') && !\Auth::user()->can('edit guard inspection report')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'client_id' => 'required|integer',
            'date' => 'required|date',
        ]);

        try {
            $rows = $prefillService->getRowsForClientAndDate(
                parentId(),
                (int) $request->client_id,
                \Carbon\Carbon::parse($request->date)->toDateString()
            );
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => __('ไม่พบหน่วยงาน')], 422);
        }

        return response()->json(['rows' => $rows]);
    }
}
