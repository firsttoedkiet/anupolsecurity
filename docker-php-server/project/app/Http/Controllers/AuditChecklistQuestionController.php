<?php

namespace App\Http\Controllers;

use App\Models\AuditChecklistQuestion;
use App\Repositories\AuditChecklistQuestionRepository;
use App\Services\AuditChecklistQuestionService;
use App\Support\AuditChecklistUnitScopes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuditChecklistQuestionController extends Controller
{
    public function __construct(
        protected AuditChecklistQuestionService $auditChecklistQuestionService,
        protected AuditChecklistQuestionRepository $auditChecklistQuestionRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage audit checklist question')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $scopeNormalized = '';
        if (request()->filled('scope')) {
            $scopeNormalized = AuditChecklistUnitScopes::normalize(trim((string) request('scope')));
        }

        $appliedScopeFilter = $scopeNormalized !== '' ? $scopeNormalized : null;

        $items = $this->auditChecklistQuestionRepository->paginateForParent(parentId(), 30, $appliedScopeFilter);

        return view('audit-checklist-question.index', [
            'items' => $items,
            'scopeFilter' => $appliedScopeFilter,
            'scopeSuggestions' => $this->auditChecklistQuestionRepository->distinctUnitScopesForParent(parentId()),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create audit checklist question')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('audit-checklist-question.create', [
            'question' => new AuditChecklistQuestion([
                'sort_order' => 0,
                'unit_scope' => '',
            ]),
            'scopeSuggestions' => $this->auditChecklistQuestionRepository->distinctUnitScopesForParent(parentId()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create audit checklist question')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->auditChecklistQuestionService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('audit-checklist-question.index')->with('success', __('audit checklist question saved'));
    }

    public function edit(string $audit_checklist_question): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit audit checklist question')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $question = $this->auditChecklistQuestionRepository->findForParentOrFail(
            (int) decrypt($audit_checklist_question),
            parentId()
        );

        return view('audit-checklist-question.edit', [
            'question' => $question,
            'scopeSuggestions' => $this->auditChecklistQuestionRepository->distinctUnitScopesForParent(parentId()),
        ]);
    }

    public function update(Request $request, string $audit_checklist_question): RedirectResponse
    {
        if (! \Auth::user()->can('edit audit checklist question')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $question = $this->auditChecklistQuestionRepository->findForParentOrFail(
            (int) decrypt($audit_checklist_question),
            parentId()
        );

        try {
            $this->auditChecklistQuestionService->updateForParent($question, $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('audit-checklist-question.index')->with('success', __('audit checklist question updated'));
    }

    public function destroy(string $audit_checklist_question): RedirectResponse
    {
        if (! \Auth::user()->can('delete audit checklist question')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $question = $this->auditChecklistQuestionRepository->findForParentOrFail(
            (int) decrypt($audit_checklist_question),
            parentId()
        );

        $this->auditChecklistQuestionRepository->delete($question);

        return redirect()->route('audit-checklist-question.index')->with('success', __('audit checklist question deleted'));
    }
}
