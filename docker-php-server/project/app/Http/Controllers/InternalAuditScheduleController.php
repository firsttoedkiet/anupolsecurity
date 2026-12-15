<?php

namespace App\Http\Controllers;

use App\Repositories\InternalAuditScheduleRepository;
use App\Services\InternalAuditScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InternalAuditScheduleController extends Controller
{
    public function __construct(
        protected InternalAuditScheduleService $internalAuditScheduleService,
        protected InternalAuditScheduleRepository $internalAuditScheduleRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->internalAuditScheduleRepository->paginateForParent(parentId());

        return view('internal-audit-schedule.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('internal-audit-schedule.create', [
            'scheduleRows' => $this->internalAuditScheduleService->scheduleRowsForCreateForm(old('schedule_rows')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->internalAuditScheduleService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('internal-audit-schedule.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('internal-audit-schedule.index')->with('success', __('internal audit schedule saved'));
    }

    public function show(int $internal_audit_schedule): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditScheduleRepository->findForParentOrFail($internal_audit_schedule, parentId());

        return view('internal-audit-schedule.show', [
            'schedule' => $record,
        ]);
    }

    public function edit(int $internal_audit_schedule): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditScheduleRepository->findForParentOrFail($internal_audit_schedule, parentId());

        return view('internal-audit-schedule.edit', [
            'schedule' => $record,
            'scheduleRows' => $this->internalAuditScheduleService->scheduleRowsForEditForm($record->schedule_rows, old('schedule_rows')),
        ]);
    }

    public function update(Request $request, int $internal_audit_schedule): RedirectResponse
    {
        if (! \Auth::user()->can('edit internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditScheduleRepository->findForParentOrFail($internal_audit_schedule, parentId());

        try {
            $this->internalAuditScheduleService->updateForParent($record, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('internal-audit-schedule.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('internal-audit-schedule.index')->with('success', __('internal audit schedule updated'));
    }

    public function destroy(int $internal_audit_schedule): RedirectResponse
    {
        if (! \Auth::user()->can('delete internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditScheduleRepository->findForParentOrFail($internal_audit_schedule, parentId());
        $this->internalAuditScheduleRepository->delete($record);

        return redirect()->route('internal-audit-schedule.index')->with('success', __('internal audit schedule deleted'));
    }

    public function print(int $internal_audit_schedule): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage internal audit schedule')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditScheduleRepository->findForParentOrFail($internal_audit_schedule, parentId());
        $payload = $this->internalAuditScheduleService->printPayloadFromModel($record);

        return view('internal-audit-schedule.print', array_merge($payload, [
            'schedule' => $record,
        ]));
    }
}
