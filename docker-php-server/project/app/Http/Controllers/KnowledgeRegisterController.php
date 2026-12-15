<?php

namespace App\Http\Controllers;

use App\Repositories\KnowledgeRegisterRepository;
use App\Services\KnowledgeRegisterService;
use App\Services\KnowledgeRegisterSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KnowledgeRegisterController extends Controller
{
    public function __construct(
        protected KnowledgeRegisterService $knowledgeRegisterService,
        protected KnowledgeRegisterRepository $knowledgeRegisterRepository,
        protected KnowledgeRegisterSignatureImageService $signatureImageService,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->knowledgeRegisterRepository->paginateForParent(parentId());

        return view('register-of-knowledge.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('register-of-knowledge.create', [
            'rows' => $this->knowledgeRegisterService->rowsForIndexForm(old('rows')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            DB::transaction(function () use ($request) {
                $record = $this->knowledgeRegisterService->createForParent(parentId(), $request->all());
                $this->signatureImageService->syncInlineSignatures($record, $request);
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('register-of-knowledge.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('register-of-knowledge.index')->with('success', __('knowledge register saved'));
    }

    public function show(int $knowledge_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->knowledgeRegisterRepository->findForParentOrFail($knowledge_register, parentId());

        return view('register-of-knowledge.show', [
            'knowledgeRegister' => $record,
        ]);
    }

    public function edit(int $knowledge_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->knowledgeRegisterRepository->findForParentOrFail($knowledge_register, parentId());

        return view('register-of-knowledge.edit', [
            'knowledgeRegister' => $record,
            'rows' => $this->knowledgeRegisterService->rowsForEditForm($record->rows, old('rows')),
        ]);
    }

    public function update(Request $request, int $knowledge_register): RedirectResponse
    {
        if (! \Auth::user()->can('edit knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->knowledgeRegisterRepository->findForParentOrFail($knowledge_register, parentId());

        try {
            DB::transaction(function () use ($request, $record) {
                $updated = $this->knowledgeRegisterService->updateForParent($record, $request->all());
                $this->signatureImageService->syncInlineSignatures($updated, $request);
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('register-of-knowledge.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('register-of-knowledge.index')->with('success', __('knowledge register updated'));
    }

    public function destroy(int $knowledge_register): RedirectResponse
    {
        if (! \Auth::user()->can('delete knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->knowledgeRegisterRepository->findForParentOrFail($knowledge_register, parentId());
        $this->signatureImageService->deleteAllStoredFiles($record);
        $this->knowledgeRegisterRepository->delete($record);

        return redirect()->route('register-of-knowledge.index')->with('success', __('knowledge register deleted'));
    }

    public function print(int $knowledge_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage knowledge register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->knowledgeRegisterRepository->findForParentOrFail($knowledge_register, parentId());
        $payload = $this->knowledgeRegisterService->printPayloadFromModel($record);

        return view('register-of-knowledge.print', array_merge($payload, [
            'knowledgeRegister' => $record,
        ]));
    }
}
