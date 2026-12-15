<?php

namespace App\Services;

use App\Models\AssetIncidentReport;
use App\Models\User;
use App\Repositories\AssetIncidentReportRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssetIncidentReportService
{
    public function __construct(
        protected AssetIncidentReportRepository $repository,
        protected AssetIncidentReportSignatureService $signatureService,
    ) {
    }

    public function createReport(int $parentId, array $input, Request $request): AssetIncidentReport
    {
        $data = $this->validateAndMap($input);

        $report = $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
            'reporter_signature_path' => null,
        ]));

        $path = $this->signatureService->syncReporterSignature($request, $report->id, null);
        $this->repository->update($report, ['reporter_signature_path' => $path]);

        return $report->fresh();
    }

    public function updateReport(AssetIncidentReport $report, array $input, Request $request): AssetIncidentReport
    {
        $data = $this->validateAndMap($input);

        $oldPath = $report->reporter_signature_path;
        $path = $this->signatureService->syncReporterSignature($request, $report->id, $oldPath);

        $this->repository->update($report, array_merge($data, [
            'reporter_signature_path' => $path,
        ]));

        return $report->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndMap(array $input): array
    {
        $parentId = (int) parentId();

        $validator = Validator::make($input, [
            'report_date' => 'required|date',
            'client_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($parentId) {
                    $query->where('parent_id', $parentId)->where('type', 'client');
                }),
            ],
            'incident_date' => 'nullable|date',
            'incident_time' => 'nullable|string|max:32',
            'notification_received_date' => 'nullable|date',
            'notification_received_time' => 'nullable|string|max:32',
            'lost_items_count' => 'nullable|integer|min:0|max:999999',
            'assets_description' => 'nullable|string|max:10000',
            'total_amount' => 'nullable|numeric|min:0',
            'victim_name' => 'nullable|string|max:255',
            'victim_phone' => 'nullable|string|max:64',
            'case_officer_name' => 'nullable|string|max:255',
            'case_officer_phone' => 'nullable|string|max:64',
            'preliminary_summary' => 'nullable|string|max:10000',
            'reporter_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($parentId) {
                    $query->where('parent_id', $parentId)
                        ->where(function ($q) {
                            $q->where('type', 'security guard')
                                ->orWhereNotIn('type', ['client', 'security guard']);
                        });
                }),
            ],
            'evidence_other_detail' => 'nullable|string|max:2000',
            'related_persons' => 'nullable|array|max:3',
            'related_persons.*.name' => 'nullable|string|max:255',
            'related_persons.*.phone' => 'nullable|string|max:64',
            'related_persons.*.involvement' => 'nullable|string|max:255',
        ]);

        $validator->after(function ($v) use ($input): void {
            if (!empty($input['evidence_other']) && (!isset($input['evidence_other_detail']) || trim((string) $input['evidence_other_detail']) === '')) {
                $v->errors()->add('evidence_other_detail', __('กรุณาระบุรายละเอียดเมื่อเลือกอื่นๆ'));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $clean = $validator->validated();

        $clientUser = User::query()
            ->where('id', (int) $clean['client_id'])
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->firstOrFail();

        $relatedSource = $clean['related_persons'] ?? ($input['related_persons'] ?? []);

        $related = [];
        foreach ((is_array($relatedSource) ? $relatedSource : []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $related[] = [
                'name' => isset($row['name']) ? $this->sanitizeLine($row['name']) : null,
                'phone' => isset($row['phone']) ? $this->sanitizeLine($row['phone']) : null,
                'involvement' => isset($row['involvement']) ? $this->sanitizeLine($row['involvement']) : null,
            ];
        }
        while (count($related) < 3) {
            $related[] = ['name' => null, 'phone' => null, 'involvement' => null];
        }
        $related = array_slice($related, 0, 3);

        return [
            'report_date' => $clean['report_date'],
            'client_id' => (int) $clientUser->id,
            'incident_location' => trim(strip_tags((string) $clientUser->name)),
            'incident_date' => $clean['incident_date'] ?? null,
            'incident_time' => $this->nullableString($clean['incident_time'] ?? null),
            'notification_received_date' => $clean['notification_received_date'] ?? null,
            'notification_received_time' => $this->nullableString($clean['notification_received_time'] ?? null),
            'lost_items_count' => isset($clean['lost_items_count']) ? (int) $clean['lost_items_count'] : null,
            'assets_description' => $this->nullableString($clean['assets_description'] ?? null),
            ...$this->mapTotalAmountAndThaiWords($clean),
            'victim_name' => $this->nullableString($clean['victim_name'] ?? null),
            'victim_phone' => $this->nullableString($clean['victim_phone'] ?? null),
            'case_officer_name' => $this->nullableString($clean['case_officer_name'] ?? null),
            'case_officer_phone' => $this->nullableString($clean['case_officer_phone'] ?? null),
            'related_persons' => $related,
            'evidence_daily_report' => !empty($input['evidence_daily_report']),
            'evidence_special_report' => !empty($input['evidence_special_report']),
            'evidence_patrol_report' => !empty($input['evidence_patrol_report']),
            'evidence_entry_exit_log' => !empty($input['evidence_entry_exit_log']),
            'evidence_incident_map' => !empty($input['evidence_incident_map']),
            'evidence_photos' => !empty($input['evidence_photos']),
            'evidence_cctv' => !empty($input['evidence_cctv']),
            'evidence_other' => !empty($input['evidence_other']),
            'evidence_other_detail' => $this->nullableString($clean['evidence_other_detail'] ?? null),
            'preliminary_summary' => $this->nullableString($clean['preliminary_summary'] ?? null),
            ...$this->mapReporterFields($clean, $parentId),
        ];
    }

    /**
     * @param  array<string, mixed>  $clean
     * @return array{reporter_user_id: int|null, reporter_display_name: string|null}
     */
    protected function mapReporterFields(array $clean, int $parentId): array
    {
        if (!isset($clean['reporter_user_id']) || $clean['reporter_user_id'] === null || $clean['reporter_user_id'] === '') {
            return [
                'reporter_user_id' => null,
                'reporter_display_name' => null,
            ];
        }

        $user = User::query()
            ->where('id', (int) $clean['reporter_user_id'])
            ->where('parent_id', $parentId)
            ->where(function ($q) {
                $q->where('type', 'security guard')
                    ->orWhereNotIn('type', ['client', 'security guard']);
            })
            ->firstOrFail();

        return [
            'reporter_user_id' => (int) $user->id,
            'reporter_display_name' => trim(strip_tags((string) $user->name)),
        ];
    }

    private function sanitizeLine(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $t = trim(strip_tags($value));

        return $t === '' ? null : $t;
    }

    private function nullableString(?string $value): ?string
    {
        return $this->sanitizeLine($value);
    }

    /**
     * @param  array<string, mixed>  $clean
     * @return array{total_amount: float|null, total_amount_thai_words: string|null}
     */
    protected function mapTotalAmountAndThaiWords(array $clean): array
    {
        if (!array_key_exists('total_amount', $clean) || $clean['total_amount'] === null || $clean['total_amount'] === '') {
            return [
                'total_amount' => null,
                'total_amount_thai_words' => null,
            ];
        }

        $amount = (float) $clean['total_amount'];

        return [
            'total_amount' => $amount,
            'total_amount_thai_words' => bahtText($amount, true),
        ];
    }

    public function deleteReportFiles(AssetIncidentReport $report): void
    {
        $this->signatureService->deleteStoredFileIfExists($report->reporter_signature_path);
    }

    /**
     * รายการลูกค้า (หน่วยงาน) สำหรับเลือกสถานที่เกิดเหตุ — เช่นเดียวกับ GuardInspectionReportService
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function getClientOptionsForParent(int $parentId)
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    /**
     * รายการผู้ใช้งานและรปภ. สำหรับเลือกผู้บันทึกรายงาน — สอดคล้อง GuardInspectionReportService::getOperationsOfficerOptionsForParent
     *
     * @return array{reporterStaff: \Illuminate\Database\Eloquent\Collection, reporterGuards: \Illuminate\Database\Eloquent\Collection}
     */
    public function getReporterOptionsForParent(int $parentId): array
    {
        $reporterStaff = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['client', 'security guard'])
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $reporterGuards = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'security guard')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return [
            'reporterStaff' => $reporterStaff,
            'reporterGuards' => $reporterGuards,
        ];
    }
}
