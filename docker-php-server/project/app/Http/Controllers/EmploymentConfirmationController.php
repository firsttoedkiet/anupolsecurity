<?php

namespace App\Http\Controllers;

use App\Models\EmploymentConfirmation;
use App\Repositories\EmploymentConfirmationRepository;
use App\Services\EmploymentConfirmationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmploymentConfirmationController extends Controller
{
    public function __construct(
        protected EmploymentConfirmationService $employmentConfirmationService,
        protected EmploymentConfirmationRepository $employmentConfirmationRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->employmentConfirmationRepository->paginateForParent(parentId());

        return view('employment-confirmation.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('employment-confirmation.create', [
            'employmentConfirmation' => new EmploymentConfirmation([
                'manpower_guards' => 0,
                'manpower_team_leaders' => 0,
                'rate_guard_baht_month' => 0,
                'rate_leader_baht_month' => 0,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->employmentConfirmationService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('employment-confirmation.show', encrypt($record->id))
            ->with('success', __('employment confirmation saved'));
    }

    public function show(string $employment_confirmation): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employmentConfirmationRepository->findForParentOrFail(
            (int) decrypt($employment_confirmation),
            parentId()
        );

        return view('employment-confirmation.show', [
            'employmentConfirmation' => $record,
        ]);
    }

    public function edit(string $employment_confirmation): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employmentConfirmationRepository->findForParentOrFail(
            (int) decrypt($employment_confirmation),
            parentId()
        );

        return view('employment-confirmation.edit', [
            'employmentConfirmation' => $record,
        ]);
    }

    public function update(Request $request, string $employment_confirmation): RedirectResponse
    {
        if (! \Auth::user()->can('edit employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employmentConfirmationRepository->findForParentOrFail(
            (int) decrypt($employment_confirmation),
            parentId()
        );

        try {
            $this->employmentConfirmationService->updateForParent($record, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('employment-confirmation.show', encrypt($record->id))
            ->with('success', __('employment confirmation updated'));
    }

    public function destroy(string $employment_confirmation): RedirectResponse
    {
        if (! \Auth::user()->can('delete employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employmentConfirmationRepository->findForParentOrFail(
            (int) decrypt($employment_confirmation),
            parentId()
        );

        $this->employmentConfirmationRepository->delete($record);

        return redirect()->route('employment-confirmation.index')->with('success', __('employment confirmation deleted'));
    }

    public function print(string $employment_confirmation): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employment confirmation')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->employmentConfirmationRepository->findForParentOrFail(
            (int) decrypt($employment_confirmation),
            parentId()
        );

        return view('employment-confirmation.print', [
            'employmentConfirmation' => $record,
        ]);
    }
}
