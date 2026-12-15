<?php

namespace App\Http\Controllers;

use App\Repositories\InternalAuditorListRepository;
use App\Services\InternalAuditorListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InternalAuditorListController extends Controller
{
    public function __construct(
        protected InternalAuditorListService $internalAuditorListService,
        protected InternalAuditorListRepository $internalAuditorListRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->internalAuditorListRepository->paginateForParent(parentId());

        return view('list-of-internal-auditors.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('list-of-internal-auditors.create', [
            'auditors' => $this->internalAuditorListService->auditorsForCreateForm(old('auditors')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->internalAuditorListService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('list-of-internal-auditors.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('list-of-internal-auditors.index')->with('success', __('internal auditor list saved'));
    }

    public function show(int $internal_auditor_list): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditorListRepository->findForParentOrFail($internal_auditor_list, parentId());

        return view('list-of-internal-auditors.show', [
            'internalAuditorList' => $record,
        ]);
    }

    public function edit(int $internal_auditor_list): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditorListRepository->findForParentOrFail($internal_auditor_list, parentId());

        return view('list-of-internal-auditors.edit', [
            'internalAuditorList' => $record,
            'auditors' => $this->internalAuditorListService->auditorsForEditForm($record->auditors, old('auditors')),
        ]);
    }

    public function update(Request $request, int $internal_auditor_list): RedirectResponse
    {
        if (! \Auth::user()->can('edit list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditorListRepository->findForParentOrFail($internal_auditor_list, parentId());

        try {
            $this->internalAuditorListService->updateForParent($record, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('list-of-internal-auditors.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('list-of-internal-auditors.index')->with('success', __('internal auditor list updated'));
    }

    public function destroy(int $internal_auditor_list): RedirectResponse
    {
        if (! \Auth::user()->can('delete list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditorListRepository->findForParentOrFail($internal_auditor_list, parentId());
        $this->internalAuditorListRepository->delete($record);

        return redirect()->route('list-of-internal-auditors.index')->with('success', __('internal auditor list deleted'));
    }

    public function print(int $internal_auditor_list): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage list of internal auditors')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->internalAuditorListRepository->findForParentOrFail($internal_auditor_list, parentId());
        $payload = $this->internalAuditorListService->printPayloadFromModel($record);

        return view('list-of-internal-auditors.print', array_merge($payload, [
            'internalAuditorList' => $record,
        ]));
    }
}
