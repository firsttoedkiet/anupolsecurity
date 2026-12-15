<?php

namespace App\Services;

use App\Models\FeedbackRecord;
use App\Repositories\FeedbackRecordRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FeedbackRecordService
{
    public function __construct(
        protected FeedbackRecordRepository $repository,
    ) {}

    public function createForParent(int $parentId, Request $request): FeedbackRecord
    {
        [$payload, $measureRows] = $this->validateAndNormalize($request);

        return DB::transaction(function () use ($parentId, $payload, $measureRows): FeedbackRecord {
            $record = $this->repository->create(array_merge($payload, [
                'parent_id' => $parentId,
            ]));
            $this->repository->replaceMeasures($record, $measureRows);

            return $record->load('measures');
        });
    }

    public function updateForParent(FeedbackRecord $model, Request $request): FeedbackRecord
    {
        [$payload, $measureRows] = $this->validateAndNormalize($request);

        return DB::transaction(function () use ($model, $payload, $measureRows): FeedbackRecord {
            $this->repository->update($model, $payload);
            $this->repository->replaceMeasures($model->fresh(), $measureRows);

            return $model->fresh()->load('measures');
        });
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    protected function validateAndNormalize(Request $request): array
    {
        foreach ([
            'received_date',
            'received_time',
            'followup_pending_date',
            'follower_date',
            'approver_date',
        ] as $dk) {
            if ($request->input($dk) === '') {
                $request->merge([$dk => null]);
            }
        }

        if (is_array($request->input('measures'))) {
            foreach ($request->input('measures', []) as $k => $_) {
                if ($request->input('measures.' . $k . '.completion_date') === '') {
                    $request->merge(['measures.' . $k . '.completion_date' => null]);
                }
            }
        }

        $rules = [
            'received_date' => ['nullable', 'date'],
            'received_time' => ['nullable', 'string', 'max:32'],
            'reporter_name' => ['nullable', 'string', 'max:255'],
            'intake_receiver_name' => ['nullable', 'string', 'max:255'],
            'detail_text' => ['required', 'string', 'max:20000'],
            'consideration_suggestion' => ['sometimes', 'boolean'],
            'consideration_complaint' => ['sometimes', 'boolean'],
            'reference_car_no' => ['nullable', 'string', 'max:128'],
            'reviewer_name' => ['nullable', 'string', 'max:255'],
            'followup_effective' => ['sometimes', 'boolean'],
            'followup_pending' => ['sometimes', 'boolean'],
            'followup_pending_date' => ['nullable', 'date'],
            'implementation_evidence' => ['nullable', 'string', 'max:20000'],
            'follower_name' => ['nullable', 'string', 'max:255'],
            'follower_date' => ['nullable', 'date'],
            'approver_name' => ['nullable', 'string', 'max:255'],
            'approver_date' => ['nullable', 'date'],
            'measures' => ['nullable', 'array', 'max:40'],
            'measures.*.measure_description' => ['nullable', 'string', 'max:5000'],
            'measures.*.responsible_person' => ['nullable', 'string', 'max:255'],
            'measures.*.completion_date' => ['nullable', 'date'],
            'measures.*.remarks' => ['nullable', 'string', 'max:2000'],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $measureRows = $this->normalizeMeasureRows($request->input('measures', []));

        return [
            [
                'received_date' => $v['received_date'] ?? null,
                'received_time' => $this->nullableSanitized($v['received_time'] ?? null, 32),
                'reporter_name' => $this->nullableSanitized($v['reporter_name'] ?? null, 255),
                'intake_receiver_name' => $this->nullableSanitized($v['intake_receiver_name'] ?? null, 255),
                'detail_text' => $this->nullableSanitized($v['detail_text'], 20000) ?? '',
                'consideration_suggestion' => $request->boolean('consideration_suggestion'),
                'consideration_complaint' => $request->boolean('consideration_complaint'),
                'reference_car_no' => $this->nullableSanitized($v['reference_car_no'] ?? null, 128),
                'reviewer_name' => $this->nullableSanitized($v['reviewer_name'] ?? null, 255),
                'followup_effective' => $request->boolean('followup_effective'),
                'followup_pending' => $request->boolean('followup_pending'),
                'followup_pending_date' => $v['followup_pending_date'] ?? null,
                'implementation_evidence' => $this->nullableSanitized($v['implementation_evidence'] ?? null, 20000),
                'follower_name' => $this->nullableSanitized($v['follower_name'] ?? null, 255),
                'follower_date' => $v['follower_date'] ?? null,
                'approver_name' => $this->nullableSanitized($v['approver_name'] ?? null, 255),
                'approver_date' => $v['approver_date'] ?? null,
            ],
            $measureRows,
        ];
    }

    /**
     * @param  mixed  $raw
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeMeasureRows(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $desc = $this->nullableSanitized($row['measure_description'] ?? null, 5000);
            $person = $this->nullableSanitized($row['responsible_person'] ?? null, 255);
            $cd = isset($row['completion_date']) && $row['completion_date'] !== '' ? $row['completion_date'] : null;
            $rm = $this->nullableSanitized($row['remarks'] ?? null, 2000);

            if ($desc === null && $person === null && $cd === null && $rm === null) {
                continue;
            }

            $out[] = [
                'measure_description' => $desc,
                'responsible_person' => $person,
                'completion_date' => $cd,
                'remarks' => $rm,
            ];
        }

        return $out;
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = trim(strip_tags((string) ($value ?? '')));

        return $t === '' ? null : mb_substr($t, 0, $max);
    }
}
