<?php

namespace App\Services;

use App\Models\PersonnelVerification;
use App\Repositories\PersonnelVerificationRepository;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class PersonnelVerificationService
{
    public function __construct(
        protected PersonnelVerificationRepository $repository,
    ) {}

    public function createForParent(int $parentId, Request $request): PersonnelVerification
    {
        $payload = $this->validateAndNormalize($request);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(PersonnelVerification $model, Request $request): PersonnelVerification
    {
        $payload = $this->validateAndNormalize($request);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(Request $request): array
    {
        if ($request->input('age') === '') {
            $request->merge(['age' => null]);
        }

        $baseRules = [
            'request_date' => ['required', 'date'],
            'full_name' => ['required', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'regex:/^\d{13}$/'],
            'date_of_birth' => ['required', 'date'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'current_address' => ['nullable', 'string', 'max:5000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'purpose_objective' => ['required', 'string', 'max:5000'],
            'requesting_agency' => ['required', 'string', 'max:500'],
            'criminal_record_status' => ['required', 'in:none,has'],
            'printed_name' => ['required', 'string', 'max:255'],
        ];

        $rules = array_merge($baseRules, PersonnelVerificationSignatureImageService::requestValidationRules());
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $dob = Carbon::parse((string) $v['date_of_birth'])->startOfDay();
        if (array_key_exists('age', $v) && $v['age'] !== null) {
            $age = (int) $v['age'];
        } else {
            $age = max(0, $dob->diffInYears(Carbon::now()->startOfDay()));
        }

        return [
            'request_date' => $v['request_date'],
            'full_name' => $this->nullableSanitized($v['full_name'], 255),
            'national_id' => $v['national_id'],
            'date_of_birth' => $v['date_of_birth'],
            'age' => min(150, max(0, $age)),
            'father_name' => $this->nullableSanitized($v['father_name'] ?? null, 255),
            'mother_name' => $this->nullableSanitized($v['mother_name'] ?? null, 255),
            'current_address' => $this->nullableSanitized($v['current_address'] ?? null, 5000),
            'email' => isset($v['email']) ? mb_strtolower(trim((string) $v['email'])) ?: null : null,
            'phone' => $this->nullableSanitized($v['phone'] ?? null, 64),
            'purpose_objective' => $this->nullableSanitized($v['purpose_objective'], 5000),
            'requesting_agency' => $this->nullableSanitized($v['requesting_agency'], 500),
            'criminal_record_status' => $v['criminal_record_status'],
            'printed_name' => $this->nullableSanitized($v['printed_name'], 255),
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
