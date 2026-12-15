<?php

namespace App\Http\Controllers;

use App\Repositories\InternalAuditPlanRepository;
use App\Services\InternalAuditPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InternalAuditPlanController extends Controller
{
    public function __construct(
        protected InternalAuditPlanService $internalAuditPlanService,
        protected InternalAuditPlanRepository $internalAuditPlanRepository,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->internalAuditPlanRepository->paginateForParent(parentId());

        return view('internal-audit-plan.index', [
            'records' => $records,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('create internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('internal-audit-plan.create', [
            'formGroups' => $this->internalAuditPlanService->groupsForCreateForm($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->internalAuditPlanService->createForParent(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('internal-audit-plan.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('internal-audit-plan.index')->with('success', __('internal audit plan saved'));
    }

    public function show(int $internal_audit_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditPlanRepository->findForParentOrFail($internal_audit_plan, parentId());

        return view('internal-audit-plan.show', [
            'record' => $record,
        ]);
    }

    public function edit(Request $request, int $internal_audit_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditPlanRepository->findForParentOrFail($internal_audit_plan, parentId());

        $formGroups = InternalAuditPlanService::groupsFromRecord($record->groups);
        if (old('iap_groups') !== null && is_array(old('iap_groups'))) {
            $formGroups = $this->internalAuditPlanService->groupsForCreateForm($request);
        }

        return view('internal-audit-plan.edit', [
            'record' => $record,
            'formGroups' => $formGroups,
        ]);
    }

    public function update(Request $request, int $internal_audit_plan): RedirectResponse
    {
        if (! \Auth::user()->can('edit internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditPlanRepository->findForParentOrFail($internal_audit_plan, parentId());

        try {
            $this->internalAuditPlanService->updateForParent($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('internal-audit-plan.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('internal-audit-plan.index')->with('success', __('internal audit plan updated'));
    }

    public function destroy(int $internal_audit_plan): RedirectResponse
    {
        if (! \Auth::user()->can('delete internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditPlanRepository->findForParentOrFail($internal_audit_plan, parentId());
        $this->internalAuditPlanRepository->delete($record);

        return redirect()->route('internal-audit-plan.index')->with('success', __('internal audit plan deleted'));
    }

    public function print(int $internal_audit_plan): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage internal audit plan')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditPlanRepository->findForParentOrFail($internal_audit_plan, parentId());

        return view('internal-audit-plan.print', [
            'record' => $record,
        ]);
    }
}
