<?php

namespace App\Http\Controllers;

use App\Repositories\ManagementPlanRepository;
use App\Services\ManagementPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManagementPlanController extends Controller
{
    public function __construct(
        protected ManagementPlanService $managementPlanService,
        protected ManagementPlanRepository $managementPlanRepository,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->managementPlanRepository->paginateForParent(parentId());

        return view('management-plan.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('management-plan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->managementPlanService->createForParent(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('management-plan.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('management-plan.index')->with('success', __('management plan document saved'));
    }

    public function show(int $management_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->managementPlanRepository->findForParentOrFail($management_plan, parentId());

        return view('management-plan.show', [
            'record' => $record,
        ]);
    }

    public function edit(int $management_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->managementPlanRepository->findForParentOrFail($management_plan, parentId());

        return view('management-plan.edit', [
            'record' => $record,
        ]);
    }

    public function update(Request $request, int $management_plan): RedirectResponse
    {
        if (! \Auth::user()->can('edit management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->managementPlanRepository->findForParentOrFail($management_plan, parentId());

        try {
            $this->managementPlanService->updateForParent($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('management-plan.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('management-plan.index')->with('success', __('management plan document updated'));
    }

    public function destroy(int $management_plan): RedirectResponse
    {
        if (! \Auth::user()->can('delete management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->managementPlanRepository->findForParentOrFail($management_plan, parentId());
        $this->managementPlanRepository->delete($record);

        return redirect()->route('management-plan.index')->with('success', __('management plan document deleted'));
    }

    public function print(int $management_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage management plan document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->managementPlanRepository->findForParentOrFail($management_plan, parentId());

        return view('management-plan.print', [
            'record' => $record,
        ]);
    }
}
