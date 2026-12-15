<?php

namespace App\Http\Controllers;

use App\Repositories\RegisterOfPurposeRepository;
use App\Services\RegisterOfPurposeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterOfPurposeController extends Controller
{
    public function __construct(
        protected RegisterOfPurposeService $registerOfPurposeService,
        protected RegisterOfPurposeRepository $registerOfPurposeRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rows = $this->registerOfPurposeRepository->paginateForParent(parentId());

        return view('register-of-purpose.index', [
            'rows' => $rows,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $suggestedOrder = $this->registerOfPurposeRepository->nextSortOrder(parentId());

        return view('register-of-purpose.create', [
            'suggestedSortOrder' => $suggestedOrder,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->registerOfPurposeService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('register-of-purpose.index')->with('success', __('register of purpose saved'));
    }

    public function show(int $register_of_purpose): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->registerOfPurposeRepository->findForParentOrFail($register_of_purpose, parentId());

        return view('register-of-purpose.show', [
            'registerOfPurpose' => $row,
        ]);
    }

    public function edit(int $register_of_purpose): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->registerOfPurposeRepository->findForParentOrFail($register_of_purpose, parentId());

        return view('register-of-purpose.edit', [
            'registerOfPurpose' => $row,
        ]);
    }

    public function update(Request $request, int $register_of_purpose): RedirectResponse
    {
        if (! \Auth::user()->can('edit register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->registerOfPurposeRepository->findForParentOrFail($register_of_purpose, parentId());

        try {
            $this->registerOfPurposeService->updateForParent($row, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('register-of-purpose.index')->with('success', __('register of purpose updated'));
    }

    public function destroy(int $register_of_purpose): RedirectResponse
    {
        if (! \Auth::user()->can('delete register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $row = $this->registerOfPurposeRepository->findForParentOrFail($register_of_purpose, parentId());
        $this->registerOfPurposeRepository->delete($row);

        return redirect()->route('register-of-purpose.index')->with('success', __('register of purpose deleted'));
    }

    public function printRegister(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage register of purpose')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rows = $this->registerOfPurposeRepository->listOrderedForParent(parentId());

        return view('register-of-purpose.print', [
            'rows' => $rows,
        ]);
    }
}
