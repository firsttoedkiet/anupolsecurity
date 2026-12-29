<?php

namespace App\Http\Controllers;

use App\Models\DocumentRegistration;
use App\Support\DocumentTypeCatalog;
use App\Repositories\DocumentRegistrationRepository;
use App\Services\DocumentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentRegistrationController extends Controller
{
    public function __construct(
        protected DocumentRegistrationService $documentRegistrationService,
        protected DocumentRegistrationRepository $documentRegistrationRepository,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'document_type' => ['nullable', 'string', Rule::in(DocumentRegistration::allowedTypes())],
        ]);

        $filterType = $validated['document_type'] ?? null;
        $documents = $this->documentRegistrationRepository->paginateForParent(parentId(), $filterType);

        return view('document-registration.index', [
            'documents' => $documents,
            'filterType' => $filterType,
            'typeLabels' => DocumentRegistration::typeLabels(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('document-registration.create', [
            'typeLabels' => DocumentRegistration::typeLabels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->documentRegistrationService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('document-registration.index')->with('success', __('document registration saved'));
    }

    public function show(int $document_registration): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRegistration = $this->documentRegistrationRepository->findForParentOrFail(
            $document_registration,
            parentId()
        );

        return view('document-registration.show', [
            'documentRegistration' => $documentRegistration,
            'typeLabels' => DocumentRegistration::typeLabels(),
        ]);
    }

    public function edit(int $document_registration): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRegistration = $this->documentRegistrationRepository->findForParentOrFail(
            $document_registration,
            parentId()
        );

        return view('document-registration.edit', [
            'documentRegistration' => $documentRegistration,
            'typeLabels' => DocumentTypeCatalog::withCurrent($documentRegistration->document_type),
        ]);
    }

    public function update(Request $request, int $document_registration): RedirectResponse
    {
        if (! \Auth::user()->can('edit document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRegistration = $this->documentRegistrationRepository->findForParentOrFail(
            $document_registration,
            parentId()
        );

        try {
            $this->documentRegistrationService->updateForParent($documentRegistration, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('document-registration.index')->with('success', __('document registration updated'));
    }

    public function destroy(int $document_registration): RedirectResponse
    {
        if (! \Auth::user()->can('delete document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRegistration = $this->documentRegistrationRepository->findForParentOrFail(
            $document_registration,
            parentId()
        );

        $this->documentRegistrationRepository->delete($documentRegistration);

        return redirect()->route('document-registration.index')->with('success', __('document registration deleted'));
    }

    public function printRegister(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage document registration')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $types = $this->documentRegistrationService->validatedPrintDocumentTypes($request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('document-registration.index')
                ->with('error', $e->validator->errors()->first())
                ->withErrors($e->validator);
        }

        $sections = [];
        foreach ($types as $documentType) {
            $sections[$documentType] = $this->documentRegistrationRepository->listForParentAndType(
                parentId(),
                $documentType
            );
        }

        return view('document-registration.print', [
            'sections' => $sections,
            'typeLabels' => DocumentRegistration::typeLabels(),
        ]);
    }
}
