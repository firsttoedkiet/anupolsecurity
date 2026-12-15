<?php

namespace App\Http\Controllers;

use App\Repositories\CorrectiveActionRequestRepository;
use App\Services\CorrectiveActionRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CorrectiveActionRequestController extends Controller
{
    public function __construct(
        protected CorrectiveActionRequestService $correctiveActionRequestService,
        protected CorrectiveActionRequestRepository $correctiveActionRequestRepository,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->correctiveActionRequestRepository->paginateForParent(parentId());

        return view('corrective-action-request.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('corrective-action-request.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->correctiveActionRequestService->createForParent(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('corrective-action-request.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('corrective-action-request.index')->with('success', __('car request document saved'));
    }

    public function show(int $corrective_action_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->correctiveActionRequestRepository->findForParentOrFail($corrective_action_request, parentId());

        return view('corrective-action-request.show', [
            'record' => $record,
        ]);
    }

    public function edit(int $corrective_action_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->correctiveActionRequestRepository->findForParentOrFail($corrective_action_request, parentId());

        return view('corrective-action-request.edit', [
            'record' => $record,
        ]);
    }

    public function update(Request $request, int $corrective_action_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->correctiveActionRequestRepository->findForParentOrFail($corrective_action_request, parentId());

        try {
            $this->correctiveActionRequestService->updateForParent($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('corrective-action-request.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('corrective-action-request.index')->with('success', __('car request document updated'));
    }

    public function destroy(int $corrective_action_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->correctiveActionRequestRepository->findForParentOrFail($corrective_action_request, parentId());
        $this->correctiveActionRequestRepository->delete($record);

        return redirect()->route('corrective-action-request.index')->with('success', __('car request document deleted'));
    }

    public function print(int $corrective_action_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage corrective action request document')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->correctiveActionRequestRepository->findForParentOrFail($corrective_action_request, parentId());

        return view('corrective-action-request.print', [
            'record' => $record,
        ]);
    }
}
