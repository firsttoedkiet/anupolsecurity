<?php

namespace App\Services;

use App\Models\AuditChecklistQuestion;
use App\Repositories\AuditChecklistQuestionRepository;
use App\Support\AuditChecklistUnitScopes;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuditChecklistQuestionService
{
    public function __construct(
        protected AuditChecklistQuestionRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): AuditChecklistQuestion
    {
        return $this->repository->create(array_merge(
            $this->validateAndSanitize($input),
            ['parent_id' => $parentId]
        ));
    }

    public function updateForParent(AuditChecklistQuestion $question, array $input): AuditChecklistQuestion
    {
        $this->repository->update($question, $this->validateAndSanitize($input));

        return $question->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndSanitize(array $input): array
    {
        $validator = Validator::make($input, [
            'unit_scope' => ['required', 'string', 'max:191'],
            'section_name' => ['required', 'string', 'max:500'],
            'question_code' => ['required', 'string', 'max:64'],
            'question_text' => ['required', 'string', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $v = $validator->validated();

        $unitScopeNormalized = AuditChecklistUnitScopes::normalize((string) $v['unit_scope']);
        if ($unitScopeNormalized === '') {
            throw ValidationException::withMessages([
                'unit_scope' => [__('audit checklist question_unit_scope nonempty')],
            ]);
        }

        return [
            'unit_scope' => $unitScopeNormalized,
            'section_name' => $this->sanitizeLine((string) $v['section_name']),
            'question_code' => $this->sanitizeLine((string) $v['question_code']),
            'question_text' => $this->sanitizeMultiline((string) $v['question_text']),
            'sort_order' => isset($v['sort_order']) ? (int) $v['sort_order'] : 0,
        ];
    }

    protected function sanitizeLine(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    protected function sanitizeMultiline(string $value): string
    {
        $stripped = strip_tags($value);

        return trim($stripped);
    }
}
