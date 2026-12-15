<?php

namespace App\Services;

use App\Models\EventParticipantList;
use App\Repositories\EventParticipantListRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EventParticipantListService
{
    public const MIN_PRINT_ROWS = 15;

    public const MAX_INPUT_ROWS = 120;

    public function __construct(
        protected EventParticipantListRepository $repository,
    ) {
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function participantsForCreateForm($oldRows): array
    {
        $default = array_fill(0, self::MIN_PRINT_ROWS, self::emptyParticipantRow());
        if (! is_array($oldRows) || count($oldRows) === 0) {
            return $default;
        }

        $rows = [];
        foreach (array_values($oldRows) as $r) {
            $rows[] = is_array($r)
                ? self::normalizeParticipantRowMerge($r)
                : self::emptyParticipantRow();
        }

        return $rows;
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function participantsForEditForm(?array $storedRows, $oldRows): array
    {
        if (is_array($oldRows) && count($oldRows) > 0) {
            return $this->participantsForCreateForm($oldRows);
        }

        if (! is_array($storedRows) || count($storedRows) === 0) {
            return array_fill(0, self::MIN_PRINT_ROWS, self::emptyParticipantRow());
        }

        $out = [];
        foreach (array_values($storedRows) as $r) {
            $out[] = is_array($r) ? self::normalizeParticipantRowMerge($r) : self::emptyParticipantRow();
        }
        while (count($out) < self::MIN_PRINT_ROWS) {
            $out[] = self::emptyParticipantRow();
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyParticipantRow(): array
    {
        return [
            'full_name' => '',
            'position' => '',
            'attendance_morning' => false,
            'attendance_afternoon' => false,
            'evaluation_result' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalizeParticipantRowMerge(array $row): array
    {
        return array_merge(self::emptyParticipantRow(), array_intersect_key($row, self::emptyParticipantRow()));
    }

    public function createForParent(int $parentId, array $input): EventParticipantList
    {
        $payload = $this->validateAndNormalizeForPersistence($input);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(EventParticipantList $model, array $input): EventParticipantList
    {
        $payload = $this->validateAndNormalizeForPersistence($input);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function printPayloadFromModel(EventParticipantList $model): array
    {
        $rows = [];
        foreach ($model->participants ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = self::normalizeParticipantRowMerge($row);
            if ($this->participantRowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }
        while (count($rows) < self::MIN_PRINT_ROWS) {
            $rows[] = self::emptyParticipantRow();
        }

        return [
            'course_name' => (string) ($model->course_name ?? ''),
            'event_date' => $model->event_date,
            'event_time' => (string) ($model->event_time ?? ''),
            'location' => (string) ($model->location ?? ''),
            'instructor_name' => (string) ($model->instructor_name ?? ''),
            'eval_method_exam' => (bool) $model->eval_method_exam,
            'eval_method_practical' => (bool) $model->eval_method_practical,
            'eval_method_activity' => (bool) $model->eval_method_activity,
            'eval_method_other_detail' => (string) ($model->eval_method_other_detail ?? ''),
            'participants' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function validateAndNormalizeForPersistence(array $input): array
    {
        $validator = Validator::make($input, [
            'course_name' => ['required', 'string', 'max:2000'],
            'event_date' => ['required', 'date'],
            'event_time' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:2000'],
            'instructor_name' => ['nullable', 'string', 'max:500'],
            'eval_method_exam' => ['nullable'],
            'eval_method_practical' => ['nullable'],
            'eval_method_activity' => ['nullable'],
            'eval_method_other_detail' => ['nullable', 'string', 'max:65000'],
            'participants' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'participants.*.full_name' => ['nullable', 'string', 'max:500'],
            'participants.*.position' => ['nullable', 'string', 'max:500'],
            'participants.*.attendance_morning' => ['nullable'],
            'participants.*.attendance_afternoon' => ['nullable'],
            'participants.*.evaluation_result' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        $participants = [];
        foreach ($validated['participants'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = [
                'full_name' => $this->sanitizeText($row['full_name'] ?? null, 500),
                'position' => $this->sanitizeText($row['position'] ?? null, 500),
                'attendance_morning' => $this->toBoolCheckbox($row['attendance_morning'] ?? null),
                'attendance_afternoon' => $this->toBoolCheckbox($row['attendance_afternoon'] ?? null),
                'evaluation_result' => $this->sanitizeText($row['evaluation_result'] ?? null, 2000),
            ];
            if ($this->participantRowHasAnyValue($normalized)) {
                $participants[] = $normalized;
            }
        }

        return [
            'course_name' => $this->sanitizeText((string) ($validated['course_name'] ?? ''), 2000),
            'event_date' => $validated['event_date'],
            'event_time' => $this->nullableSanitizedString($validated['event_time'] ?? null, 255),
            'location' => $this->nullableSanitizedString($validated['location'] ?? null, 2000),
            'instructor_name' => $this->nullableSanitizedString($validated['instructor_name'] ?? null, 500),
            'eval_method_exam' => $this->toBoolCheckbox($validated['eval_method_exam'] ?? false),
            'eval_method_practical' => $this->toBoolCheckbox($validated['eval_method_practical'] ?? false),
            'eval_method_activity' => $this->toBoolCheckbox($validated['eval_method_activity'] ?? false),
            'eval_method_other_detail' => $this->nullableSanitizedMultiline($validated['eval_method_other_detail'] ?? null),
            'participants' => $participants,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function participantRowHasAnyValue(array $row): bool
    {
        foreach ($row as $key => $v) {
            if ($key === 'attendance_morning' || $key === 'attendance_afternoon') {
                if ($v === true) {
                    return true;
                }

                continue;
            }
            if (is_string($v) && $v !== '') {
                return true;
            }
        }

        return false;
    }

    protected function toBoolCheckbox(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'on' || $value === 'yes';
    }

    protected function sanitizeText(?string $value, int $max): string
    {
        if ($value === null) {
            return '';
        }

        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }

    protected function nullableSanitizedString(?string $value, int $max): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $t = mb_substr(trim(strip_tags($value)), 0, $max);

        return $t === '' ? null : $t;
    }

    protected function nullableSanitizedMultiline(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $t = trim(strip_tags($value));
        $t = preg_replace("/\r\n|\r|\n/", "\n", $t) ?? '';
        $t = mb_substr($t, 0, 65000);

        return $t === '' ? null : $t;
    }
}
