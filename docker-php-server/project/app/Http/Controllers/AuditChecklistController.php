<?php

namespace App\Http\Controllers;

use App\Models\AuditChecklist;
use App\Models\AuditChecklistQuestion;
use App\Repositories\AuditChecklistQuestionRepository;
use App\Repositories\AuditChecklistRepository;
use App\Services\AuditChecklistService;
use App\Support\AuditChecklistUnitScopes;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuditChecklistController extends Controller
{
    public function __construct(
        protected AuditChecklistService $auditChecklistService,
        protected AuditChecklistRepository $auditChecklistRepository,
        protected AuditChecklistQuestionRepository $auditChecklistQuestionRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->auditChecklistRepository->paginateForParent(parentId());
        $questionCount = AuditChecklistQuestion::query()->where('parent_id', parentId())->count();

        return view('audit-checklist.index', [
            'records' => $records,
            'questionCount' => $questionCount,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $scopeDraft = trim((string) old(
            'question_unit_scope',
            request('question_unit_scope', ''),
        ));
        $scopeNorm = AuditChecklistUnitScopes::normalize($scopeDraft);

        $questions = $scopeNorm !== ''
            ? $this->auditChecklistQuestionRepository->orderedForParentAndScope(parentId(), $scopeNorm)
            : new EloquentCollection();

        return view('audit-checklist.create', [
            'checklist' => new AuditChecklist(['question_unit_scope' => $scopeNorm]),
            'questions' => $questions,
            'scopeDraft' => $scopeDraft,
            'scopeSuggestions' => $this->auditChecklistQuestionRepository->distinctUnitScopesForParent(parentId()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->auditChecklistService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('audit-checklist.show', encrypt($record->id))
            ->with('success', __('audit checklist saved'));
    }

    public function show(string $audit_checklist): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $checklist = $this->auditChecklistRepository->findForParentWithResponsesOrFail(
            (int) decrypt($audit_checklist),
            parentId()
        );

        return view('audit-checklist.show', ['checklist' => $checklist]);
    }

    public function edit(string $audit_checklist): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $checklist = $this->auditChecklistRepository->findForParentWithResponsesOrFail(
            (int) decrypt($audit_checklist),
            parentId()
        );

        return view('audit-checklist.edit', ['checklist' => $checklist]);
    }

    public function update(Request $request, string $audit_checklist): RedirectResponse
    {
        if (! \Auth::user()->can('edit audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $checklist = $this->auditChecklistRepository->findForParentWithResponsesOrFail(
            (int) decrypt($audit_checklist),
            parentId()
        );

        try {
            $this->auditChecklistService->updateChecklist($checklist, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('audit-checklist.show', encrypt($checklist->id))
            ->with('success', __('audit checklist updated'));
    }

    public function destroy(string $audit_checklist): RedirectResponse
    {
        if (! \Auth::user()->can('delete audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $checklist = $this->auditChecklistRepository->findForParentOrFail(
            (int) decrypt($audit_checklist),
            parentId()
        );

        $this->auditChecklistRepository->delete($checklist);

        return redirect()->route('audit-checklist.index')->with('success', __('audit checklist deleted'));
    }

    public function print(string $audit_checklist): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage audit checklist')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $checklist = $this->auditChecklistRepository->findForParentWithResponsesOrFail(
            (int) decrypt($audit_checklist),
            parentId()
        );

        return view('audit-checklist.print', ['checklist' => $checklist]);
    }
}
