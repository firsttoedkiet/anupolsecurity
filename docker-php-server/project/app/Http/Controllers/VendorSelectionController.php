<?php

namespace App\Http\Controllers;

use App\Services\VendorSelectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorSelectionController extends Controller
{
    public function __construct(
        protected VendorSelectionService $vendorSelectionService
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $records = $this->vendorSelectionService->paginateForIndex(parentId());
        $reportYearCe = (int) date('Y');

        return view('vendor-selection.index', compact('records', 'reportYearCe'));
    }

    public function reportAvl(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $calendarYearCe = $this->vendorSelectionService->calendarYearCeFromYearQuery(
            $request->query('year') !== null ? (string) $request->query('year') : null
        );
        if ($calendarYearCe === null) {
            return redirect()->route('vendor-selection.index')->with('error', __('vendor_selection_report_invalid_year'));
        }

        $rows = $this->vendorSelectionService->avlReportRows(parentId(), $calendarYearCe);

        return view('vendor-selection.report-avl', [
            'rows' => $rows,
            'calendarYearCe' => $calendarYearCe,
            'yearBe' => $calendarYearCe + 543,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $record = new \App\Models\VendorSelection();

        return view('vendor-selection.create', [
            'record' => $record,
            'contacts' => \App\Models\VendorSelection::defaultContactRows(),
            'evaluations' => \App\Models\VendorSelection::defaultEvaluationRows(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $validator = $this->vendorSelectionService->validateStore($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $created = $this->vendorSelectionService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );

        return redirect()
            ->route('vendor-selection.show', encrypt($created->id))
            ->with('success', __('vendor_selection_saved'));
    }

    public function show(string $vendor_selection): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorSelectionService->findForParent((int) decrypt($vendor_selection), parentId());
        if (! $record) {
            return redirect()->route('vendor-selection.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('vendor-selection.show', compact('record'));
    }

    public function edit(string $vendor_selection): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorSelectionService->findForParent((int) decrypt($vendor_selection), parentId());
        if (! $record) {
            return redirect()->route('vendor-selection.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('vendor-selection.edit', [
            'record' => $record,
            'contacts' => $record->contactsList(),
            'evaluations' => $record->evaluationsList(),
        ]);
    }

    public function update(Request $request, string $vendor_selection): RedirectResponse
    {
        if (! \Auth::user()->can('edit vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorSelectionService->findForParent((int) decrypt($vendor_selection), parentId());
        if (! $record) {
            return redirect()->route('vendor-selection.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $validator = $this->vendorSelectionService->validateUpdate($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->vendorSelectionService->update($record, $validator->validated());

        return redirect()
            ->route('vendor-selection.show', encrypt($record->id))
            ->with('success', __('แก้ไขข้อมูลเรียบร้อย'));
    }

    public function destroy(string $vendor_selection): RedirectResponse
    {
        if (! \Auth::user()->can('delete vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorSelectionService->findForParent((int) decrypt($vendor_selection), parentId());
        if (! $record) {
            return redirect()->route('vendor-selection.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $record->delete();

        return redirect()->route('vendor-selection.index')->with('success', __('ลบเรียบร้อย'));
    }

    public function print(string $vendor_selection): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor selection')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorSelectionService->findForParent((int) decrypt($vendor_selection), parentId());
        if (! $record) {
            return redirect()->route('vendor-selection.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('vendor-selection.print', [
            'record' => $record,
            'contacts' => $record->contactsList(),
            'evaluations' => $record->evaluationsList(),
        ]);
    }

    protected function permissionDeniedRedirect(): RedirectResponse
    {
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
