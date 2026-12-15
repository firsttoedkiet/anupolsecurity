<?php

namespace App\Http\Controllers;

use App\Repositories\EmployeePerformanceFormRepository;
use App\Services\EmployeePerformanceFormService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeePerformanceFormController extends Controller
{
    public function __construct(
        protected EmployeePerformanceFormService $employeePerformanceFormService,
        protected EmployeePerformanceFormRepository $employeePerformanceFormRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->employeePerformanceFormRepository->paginateForParent(parentId());

        return view('employee-performance-form.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('employee-performance-form.create', [
            'd' => $this->employeePerformanceFormService->mergeEvaluationData(null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->employeePerformanceFormService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('employee-performance-form.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('employee-performance-form.index')->with('success', __('employee performance form saved'));
    }

    public function show(int $employee_performance_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employeePerformanceFormRepository->findForParentOrFail(
            $employee_performance_form,
            parentId()
        );
        $d = $this->employeePerformanceFormService->mergeEvaluationData($record->evaluation_data);

        return view('employee-performance-form.show', [
            'form' => $record,
            'd' => $d,
        ]);
    }

    public function edit(int $employee_performance_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employeePerformanceFormRepository->findForParentOrFail(
            $employee_performance_form,
            parentId()
        );
        $d = $this->employeePerformanceFormService->mergeEvaluationData($record->evaluation_data);

        return view('employee-performance-form.edit', [
            'form' => $record,
            'd' => $d,
        ]);
    }

    public function update(Request $request, int $employee_performance_form): RedirectResponse
    {
        if (! \Auth::user()->can('edit employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employeePerformanceFormRepository->findForParentOrFail(
            $employee_performance_form,
            parentId()
        );

        try {
            $this->employeePerformanceFormService->updateForParent($record, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('employee-performance-form.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('employee-performance-form.index')->with('success', __('employee performance form updated'));
    }

    public function destroy(int $employee_performance_form): RedirectResponse
    {
        if (! \Auth::user()->can('delete employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employeePerformanceFormRepository->findForParentOrFail(
            $employee_performance_form,
            parentId()
        );
        $this->employeePerformanceFormRepository->delete($record);

        return redirect()->route('employee-performance-form.index')->with('success', __('employee performance form deleted'));
    }

    public function print(int $employee_performance_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employee performance form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employeePerformanceFormRepository->findForParentOrFail(
            $employee_performance_form,
            parentId()
        );
        $d = $this->employeePerformanceFormService->mergeEvaluationData($record->evaluation_data);

        return view('employee-performance-form.print', [
            'form' => $record,
            'd' => $d,
        ]);
    }
}
