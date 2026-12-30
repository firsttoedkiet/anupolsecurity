<?php

namespace App\Services;

use App\Models\ResignationForm;
use App\Models\User;
use App\Repositories\ResignationFormRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

class ResignationFormService
{
    public function __construct(
        protected ResignationFormRepository $repository
    ) {
    }

    public function findForParent(int $id, int $parentId): ?ResignationForm
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @return LengthAwarePaginator<int, ResignationForm>
     */
    public function paginateForIndex(int $parentId): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId);
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    public function buildExportRows(int $parentId): array
    {
        return $this->repository->getAllForParent($parentId)->map(function (ResignationForm $form) {
            $mdLabel = '';
            if ($form->md_approval_status) {
                $mdLabel = ResignationForm::$mdApprovalStatuses[$form->md_approval_status] ?? (string) $form->md_approval_status;
            }

            return [
                $form->form_no,
                $form->titlePrefixThai(),
                $form->full_name,
                $form->employee_code ?: '-',
                $form->position ?: '-',
                $form->department ?: '-',
                $form->phone ?: '-',
                btDate($form->form_date, 'd/m/Y') ?? '-',
                btDate($form->resign_effective_date, 'd/m/Y') ?? '-',
                $form->resignation_reason ?: '-',
                $mdLabel !== '' ? $mdLabel : '-',
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStore(array $data, int $parentId): ValidatorInstance
    {
        return Validator::make($data, $this->rules($parentId));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdate(array $data, int $parentId): ValidatorInstance
    {
        return Validator::make($data, $this->rules($parentId));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateWageSlipUpdate(array $data): ValidatorInstance
    {
        return Validator::make($data, $this->wageSlipRules());
    }

    /**
     * @return array<string, mixed>
     */
    public function mobileSubmitValidationRules(): array
    {
        return [
            'title_prefix' => 'required|in:'.ResignationForm::PREFIX_MR.','.ResignationForm::PREFIX_MRS.','.ResignationForm::PREFIX_MISS,
            'full_name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:100',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'form_date' => 'required|date',
            'resign_effective_date' => 'required|date',
            'resignation_reason' => 'nullable|string|max:5000',
            'signature_applicant' => 'required|string|max:750000',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function createFromMobile(array $validated, User $user): ResignationForm
    {
        $parentId = (int) $user->parent_id;
        $validated['employee_user_id'] = $user->id;

        return $this->create($validated, $parentId, $user->id);
    }

    public function syncApplicantSignatureFromMobile(ResignationForm $form, Request $request): void
    {
        $sigRequest = Request::create('/', 'POST', [
            'signature_applicant' => $request->input('signature_applicant'),
        ]);
        app(ResignationFormSignatureImageService::class)->syncInlineSignatures($form, $sigRequest);
    }

    /**
     * @return LengthAwarePaginator<int, ResignationForm>
     */
    public function paginateForMobileEmployee(int $parentId, int $employeeUserId, int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        return $this->repository->paginateForEmployee($parentId, $employeeUserId, $perPage, $search);
    }

    /**
     * @return array<string, mixed>
     */
    public function wageSlipRules(): array
    {
        return [
            'final_wage_appointment_date' => 'nullable|date',
            'final_wage_appointment_time' => 'nullable|string|max:50',
            'wage_slip_compliance' => ['nullable', 'in:'.ResignationForm::WAGE_SLIP_COMPLIANT.','.ResignationForm::WAGE_SLIP_VIOLATION],
            'appointment_officer_name' => 'nullable|string|max:255',
            'wage_slip_finance_inquiry_phone' => 'nullable|string|max:100',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(int $parentId): array
    {
        return [
            'employee_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('parent_id', $parentId),
            ],
            'title_prefix' => 'required|in:mr,mrs,miss',
            'full_name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:100',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100',
            'form_date' => 'required|date',
            'resign_effective_date' => 'required|date',
            'resignation_reason' => 'nullable|string|max:5000',
            'operations_staff_signed_date' => 'nullable|date',
            'operations_manager_signed_date' => 'nullable|date',
            'hr_work_start_date' => 'nullable|date',
            'hr_tenure_years' => 'nullable|integer|min:0|max:200',
            'hr_tenure_months' => 'nullable|integer|min:0|max:11',
            'hr_tenure_days' => 'nullable|integer|min:0|max:31',
            'hr_resignation_reason_note' => 'nullable|string|max:2000',
            'hr_signed_date' => 'nullable|date',
            'finance_advance_amount' => 'nullable|numeric|min:0',
            'finance_uniform_cost' => 'nullable|numeric|min:0',
            'finance_violation_deduction' => 'nullable|string|max:255',
            'finance_other_note' => 'nullable|string|max:255',
            'finance_signed_date' => 'nullable|date',
            'md_approval_status' => 'nullable|in:approved,disapproved',
            'md_signed_date' => 'nullable|date',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $parentId, int $userId): ResignationForm
    {
        $validated = $this->sanitize($validated);
        $validated = $this->normalizeOptionalFields($validated);

        $form = new ResignationForm();
        $form->fill($validated);
        $form->form_no = ResignationForm::generateFormNo($parentId);
        $form->parent_id = $parentId;
        $form->created_by = $userId;

        $form->save();
        $this->flagUniformBalance($form);

        return $form->fresh(['employee']);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateWageSlip(ResignationForm $form, array $validated): ResignationForm
    {
        $validated = $this->sanitize($validated);
        $validated = $this->normalizeOptionalFields($validated);
        $form->fill($validated);
        $form->save();

        return $form->fresh(['employee']);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(ResignationForm $form, array $validated): ResignationForm
    {
        $validated = $this->sanitize($validated);
        $validated = $this->normalizeOptionalFields($validated);
        $form->fill($validated);
        // แจ้งซ้ำเฉพาะเมื่อเปลี่ยนพนักงานหรือผลอนุมัติ ไม่แจ้งทุกครั้งที่กดบันทึก
        $shouldFlag = $form->isDirty(['employee_user_id', 'md_approval_status']);
        $form->save();
        if ($shouldFlag) {
            $this->flagUniformBalance($form);
        }

        return $form->fresh(['employee']);
    }

    /** Feedback #27: แจ้ง HR และการเงินเมื่อผู้ลาออกมียอดค่าเบิกอุปกรณ์ค้าง ไม่มีการรวบหักงวดสุดท้าย */
    private function flagUniformBalance(ResignationForm $form): void
    {
        if ($form->employee_user_id && $form->md_approval_status !== ResignationForm::MD_DISAPPROVED) {
            app(StockRequisitionE2eService::class)
                ->flagOutstandingBalanceOnResignation((int) $form->employee_user_id, (int) $form->parent_id);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitize(array $data): array
    {
        foreach ([
            'full_name', 'employee_code', 'position', 'department', 'phone', 'resignation_reason',
            'hr_resignation_reason_note', 'finance_violation_deduction', 'finance_other_note',
            'final_wage_appointment_time', 'appointment_officer_name', 'wage_slip_finance_inquiry_phone',
        ] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = strip_tags(trim($data[$key]));
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeOptionalFields(array $data): array
    {
        if (array_key_exists('md_approval_status', $data) && $data['md_approval_status'] === '') {
            $data['md_approval_status'] = null;
        }
        if (array_key_exists('wage_slip_compliance', $data) && $data['wage_slip_compliance'] === '') {
            $data['wage_slip_compliance'] = null;
        }
        if (array_key_exists('final_wage_appointment_date', $data) && $data['final_wage_appointment_date'] === '') {
            $data['final_wage_appointment_date'] = null;
        }
        if (array_key_exists('wage_slip_finance_inquiry_phone', $data) && $data['wage_slip_finance_inquiry_phone'] === '') {
            $data['wage_slip_finance_inquiry_phone'] = null;
        }
        foreach (['hr_tenure_years', 'hr_tenure_months', 'hr_tenure_days'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }
        foreach ([
            'finance_advance_amount', 'finance_uniform_cost',
        ] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }
}
