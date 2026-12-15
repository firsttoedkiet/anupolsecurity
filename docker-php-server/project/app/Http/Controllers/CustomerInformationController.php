<?php

namespace App\Http\Controllers;

use App\Repositories\CustomerInformationRepository;
use App\Services\CustomerInformationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerInformationController extends Controller
{
    public function __construct(
        protected CustomerInformationService $customerInformationService,
        protected CustomerInformationRepository $customerInformationRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('customer-information.index', [
            'records' => $this->customerInformationRepository->paginateForParent(parentId()),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('customer-information.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->customerInformationService->createForParent(
                parentId(),
                $request->all(),
                $request->file('agency_map'),
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('customer-information.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('customer-information.index')->with('success', __('basic customer information saved'));
    }

    public function show(int $customer_information): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('customer-information.show', [
            'record' => $this->customerInformationRepository->findForParentOrFail($customer_information, parentId()),
        ]);
    }

    public function edit(int $customer_information): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('customer-information.edit', [
            'record' => $this->customerInformationRepository->findForParentOrFail($customer_information, parentId()),
        ]);
    }

    public function update(Request $request, int $customer_information): RedirectResponse
    {
        if (! \Auth::user()->can('edit basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->customerInformationRepository->findForParentOrFail($customer_information, parentId());

        try {
            $this->customerInformationService->updateForParent(
                $record,
                $request->all(),
                $request->file('agency_map'),
                $request->boolean('remove_agency_map'),
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('customer-information.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('customer-information.index')->with('success', __('basic customer information updated'));
    }

    public function destroy(int $customer_information): RedirectResponse
    {
        if (! \Auth::user()->can('delete basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->customerInformationService->deleteForParent(
            $this->customerInformationRepository->findForParentOrFail($customer_information, parentId()),
        );

        return redirect()->route('customer-information.index')->with('success', __('basic customer information deleted'));
    }

    public function print(int $customer_information): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage basic customer information')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('customer-information.print', [
            'record' => $this->customerInformationRepository->findForParentOrFail($customer_information, parentId()),
        ]);
    }
}
