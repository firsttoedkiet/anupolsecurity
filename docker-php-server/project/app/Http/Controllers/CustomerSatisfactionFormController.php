<?php

namespace App\Http\Controllers;

use App\Repositories\CustomerSatisfactionFormRepository;
use App\Services\CustomerSatisfactionFormService;
use App\Services\CustomerSatisfactionFormSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerSatisfactionFormController extends Controller
{
    public function __construct(
        protected CustomerSatisfactionFormService $customerSatisfactionFormService,
        protected CustomerSatisfactionFormRepository $customerSatisfactionFormRepository,
        protected CustomerSatisfactionFormSignatureImageService $customerSatisfactionFormSignatureImageService,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->customerSatisfactionFormRepository->paginateForParent(parentId());

        return view('customer-satisfaction-form.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('customer-satisfaction-form.create', [
            'items' => $this->customerSatisfactionFormService->itemsForForm(null, old('items')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->customerSatisfactionFormService->createForParent(parentId(), $request->all());
            $this->customerSatisfactionFormSignatureImageService->syncInlineSignatures($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('customer-satisfaction-form.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('customer-satisfaction-form.index')->with('success', __('customer satisfaction form saved'));
    }

    public function show(int $customer_satisfaction_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->customerSatisfactionFormRepository->findForParentOrFail(
            $customer_satisfaction_form,
            parentId()
        );

        return view('customer-satisfaction-form.show', [
            'form' => $form,
            'items' => $this->customerSatisfactionFormService->normalizeItemsInput($form->items ?? []),
        ]);
    }

    public function edit(int $customer_satisfaction_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->customerSatisfactionFormRepository->findForParentOrFail(
            $customer_satisfaction_form,
            parentId()
        );

        return view('customer-satisfaction-form.edit', [
            'form' => $record,
            'items' => $this->customerSatisfactionFormService->itemsForForm($record->items, old('items')),
        ]);
    }

    public function update(Request $request, int $customer_satisfaction_form): RedirectResponse
    {
        if (! \Auth::user()->can('edit customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->customerSatisfactionFormRepository->findForParentOrFail(
            $customer_satisfaction_form,
            parentId()
        );

        try {
            $this->customerSatisfactionFormService->updateForParent($record, $request->all());
            $this->customerSatisfactionFormSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('customer-satisfaction-form.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('customer-satisfaction-form.index')->with('success', __('customer satisfaction form updated'));
    }

    public function destroy(int $customer_satisfaction_form): RedirectResponse
    {
        if (! \Auth::user()->can('delete customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->customerSatisfactionFormRepository->findForParentOrFail(
            $customer_satisfaction_form,
            parentId()
        );
        $this->customerSatisfactionFormSignatureImageService->deleteStoredSignatures($record);
        $this->customerSatisfactionFormRepository->delete($record);

        return redirect()->route('customer-satisfaction-form.index')->with('success', __('customer satisfaction form deleted'));
    }

    public function print(int $customer_satisfaction_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage customer satisfaction form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->customerSatisfactionFormRepository->findForParentOrFail(
            $customer_satisfaction_form,
            parentId()
        );

        return view('customer-satisfaction-form.print', [
            'form' => $form,
            'items' => $this->customerSatisfactionFormService->normalizeItemsInput($form->items ?? []),
        ]);
    }
}
