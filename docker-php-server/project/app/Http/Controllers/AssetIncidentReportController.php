<?php

namespace App\Http\Controllers;

use App\Repositories\AssetIncidentReportRepository;
use App\Services\AssetIncidentReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssetIncidentReportController extends Controller
{
    public function __construct(
        protected AssetIncidentReportService $assetIncidentReportService,
        protected AssetIncidentReportRepository $assetIncidentReportRepository,
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reports = $this->assetIncidentReportRepository->paginateForParent(parentId());

        return view('asset-incident-report.index', compact('reports'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();

        return view('asset-incident-report.create', array_merge(
            $this->assetIncidentReportService->getReporterOptionsForParent($parentId),
            [
                'clientOptions' => $this->assetIncidentReportService->getClientOptionsForParent($parentId),
            ]
        ));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $report = $this->assetIncidentReportService->createReport(parentId(), $request->all(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('asset-incident-report.show', encrypt($report->id))
            ->with('success', __('บันทึกรายงานแจ้งเหตุทรัพย์สินสำเร็จ'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->assetIncidentReportRepository->findForParentOrFail(decrypt($id), parentId());

        return view('asset-incident-report.show', compact('report'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->assetIncidentReportRepository->findForParentOrFail(decrypt($id), parentId());

        $parentId = parentId();

        return view('asset-incident-report.edit', array_merge(
            $this->assetIncidentReportService->getReporterOptionsForParent($parentId),
            [
                'report' => $report,
                'clientOptions' => $this->assetIncidentReportService->getClientOptionsForParent($parentId),
            ]
        ));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->assetIncidentReportRepository->findForParentOrFail(decrypt($id), parentId());

        try {
            $this->assetIncidentReportService->updateReport($report, $request->all(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('asset-incident-report.show', encrypt($report->id))
            ->with('success', __('บันทึกรายงานแจ้งเหตุทรัพย์สินสำเร็จ'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->assetIncidentReportRepository->findForParentOrFail(decrypt($id), parentId());
        $this->assetIncidentReportService->deleteReportFiles($report);
        $this->assetIncidentReportRepository->delete($report);

        return redirect()->route('asset-incident-report.index')
            ->with('success', __('ลบรายงานแจ้งเหตุทรัพย์สินสำเร็จ'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('manage asset incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->assetIncidentReportRepository->findForParentOrFail(decrypt($id), parentId());

        return view('asset-incident-report.print', compact('report'));
    }
}
