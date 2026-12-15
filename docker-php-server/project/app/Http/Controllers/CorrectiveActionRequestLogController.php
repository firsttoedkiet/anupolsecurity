<?php

namespace App\Http\Controllers;

use App\Repositories\CorrectiveActionRequestLogRepository;
use App\Services\CorrectiveActionRequestLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CorrectiveActionRequestLogController extends Controller
{
    public function __construct(
        protected CorrectiveActionRequestLogService $correctiveActionRequestLogService,
        protected CorrectiveActionRequestLogRepository $correctiveActionRequestLogRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rows = $this->correctiveActionRequestLogRepository->paginateForParent(parentId());

        return view('register-of-application-forms.index', [
            'rows' => $rows,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('register-of-application-forms.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->correctiveActionRequestLogService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('register-of-application-forms.index')->with('success', __('car corrective request log saved'));
    }

    public function show(int $corrective_action_request_log): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->correctiveActionRequestLogRepository->findForParentOrFail($corrective_action_request_log, parentId());

        return view('register-of-application-forms.show', [
            'correctiveActionRequestLog' => $row,
        ]);
    }

    public function edit(int $corrective_action_request_log): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->correctiveActionRequestLogRepository->findForParentOrFail($corrective_action_request_log, parentId());

        return view('register-of-application-forms.edit', [
            'correctiveActionRequestLog' => $row,
        ]);
    }

    public function update(Request $request, int $corrective_action_request_log): RedirectResponse
    {
        if (! \Auth::user()->can('edit corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->correctiveActionRequestLogRepository->findForParentOrFail($corrective_action_request_log, parentId());

        try {
            $this->correctiveActionRequestLogService->updateForParent($row, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('register-of-application-forms.index')->with('success', __('car corrective request log updated'));
    }

    public function destroy(int $corrective_action_request_log): RedirectResponse
    {
        if (! \Auth::user()->can('delete corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->correctiveActionRequestLogRepository->findForParentOrFail($corrective_action_request_log, parentId());
        $this->correctiveActionRequestLogRepository->delete($row);

        return redirect()->route('register-of-application-forms.index')->with('success', __('car corrective request log deleted'));
    }

    public function printRegister(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage corrective action request log')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rows = $this->correctiveActionRequestLogRepository->listForParentOrdered(parentId());

        return view('register-of-application-forms.print', [
            'rows' => $rows,
        ]);
    }
}
