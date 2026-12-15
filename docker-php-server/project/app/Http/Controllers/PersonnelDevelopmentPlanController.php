<?php

namespace App\Http\Controllers;

use App\Repositories\PersonnelDevelopmentPlanRepository;
use App\Services\PersonnelDevelopmentPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonnelDevelopmentPlanController extends Controller
{
    public function __construct(
        protected PersonnelDevelopmentPlanService $personnelDevelopmentPlanService,
        protected PersonnelDevelopmentPlanRepository $personnelDevelopmentPlanRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->personnelDevelopmentPlanRepository->paginateForParent(parentId());

        return view('personnel-development-plan.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('personnel-development-plan.create', [
            'rows' => $this->personnelDevelopmentPlanService->rowsForIndexForm(old('rows')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->personnelDevelopmentPlanService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('personnel-development-plan.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('personnel-development-plan.index')->with('success', __('personnel development plan saved'));
    }

    public function show(int $personnel_development_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->personnelDevelopmentPlanRepository->findForParentOrFail(
            $personnel_development_plan,
            parentId()
        );
        $rows = $this->normalizeRowsForDisplay($plan->rows);

        return view('personnel-development-plan.show', [
            'plan' => $plan,
            'rows' => $rows,
        ]);
    }

    public function edit(int $personnel_development_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->personnelDevelopmentPlanRepository->findForParentOrFail(
            $personnel_development_plan,
            parentId()
        );

        return view('personnel-development-plan.edit', [
            'plan' => $plan,
            'rows' => $this->personnelDevelopmentPlanService->rowsForEditForm($plan->rows, old('rows')),
        ]);
    }

    public function update(Request $request, int $personnel_development_plan): RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->personnelDevelopmentPlanRepository->findForParentOrFail(
            $personnel_development_plan,
            parentId()
        );

        try {
            $this->personnelDevelopmentPlanService->updateForParent($plan, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('personnel-development-plan.edit', $plan->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('personnel-development-plan.index')->with('success', __('personnel development plan updated'));
    }

    public function destroy(int $personnel_development_plan): RedirectResponse
    {
        if (! \Auth::user()->can('delete personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->personnelDevelopmentPlanRepository->findForParentOrFail(
            $personnel_development_plan,
            parentId()
        );
        $this->personnelDevelopmentPlanRepository->delete($plan);

        return redirect()->route('personnel-development-plan.index')->with('success', __('personnel development plan deleted'));
    }

    public function print(int $personnel_development_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel development plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->personnelDevelopmentPlanRepository->findForParentOrFail(
            $personnel_development_plan,
            parentId()
        );
        $rows = $this->personnelDevelopmentPlanService->rowsForPrint($plan);

        return view('personnel-development-plan.print', [
            'plan' => $plan,
            'rows' => $rows,
        ]);
    }

    /**
     * @param  mixed  $storedRows
     * @return list<array<string, mixed>>
     */
    protected function normalizeRowsForDisplay($storedRows): array
    {
        $out = [];
        foreach (($storedRows ?? []) as $r) {
            if (is_array($r)) {
                $out[] = PersonnelDevelopmentPlanService::normalizeRowMerge($r);
            }
        }

        return $out;
    }
}
