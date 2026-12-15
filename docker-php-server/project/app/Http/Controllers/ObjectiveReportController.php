<?php

namespace App\Http\Controllers;

use App\Models\ObjectiveReport;
use App\Repositories\ObjectiveReportRepository;
use App\Services\ObjectiveReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ObjectiveReportController extends Controller
{
    public function __construct(
        protected ObjectiveReportService $objectiveReportService,
        protected ObjectiveReportRepository $objectiveReportRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->objectiveReportRepository->paginateForParent(parentId());

        return view('objective-report.index', compact('records'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = new ObjectiveReport(['chart_source_sort_order' => 0]);
        $performanceRows = old('performance_rows', ObjectiveReportService::defaultPerformanceRows());
        $analysisRows = old('analysis_rows', ObjectiveReportService::defaultAnalysisRows());

        return view('objective-report.create', compact('report', 'performanceRows', 'analysisRows'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->objectiveReportService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('objective-report.show', encrypt($record->id))
            ->with('success', __('objective report saved'));
    }

    public function show(string $objective_report): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->objectiveReportRepository->findForParentWithRelationsOrFail(
            (int) decrypt($objective_report),
            parentId()
        );

        return view('objective-report.show', ['report' => $report]);
    }

    public function edit(string $objective_report): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->objectiveReportRepository->findForParentWithRelationsOrFail(
            (int) decrypt($objective_report),
            parentId()
        );

        $performanceRows = old('performance_rows', $this->performanceRowsToInput($report));
        $analysisRows = old('analysis_rows', $this->analysisRowsToInput($report));

        return view('objective-report.edit', compact('report', 'performanceRows', 'analysisRows'));
    }

    public function update(Request $request, string $objective_report): RedirectResponse
    {
        if (! \Auth::user()->can('edit objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->objectiveReportRepository->findForParentWithRelationsOrFail(
            (int) decrypt($objective_report),
            parentId()
        );

        try {
            $this->objectiveReportService->updateReport($report, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('objective-report.show', encrypt($report->id))
            ->with('success', __('objective report updated'));
    }

    public function destroy(string $objective_report): RedirectResponse
    {
        if (! \Auth::user()->can('delete objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->objectiveReportRepository->findForParentWithRelationsOrFail(
            (int) decrypt($objective_report),
            parentId()
        );

        $this->objectiveReportRepository->delete($report);

        return redirect()->route('objective-report.index')->with('success', __('objective report deleted'));
    }

    public function print(string $objective_report): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage objective report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->objectiveReportRepository->findForParentWithRelationsOrFail(
            (int) decrypt($objective_report),
            parentId()
        );

        return view('objective-report.print', ['report' => $report]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function performanceRowsToInput(ObjectiveReport $report): array
    {
        return $report->performanceRows->map(function ($row) {
            $out = ['item_label' => $row->item_label];
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('month_%02d', $m);
                $out[$key] = $row->{$key};
            }

            return $out;
        })->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function analysisRowsToInput(ObjectiveReport $report): array
    {
        return $report->analysisRows->map(function ($row) {
            return [
                'root_cause_analysis' => $row->root_cause_analysis,
                'corrective_action' => $row->corrective_action,
                'responsible_person' => $row->responsible_person,
                'target_completion_date' => $row->target_completion_date?->format('Y-m-d'),
                'actual_completion_date' => $row->actual_completion_date?->format('Y-m-d'),
            ];
        })->values()->all();
    }
}
