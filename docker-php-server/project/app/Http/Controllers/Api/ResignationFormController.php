<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ResignationForm;
use App\Services\LeaveApplicantService;
use App\Services\ResignationFormEmployeeLookupService;
use App\Services\ResignationFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ResignationFormController extends Controller
{
    public function __construct(
        protected ResignationFormService $resignationFormService,
        protected ResignationFormEmployeeLookupService $employeeLookupService,
        protected LeaveApplicantService $leaveApplicantService
    ) {}

    /**
     * ดึงข้อมูลสำหรับ pre-fill ฟอร์มใบลาออก (รปภ. เท่านั้น)
     */
    public function myDetails(Request $request)
    {
        $user = $request->user();
        if (! $this->isEligibleMobileApplicant($user)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $parentId = (int) $user->parent_id;
        $data = $this->employeeLookupService->detailsForUser($user->id, $parentId);
        if ($data === null) {
            return response()->json(['success' => false, 'message' => __('ไม่พบข้อมูล')], 404);
        }

        $data['title_prefix_options'] = ResignationForm::$titlePrefixes;

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * ส่งใบลาออกจากแอปมือถือ (รปภ.)
     */
    public function submit(Request $request)
    {
        $user = $request->user();
        if (! $this->isEligibleMobileApplicant($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.',
            ], 403);
        }

        $validator = \Validator::make(
            $request->all(),
            $this->resignationFormService->mobileSubmitValidationRules()
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $form = $this->resignationFormService->createFromMobile($validator->validated(), $user);
        $this->resignationFormService->syncApplicantSignatureFromMobile($form, $request);
        $form->refresh();

        return response()->json([
            'success' => true,
            'message' => __('บันทึกใบลาออกเรียบร้อย'),
            'data' => $this->formatMobileResponse($form),
        ]);
    }

    /**
     * รายละเอียดใบลาออก (เฉพาะใบของรปภ.ที่ล็อกอิน)
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (! $this->isEligibleMobileApplicant($user)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $parentId = (int) $user->parent_id;
        $form = $this->resignationFormService->findForParent((int) $id, $parentId);

        if ($form === null || (int) $form->employee_user_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => __('ไม่พบข้อมูล')], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatMobileDetailResponse($form),
        ]);
    }

    /**
     * ประวัติใบลาออกของรปภ.ที่ล็อกอิน
     */
    public function history(Request $request)
    {
        $user = $request->user();
        if (! $this->isEligibleMobileApplicant($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.',
            ], 403);
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $search = $request->input('search', '');
        $parentId = (int) $user->parent_id;

        $paginated = $this->resignationFormService->paginateForMobileEmployee(
            $parentId,
            $user->id,
            $perPage,
            $search !== '' ? (string) $search : null
        );

        $data = collect($paginated->items())->map(function (ResignationForm $item) {
            $base = $this->formatMobileResponse($item);

            return array_merge($base, [
                'created_at' => $item->created_at?->format('d/m/Y H:i') ?? '',
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    private function isEligibleMobileApplicant($user): bool
    {
        if ($user === null || (int) ($user->parent_id ?? 0) === 0) {
            return false;
        }

        return $this->leaveApplicantService->isSecurityGuardType($user->type ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMobileResponse(ResignationForm $form): array
    {
        return [
            'id' => $form->id,
            'form_no' => $form->form_no,
            'title_prefix' => $form->title_prefix,
            'title_prefix_label' => $form->titlePrefixThai(),
            'full_name' => $form->full_name,
            'employee_code' => $form->employee_code,
            'position' => $form->position,
            'department' => $form->department,
            'phone' => $form->phone,
            'form_date' => $form->form_date?->format('Y-m-d'),
            'resign_effective_date' => $form->resign_effective_date?->format('Y-m-d'),
            'resignation_reason' => $form->resignation_reason,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMobileDetailResponse(ResignationForm $form): array
    {
        $base = $this->formatMobileResponse($form);
        $prefix = $form->titlePrefixThai();
        $displayName = trim($prefix.' '.$form->full_name);

        return array_merge($base, [
            'display_name' => $displayName,
            'form_date_display' => $this->formatThaiDate($form->form_date),
            'resign_effective_date_display' => $this->formatThaiDate($form->resign_effective_date),
            'applicant_signature_path' => $form->applicant_signature,
            'applicant_signature_url' => $this->signaturePublicUrl($form->applicant_signature),
            'created_at' => $form->created_at?->format('d/m/Y H:i') ?? '',
        ]);
    }

    private function formatThaiDate($date): ?string
    {
        if ($date === null) {
            return null;
        }

        return $date->format('d/m/').(string) ((int) $date->year + 543);
    }

    private function signaturePublicUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        // path สัมพันธ์กับ public disk — ให้ Mobile ต่อกับ VITE_HOST (หลีกเลี่ยง APP_URL ผิดพอร์ต)
        return '/storage/'.ltrim($path, '/');
    }
}
