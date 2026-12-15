<?php

namespace App\Http\Controllers;

use App\Repositories\DisciplinaryActionRepository;
use App\Services\DisciplinaryActionService;
use App\Services\DisciplinaryActionSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DisciplinaryActionController extends Controller
{
    public function __construct(
        protected DisciplinaryActionService $disciplinaryActionService,
        protected DisciplinaryActionRepository $disciplinaryActionRepository,
        protected DisciplinaryActionSignatureImageService $disciplinaryActionSignatureImageService,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->disciplinaryActionRepository->paginateForParent(parentId());

        return view('disciplinary-action.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('disciplinary-action.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->disciplinaryActionService->createForParent(parentId(), $request);
            $this->disciplinaryActionSignatureImageService->syncInlineSignatures($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('disciplinary-action.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('disciplinary-action.index')->with('success', __('disciplinary action saved'));
    }

    public function show(int $disciplinary_action): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->disciplinaryActionRepository->findForParentOrFail($disciplinary_action, parentId());

        return view('disciplinary-action.show', [
            'record' => $record,
        ]);
    }

    public function edit(int $disciplinary_action): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->disciplinaryActionRepository->findForParentOrFail($disciplinary_action, parentId());

        return view('disciplinary-action.edit', [
            'record' => $record,
        ]);
    }

    public function update(Request $request, int $disciplinary_action): RedirectResponse
    {
        if (! \Auth::user()->can('edit disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->disciplinaryActionRepository->findForParentOrFail($disciplinary_action, parentId());

        try {
            $this->disciplinaryActionService->updateForParent($record, $request);
            $this->disciplinaryActionSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('disciplinary-action.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('disciplinary-action.index')->with('success', __('disciplinary action updated'));
    }

    public function destroy(int $disciplinary_action): RedirectResponse
    {
        if (! \Auth::user()->can('delete disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->disciplinaryActionRepository->findForParentOrFail($disciplinary_action, parentId());
        $this->disciplinaryActionSignatureImageService->deleteStoredSignatures($record);
        $this->disciplinaryActionRepository->delete($record);

        return redirect()->route('disciplinary-action.index')->with('success', __('disciplinary action deleted'));
    }

    public function print(int $disciplinary_action): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage disciplinary action')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->disciplinaryActionRepository->findForParentOrFail($disciplinary_action, parentId());

        return view('disciplinary-action.print', [
            'record' => $record,
        ]);
    }
}
