<?php

namespace App\Services;

use App\Models\AuditChecklist;
use App\Models\AuditChecklistResponse;
use App\Repositories\AuditChecklistQuestionRepository;
use App\Repositories\AuditChecklistRepository;
use App\Support\AuditChecklistUnitScopes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuditChecklistService
{
    public function __construct(
        protected AuditChecklistRepository $checklistRepository,
        protected AuditChecklistQuestionRepository $questionRepository,
    ) {
    }

    public function createForParent(int $parentId, array $input): AuditChecklist
    {
        [$header, $results, $remarks, $questions] = $this->validateCreateInput($parentId, $input);

        return DB::transaction(function () use ($parentId, $header, $questions, $results, $remarks) {
            $checklist = $this->checklistRepository->create(array_merge($header, ['parent_id' => $parentId]));

            foreach ($questions as $q) {
                $qid = (string) $q->id;
                AuditChecklistResponse::query()->create([
                    'audit_checklist_id' => $checklist->id,
                    'audit_checklist_question_id' => $q->id,
                    'snapshot_section' => $q->section_name,
                    'snapshot_code' => $q->question_code,
                    'snapshot_text' => $q->question_text,
                    'snapshot_sort_order' => $q->sort_order,
                    'result' => $results[$qid] ?? null,
                    'remarks' => $remarks[$qid] ?? null,
                ]);
            }

            return $checklist->fresh(['responses']);
        });
    }

    public function updateChecklist(AuditChecklist $checklist, int $parentId, array $input): AuditChecklist
    {
        [$header, $results, $remarks] = $this->validateUpdateInput($checklist, $parentId, $input);

        return DB::transaction(function () use ($checklist, $header, $results, $remarks) {
            $this->checklistRepository->update($checklist, $header);

            foreach ($checklist->responses as $response) {
                $rid = (string) $response->id;
                $response->update([
                    'result' => $results[$rid] ?? null,
                    'remarks' => $remarks[$rid] ?? null,
                ]);
            }

            return $checklist->fresh(['responses']);
        });
    }

    /**
     * @return array{0: array<string,mixed>, 1: array<string,string|null>, 2: array<string,string|null>, 3:\Illuminate\Support\Collection<int,\App\Models\AuditChecklistQuestion>}
     */
    protected function validateCreateInput(int $parentId, array $input): array
    {
        $validator = Validator::make($input, [
            'question_unit_scope' => ['required', 'string', 'max:191'],
            'audited_unit' => ['required', 'string', 'max:500'],
            'audit_topics' => ['required', 'string', 'max:15000'],
            'page_no' => ['nullable', 'string', 'max:64'],
            'audit_date' => ['required', 'date'],
            'result' => ['nullable', 'array'],
            'result.*' => ['nullable', 'string', Rule::in(AuditChecklist::allowedResults())],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:15000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $v = $validator->validated();

        $unitScopeCode = AuditChecklistUnitScopes::normalize((string) $v['question_unit_scope']);
        if ($unitScopeCode === '') {
            throw ValidationException::withMessages([
                'question_unit_scope' => [__('audit checklist question_unit_scope nonempty')],
            ]);
        }

        $questions = $this->questionRepository->orderedForParentAndScope($parentId, $unitScopeCode);
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages([
                'question_unit_scope' => [__('audit checklist no questions for this scope')],
            ]);
        }

        $qids = $questions->pluck('id')->map(fn ($id) => (string) $id)->all();

        $header = [
            'question_unit_scope' => $unitScopeCode,
            'audited_unit' => $this->sanitizeLine((string) $v['audited_unit']),
            'audit_topics' => $this->sanitizeMultiline((string) $v['audit_topics']),
            'page_no' => isset($v['page_no']) ? $this->sanitizeLine((string) $v['page_no']) : null,
            'audit_date' => $v['audit_date'],
        ];
        if ($header['page_no'] === '') {
            $header['page_no'] = null;
        }

        $resultsRaw = $v['result'] ?? [];
        $remarksRaw = $v['remarks'] ?? [];
        $results = [];
        $remarks = [];

        foreach ($qids as $qid) {
            if (array_key_exists($qid, $resultsRaw)) {
                $r = $resultsRaw[$qid];
                $results[$qid] = $r !== null && $r !== '' ? (string) $r : null;
            }
            if (array_key_exists($qid, $remarksRaw)) {
                $remarks[$qid] = $this->nullableRemarks($remarksRaw[$qid] ?? null);
            }
        }

        return [$header, $results, $remarks, $questions];
    }

    /**
     * @return array{0: array<string,mixed>, 1: array<string,string|null>, 2: array<string,string|null>}
     */
    protected function validateUpdateInput(AuditChecklist $checklist, int $parentId, array $input): array
    {
        if ((int) $checklist->parent_id !== $parentId) {
            abort(404);
        }

        $checklist->load('responses');
        $rids = $checklist->responses->pluck('id')->map(fn ($id) => (string) $id)->all();

        $validator = Validator::make($input, [
            'audited_unit' => ['required', 'string', 'max:500'],
            'audit_topics' => ['required', 'string', 'max:15000'],
            'page_no' => ['nullable', 'string', 'max:64'],
            'audit_date' => ['required', 'date'],
            'result' => ['nullable', 'array'],
            'result.*' => ['nullable', 'string', Rule::in(AuditChecklist::allowedResults())],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:15000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $v = $validator->validated();
        $header = [
            'audited_unit' => $this->sanitizeLine((string) $v['audited_unit']),
            'audit_topics' => $this->sanitizeMultiline((string) $v['audit_topics']),
            'page_no' => isset($v['page_no']) ? $this->sanitizeLine((string) $v['page_no']) : null,
            'audit_date' => $v['audit_date'],
        ];
        if ($header['page_no'] === '') {
            $header['page_no'] = null;
        }

        $resultsRaw = $v['result'] ?? [];
        $remarksRaw = $v['remarks'] ?? [];
        $results = [];
        $remarks = [];

        foreach ($rids as $rid) {
            if (array_key_exists($rid, $resultsRaw)) {
                $r = $resultsRaw[$rid];
                $results[$rid] = $r !== null && $r !== '' ? (string) $r : null;
            } else {
                $results[$rid] = null;
            }
            if (array_key_exists($rid, $remarksRaw)) {
                $remarks[$rid] = $this->nullableRemarks($remarksRaw[$rid] ?? null);
            } else {
                $remarks[$rid] = null;
            }
        }

        return [$header, $results, $remarks];
    }

    protected function nullableRemarks(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return trim(strip_tags($value));
    }

    protected function sanitizeLine(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    protected function sanitizeMultiline(string $value): string
    {
        return trim(strip_tags($value));
    }
}
