<?php

namespace App\Http\Controllers;

use App\Repositories\CalibrationHistoryRepository;
use App\Services\CalibrationHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalibrationHistoryController extends Controller
{
    public function __construct(
        protected CalibrationHistoryService $calibrationHistoryService,
        protected CalibrationHistoryRepository $calibrationHistoryRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->calibrationHistoryRepository->paginateForParent(parentId());

        return view('calibration-history.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('calibration-history.create', [
            'rows' => $this->calibrationHistoryService->rowsForIndexForm(old('rows')),
            'departmentOptions' => $this->calibrationHistoryService->departmentSelectOptionsForParent(parentId(), old('department')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->calibrationHistoryService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('calibration-history.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('calibration-history.index')->with('success', __('calibration history saved'));
    }

    public function show(int $calibration_history): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->calibrationHistoryRepository->findForParentOrFail($calibration_history, parentId());

        return view('calibration-history.show', [
            'calibrationHistory' => $record,
        ]);
    }

    public function edit(int $calibration_history): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->calibrationHistoryRepository->findForParentOrFail($calibration_history, parentId());

        return view('calibration-history.edit', [
            'calibrationHistory' => $record,
            'rows' => $this->calibrationHistoryService->rowsForEditForm($record->rows, old('rows')),
            'departmentOptions' => $this->calibrationHistoryService->departmentSelectOptionsForParent(
                parentId(),
                old('department', $record->department)
            ),
        ]);
    }

    public function update(Request $request, int $calibration_history): RedirectResponse
    {
        if (! \Auth::user()->can('edit calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->calibrationHistoryRepository->findForParentOrFail($calibration_history, parentId());

        try {
            $this->calibrationHistoryService->updateForParent($record, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('calibration-history.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('calibration-history.index')->with('success', __('calibration history updated'));
    }

    public function destroy(int $calibration_history): RedirectResponse
    {
        if (! \Auth::user()->can('delete calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->calibrationHistoryRepository->findForParentOrFail($calibration_history, parentId());
        $this->calibrationHistoryRepository->delete($record);

        return redirect()->route('calibration-history.index')->with('success', __('calibration history deleted'));
    }

    public function print(int $calibration_history): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage calibration history')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->calibrationHistoryRepository->findForParentOrFail($calibration_history, parentId());
        $payload = $this->calibrationHistoryService->printPayloadFromModel($record);

        return view('calibration-history.print', array_merge($payload, [
            'calibrationHistory' => $record,
        ]));
    }
}
