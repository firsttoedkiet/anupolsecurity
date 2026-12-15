<?php

namespace App\Http\Controllers;

use App\Repositories\PersonnelVerificationRepository;
use App\Services\PersonnelVerificationService;
use App\Services\PersonnelVerificationSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonnelVerificationController extends Controller
{
    public function __construct(
        protected PersonnelVerificationService $personnelVerificationService,
        protected PersonnelVerificationRepository $personnelVerificationRepository,
        protected PersonnelVerificationSignatureImageService $personnelVerificationSignatureImageService,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->personnelVerificationRepository->paginateForParent(parentId());

        return view('personnel-verification.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('personnel-verification.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->personnelVerificationService->createForParent(parentId(), $request);
            $this->personnelVerificationSignatureImageService->syncInlineSignatures($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('personnel-verification.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('personnel-verification.index')->with('success', __('personnel verification saved'));
    }

    public function show(int $personnel_verification): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->personnelVerificationRepository->findForParentOrFail($personnel_verification, parentId());

        return view('personnel-verification.show', [
            'record' => $record,
        ]);
    }

    public function edit(int $personnel_verification): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->personnelVerificationRepository->findForParentOrFail($personnel_verification, parentId());

        return view('personnel-verification.edit', [
            'record' => $record,
        ]);
    }

    public function update(Request $request, int $personnel_verification): RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->personnelVerificationRepository->findForParentOrFail($personnel_verification, parentId());

        try {
            $this->personnelVerificationService->updateForParent($record, $request);
            $this->personnelVerificationSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('personnel-verification.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('personnel-verification.index')->with('success', __('personnel verification updated'));
    }

    public function destroy(int $personnel_verification): RedirectResponse
    {
        if (! \Auth::user()->can('delete personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->personnelVerificationRepository->findForParentOrFail($personnel_verification, parentId());
        $this->personnelVerificationSignatureImageService->deleteStoredSignatures($record);
        $this->personnelVerificationRepository->delete($record);

        return redirect()->route('personnel-verification.index')->with('success', __('personnel verification deleted'));
    }

    public function print(int $personnel_verification): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel verification')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->personnelVerificationRepository->findForParentOrFail($personnel_verification, parentId());

        return view('personnel-verification.print', [
            'record' => $record,
        ]);
    }
}
