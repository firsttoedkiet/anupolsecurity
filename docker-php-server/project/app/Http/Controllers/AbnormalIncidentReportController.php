<?php

namespace App\Http\Controllers;

use App\Models\AbnormalIncidentReport;
use App\Repositories\AbnormalIncidentReportRepository;
use App\Services\AbnormalIncidentReportService;
use App\Services\AbnormalIncidentReportSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AbnormalIncidentReportController extends Controller
{
    public function __construct(
        protected AbnormalIncidentReportService $abnormalIncidentReportService,
        protected AbnormalIncidentReportRepository $abnormalIncidentReportRepository,
        protected AbnormalIncidentReportSignatureImageService $abnormalIncidentReportSignatureImageService,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reports = $this->abnormalIncidentReportRepository->paginateForParent(parentId());

        return view('abnormal-incident.index', compact('reports'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('abnormal-incident.create', [
            'reporterTitleLabels' => AbnormalIncidentReport::reporterTitleLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $data = $this->abnormalIncidentReportService->validateAndMapForCreate($request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        $report = $this->abnormalIncidentReportRepository->create(array_merge($data, [
            'parent_id' => parentId(),
        ]));

        try {
            $this->abnormalIncidentReportSignatureImageService->syncInlineSignatures($report, $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))
                ->withInput();
        }

        return redirect()->route('abnormal-incident.index')->with('success', __('abnormal incident report saved'));
    }

    public function show(int $abnormal_incident): View|RedirectResponse
    {
        if (! \Auth::user()->can('show abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->abnormalIncidentReportRepository->findForParentOrFail($abnormal_incident, parentId());

        return view('abnormal-incident.show', [
            'report' => $report,
            'reporterTitleLabels' => AbnormalIncidentReport::reporterTitleLabels(),
        ]);
    }

    public function edit(int $abnormal_incident): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->abnormalIncidentReportRepository->findForParentOrFail($abnormal_incident, parentId());

        return view('abnormal-incident.edit', [
            'report' => $report,
            'reporterTitleLabels' => AbnormalIncidentReport::reporterTitleLabels(),
        ]);
    }

    public function update(Request $request, int $abnormal_incident): RedirectResponse
    {
        if (! \Auth::user()->can('edit abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->abnormalIncidentReportRepository->findForParentOrFail($abnormal_incident, parentId());

        try {
            $data = $this->abnormalIncidentReportService->validateAndMapForUpdate($request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        $this->abnormalIncidentReportRepository->update($report, $data);

        try {
            $this->abnormalIncidentReportSignatureImageService->syncInlineSignatures($report->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))
                ->withInput();
        }

        return redirect()->route('abnormal-incident.index')->with('success', __('abnormal incident report updated'));
    }

    public function destroy(int $abnormal_incident): RedirectResponse
    {
        if (! \Auth::user()->can('delete abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->abnormalIncidentReportRepository->findForParentOrFail($abnormal_incident, parentId());
        $this->abnormalIncidentReportSignatureImageService->deleteAllStoredFiles($report);
        $this->abnormalIncidentReportRepository->delete($report);

        return redirect()->route('abnormal-incident.index')->with('success', __('abnormal incident report deleted'));
    }

    public function print(int $abnormal_incident): View|RedirectResponse
    {
        if (! \Auth::user()->can('show abnormal incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->abnormalIncidentReportRepository->findForParentOrFail($abnormal_incident, parentId());

        return view('abnormal-incident.print', [
            'report' => $report,
            'reporterTitleLabels' => AbnormalIncidentReport::reporterTitleLabels(),
        ]);
    }
}
