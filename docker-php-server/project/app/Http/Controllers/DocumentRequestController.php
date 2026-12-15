<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequest;
use App\Repositories\DocumentRequestRepository;
use App\Services\DocumentRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentRequestController extends Controller
{
    public function __construct(
        protected DocumentRequestService $documentRequestService,
        protected DocumentRequestRepository $documentRequestRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->documentRequestRepository->paginateForParent(parentId());

        return view('document-request.index', compact('records'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRequest = new DocumentRequest([
            'request_date' => now()->toDateString(),
        ]);
        $distributionRows = old('distribution_rows', DocumentRequestService::defaultDistributionRows());

        return view('document-request.create', compact('documentRequest', 'distributionRows'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->documentRequestService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('document-request.show', encrypt($record->id))
            ->with('success', __('document request saved'));
    }

    public function show(string $document_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRequest = $this->documentRequestRepository->findForParentWithRelationsOrFail(
            (int) decrypt($document_request),
            parentId()
        );

        return view('document-request.show', compact('documentRequest'));
    }

    public function edit(string $document_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRequest = $this->documentRequestRepository->findForParentWithRelationsOrFail(
            (int) decrypt($document_request),
            parentId()
        );

        $distributionRows = old('distribution_rows', $this->distributionRowsToInput($documentRequest));

        return view('document-request.edit', compact('documentRequest', 'distributionRows'));
    }

    public function update(Request $request, string $document_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRequest = $this->documentRequestRepository->findForParentWithRelationsOrFail(
            (int) decrypt($document_request),
            parentId()
        );

        try {
            $this->documentRequestService->updateRecord($documentRequest, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('document-request.show', encrypt($documentRequest->id))
            ->with('success', __('document request updated'));
    }

    public function destroy(string $document_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRequest = $this->documentRequestRepository->findForParentWithRelationsOrFail(
            (int) decrypt($document_request),
            parentId()
        );

        $this->documentRequestRepository->delete($documentRequest);

        return redirect()->route('document-request.index')->with('success', __('document request deleted'));
    }

    public function print(string $document_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage document request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $documentRequest = $this->documentRequestRepository->findForParentWithRelationsOrFail(
            (int) decrypt($document_request),
            parentId()
        );

        return view('document-request.print', compact('documentRequest'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function distributionRowsToInput(DocumentRequest $documentRequest): array
    {
        $rows = $documentRequest->distributionRows->map(function ($row) {
            return [
                'recipient_name' => $row->recipient_name,
                'department' => $row->department,
                'receive_date' => $row->receive_date?->format('Y-m-d'),
                'return_date' => $row->return_date?->format('Y-m-d'),
            ];
        })->values()->all();

        if ($rows === []) {
            return DocumentRequestService::defaultDistributionRows();
        }

        while (count($rows) < 5) {
            $rows[] = [
                'recipient_name' => '',
                'department' => '',
                'receive_date' => null,
                'return_date' => null,
            ];
        }

        return $rows;
    }
}
