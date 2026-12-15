<?php

namespace App\Http\Controllers;

use App\Repositories\PatrolOperationPlanRepository;
use App\Services\PatrolOperationPlanService;
use App\Services\PatrolOperationPlanSignatureImageService;
use App\Services\SafectStockReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PatrolOperationPlanController extends Controller
{
    public function __construct(
        protected PatrolOperationPlanService $patrolOperationPlanService,
        protected PatrolOperationPlanRepository $patrolOperationPlanRepository,
    ) {
    }

    public function index()
    {
        if (! \Auth::user()->can('manage patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plans = $this->patrolOperationPlanRepository->paginateForParent(parentId());

        return view('patrol-operation-plan.index', compact('plans'));
    }

    public function create()
    {
        if (! \Auth::user()->can('create patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $defaultRowCount = 15;
        $periodMonth = (int) now()->month;
        $periodYearBe = (int) now()->year + 543;

        return view('patrol-operation-plan.create', compact('defaultRowCount', 'periodMonth', 'periodYearBe'));
    }

    public function store(Request $request)
    {
        if (! \Auth::user()->can('create patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $plan = $this->patrolOperationPlanService->createPlan(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('patrol-operation-plan.show', encrypt($plan->id))
            ->with('success', __('patrol operation plan saved'));
    }

    public function show($id)
    {
        if (! \Auth::user()->can('manage patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->patrolOperationPlanRepository->findForParentOrFail(decrypt($id), parentId());

        return view('patrol-operation-plan.show', compact('plan'));
    }

    public function edit($id)
    {
        if (! \Auth::user()->can('edit patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->patrolOperationPlanRepository->findForParentOrFail(decrypt($id), parentId());

        return view('patrol-operation-plan.edit', compact('plan'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->patrolOperationPlanRepository->findForParentOrFail(decrypt($id), parentId());

        try {
            $this->patrolOperationPlanService->updatePlan($plan, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('patrol-operation-plan.show', encrypt($plan->id))
            ->with('success', __('patrol operation plan saved'));
    }

    public function destroy($id, PatrolOperationPlanSignatureImageService $patrolOperationPlanSignatureImageService)
    {
        if (! \Auth::user()->can('delete patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->patrolOperationPlanRepository->findForParentOrFail(decrypt($id), parentId());
        $patrolOperationPlanSignatureImageService->deleteStoredSignatures($plan);
        $this->patrolOperationPlanRepository->delete($plan);

        return redirect()->route('patrol-operation-plan.index')
            ->with('success', __('patrol operation plan deleted'));
    }

    public function print($id)
    {
        if (! \Auth::user()->can('manage patrol operation plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $plan = $this->patrolOperationPlanRepository->findForParentOrFail(decrypt($id), parentId());
        $calendar = app(SafectStockReportService::class);
        $effectiveDays = $calendar->effectiveDayCount((int) $plan->period_month, (int) $plan->period_year_be);
        $yearAd = $calendar->gregorianYearFromBe((int) $plan->period_year_be);

        return view('patrol-operation-plan.print', compact('plan', 'effectiveDays', 'yearAd', 'calendar'));
    }
}
