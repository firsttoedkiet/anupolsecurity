<?php

namespace App\Services;

use App\Models\CustomerSatisfactionForm;
use App\Repositories\CustomerSatisfactionFormRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CustomerSatisfactionFormService
{
    public function __construct(
        protected CustomerSatisfactionFormRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): CustomerSatisfactionForm
    {
        $payload = $this->validateAndNormalize($input);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(CustomerSatisfactionForm $model, array $input): CustomerSatisfactionForm
    {
        $payload = $this->validateAndNormalize($input);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @param  array<int, mixed>|null  $storedItems
     * @param  mixed  $oldItems
     * @return list<array{score: int|string|null, remarks: string}>
     */
    public function itemsForForm(?array $storedItems, $oldItems): array
    {
        if (is_array($oldItems) && count($oldItems) > 0) {
            return $this->normalizeItemsInput($oldItems);
        }
        if (is_array($storedItems) && count($storedItems) > 0) {
            return $this->normalizeItemsInput($storedItems);
        }

        return $this->emptyItems();
    }

    /**
     * @return list<array{score: int|string|null, remarks: string}>
     */
    public static function emptyItems(): array
    {
        $out = [];
        for ($i = 0; $i < CustomerSatisfactionForm::CRITERIA_COUNT; $i++) {
            $out[] = ['score' => null, 'remarks' => ''];
        }

        return $out;
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @return list<array{score: int|string|null, remarks: string}>
     */
    public function normalizeItemsInput(array $items): array
    {
        $out = self::emptyItems();
        foreach (array_values($items) as $idx => $row) {
            if ($idx >= CustomerSatisfactionForm::CRITERIA_COUNT) {
                break;
            }
            if (! is_array($row)) {
                continue;
            }
            $sc = $row['score'] ?? null;
            if ($sc === '' || $sc === null) {
                $out[$idx]['score'] = null;
            } elseif (is_numeric($sc)) {
                $out[$idx]['score'] = (int) $sc;
            } else {
                $out[$idx]['score'] = null;
            }
            $out[$idx]['remarks'] = is_string($row['remarks'] ?? null) ? $row['remarks'] : '';
        }

        return $out;
    }

    public static function totalFromItems(array $items): int
    {
        $sum = 0;
        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $s = $row['score'] ?? null;
            if (is_int($s) && $s >= 1 && $s <= 4) {
                $sum += $s;
            }
        }

        return $sum;
    }

    public static function rateFromTotal(int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($total / CustomerSatisfactionForm::MAX_TOTAL_SCORE) * 100, 2);
    }

    public static function gradeFromRate(float $rate): string
    {
        if ($rate >= 80.0) {
            return 'A';
        }
        if ($rate >= 70.0) {
            return 'B';
        }
        if ($rate >= 60.0) {
            return 'C';
        }
        if ($rate >= 50.0) {
            return 'D';
        }

        return 'E';
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(array $input): array
    {
        $rules = array_merge([
            'customer_name' => ['nullable', 'string', 'max:255'],
            'assessment_date' => ['nullable', 'date'],
            'suggestions' => ['nullable', 'string', 'max:5000'],
            'improvement_details' => ['nullable', 'string', 'max:5000'],
            'customer_signature_name' => ['nullable', 'string', 'max:255'],
            'staff_signature_name' => ['nullable', 'string', 'max:255'],
        ], CustomerSatisfactionFormSignatureImageService::requestValidationRules());
        for ($i = 0; $i < CustomerSatisfactionForm::CRITERIA_COUNT; $i++) {
            $rules["items.{$i}.score"] = ['required', 'integer', 'min:1', 'max:4'];
            $rules["items.{$i}.remarks"] = ['nullable', 'string', 'max:1000'];
        }

        $validator = Validator::make($input, $rules);
        $validator->after(function ($v) use ($input): void {
            $raw = $input['items'] ?? [];
            for ($i = 0; $i < CustomerSatisfactionForm::CRITERIA_COUNT; $i++) {
                $row = is_array($raw[$i] ?? null) ? $raw[$i] : [];
                $score = isset($row['score']) && $row['score'] !== '' && $row['score'] !== null ? (int) $row['score'] : null;
                $remarks = is_string($row['remarks'] ?? null) ? trim($row['remarks']) : '';
                if ($score === 1 && $remarks === '') {
                    $v->errors()->add("items.{$i}.remarks", __('csf_remark_required_when_improve'));
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();
        $items = $this->normalizeItemsInput($v['items'] ?? []);

        foreach ($items as $idx => $row) {
            $items[$idx]['remarks'] = $this->sanitizeText($row['remarks'] ?? '', 1000);
        }

        $total = self::totalFromItems($items);
        $rate = self::rateFromTotal($total);
        $grade = self::gradeFromRate($rate);

        return [
            'customer_name' => $this->nullableSanitized($v['customer_name'] ?? null, 255),
            'assessment_date' => $v['assessment_date'] ?? null,
            'items' => $items,
            'total_score' => $total,
            'satisfaction_rate' => $rate,
            'grade' => $grade,
            'suggestions' => $this->nullableSanitized($v['suggestions'] ?? null, 5000),
            'improvement_details' => $this->nullableSanitized($v['improvement_details'] ?? null, 5000),
            'customer_signature_name' => $this->nullableSanitized($v['customer_signature_name'] ?? null, 255),
            'staff_signature_name' => $this->nullableSanitized($v['staff_signature_name'] ?? null, 255),
        ];
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = $this->sanitizeText((string) ($value ?? ''), $max);

        return $t === '' ? null : $t;
    }

    protected function sanitizeText(string $value, int $max): string
    {
        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }
}
