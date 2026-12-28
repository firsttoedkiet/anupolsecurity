<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Services\Marketing\MarketingWorkflowLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * CMK-13: สาระสำคัญของเอกสารอ้างอิงสำหรับเปิดในหน้าต่างตัวอย่าง
 */
class ReferencePreviewController extends Controller
{
    private const VIEW_PERMISSIONS = [
        'survey' => ['show site survey info', 'manage site survey info'],
        'quotation' => ['show quotation', 'manage quotation'],
        'contract' => ['show security employment contract', 'manage security employment contract'],
    ];

    public function show(string $type, int $id): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($this->canView($user, $type), 403, __('Permission Denied.'));

        return response()->json($this->{$type}($user, $id));
    }

    private function canView(User $user, string $type): bool
    {
        if ($user->type === 'client') {
            return false;
        }

        return in_array($user->type, ['owner', 'super admin'], true)
            || $user->canAny([...self::VIEW_PERMISSIONS[$type], 'manage marketing workspace', 'manage op site survey']);
    }

    private function survey(User $user, int $id): array
    {
        $survey = SiteSurveyInfo::where('parent_id', parentId())->with('patrolUser')->findOrFail($id);
        $locked = in_array($survey->status, ['patrol_completed', 'returned'], true);
        $status = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'requested' => [__('รอมอบหมายสายตรวจ'), 'mkt-pill-warning'],
            'scheduled' => [__('นัดหมายแล้ว'), 'mkt-pill-info'],
            'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'mkt-pill-primary'],
            'in_progress' => [__('สายตรวจกำลังสำรวจ'), 'mkt-pill-warning'],
            'patrol_completed' => [__('รอฝ่ายปฏิบัติการตรวจสอบ'), 'mkt-pill-info'],
            'patrol_returned' => [__('ส่งกลับสายตรวจแก้ไข'), 'mkt-pill-danger'],
            'returned' => [__('ส่งผลให้ฝ่ายการตลาดแล้ว'), 'mkt-pill-success'],
        ][$survey->status] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];

        return $this->payload(
            __('ใบสำรวจหน้างาน') . ' ' . ($survey->survey_no ?: 'SUR-' . $survey->id),
            [$status],
            [
                __('หน่วยงาน') => $survey->establishment_name,
                __('สถานที่') => $survey->location,
                __('ผู้ติดต่อ') => trim($survey->employer_representative . ' ' . $survey->contact_phone),
                __('สายตรวจ') => $survey->patrolUser?->name,
                __('กำลังพล') => $survey->guard_headcount ? $survey->guard_headcount . ' ' . __('นาย') : null,
                __('กะการทำงาน') => $survey->shift_info,
                __('จุดพิเศษ') => $survey->special_points,
                __('อุปกรณ์เบื้องต้น') => $survey->equipment_notes,
            ],
            route('marketing.v24.survey.show', $survey->id),
            !$locked && $user->can('edit site survey info') ? route('site-survey-info.edit', $survey->id) : null
        );
    }

    private function quotation(User $user, int $id): array
    {
        $quotation = Quotation::where('parent_id', parentId())->with('items')->findOrFail($id);
        $editable = !in_array($quotation->approval_status, ['pending_mk_manager', 'pending_executive', 'approved'], true)
            && !SecurityEmploymentContract::where('parent_id', parentId())->where('quotation_id', $quotation->id)->exists();

        return $this->payload(
            __('ใบเสนอราคา') . ' ' . $quotation->quotation_prefix_id,
            [$quotation->listStatus(), [__('ครั้งที่') . ' ' . ($quotation->revision_no ?: 1), 'mkt-pill-muted']],
            [
                __('ลูกค้า / นิติบุคคล') => $quotation->customer_name,
                __('ผู้ติดต่อ') => $quotation->contact_person,
                __('สถานที่ปฏิบัติงาน') => $quotation->work_location,
                __('วันที่') => dateFormatThaiBuddhist($quotation->quotation_date),
                __('กำลังพล') => $quotation->total_guards . ' ' . __('นาย'),
                __('ยอดรวมสุทธิต่อเดือน') => number_format((float) $quotation->grand_total, 2) . ' ' . __('บาท'),
            ],
            route('marketing.v24.quotation.show', $quotation->id),
            $editable && $user->can('edit quotation') ? route('quotation.edit', encrypt($quotation->id)) : null,
            $quotation->items
        );
    }

    private function contract(User $user, int $id): array
    {
        $contract = SecurityEmploymentContract::where('parent_id', parentId())->with('items')->findOrFail($id);
        $executiveOnly = MarketingWorkflowLogService::isExecutive($user) && !in_array($user->type, ['owner', 'super admin'], true);
        $editable = !$executiveOnly && !$contract->isPendingApproval() && !$contract->isApprovalLocked();
        $approval = [
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
            'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'mkt-pill-success'],
            'executive_rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
        ][$contract->executive_approval_status] ?? [__('ฉบับร่าง'), 'mkt-pill-muted'];
        $pills = [$approval];
        if ($contract->customer_sign_status === 'signed') {
            $pills[] = [__('ลูกค้าลงนามแล้ว'), 'mkt-pill-success'];
        }

        return $this->payload(
            __('สัญญาจ้าง') . ' ' . $contract->contract_no,
            $pills,
            [
                __('ผู้ว่าจ้าง') => $contract->employer_company_name,
                __('ผู้มีอำนาจลงนาม') => $contract->employer_rep_name,
                __('สถานที่ปฏิบัติงาน') => $contract->site_location_detail,
                __('ระยะเวลาสัญญา') => $contract->contract_start_date?->format('d/m/Y') . ' – ' . $contract->contract_end_date?->format('d/m/Y'),
                __('กำลังพล') => $contract->contractedHeadcount() . ' ' . __('นาย'),
                __('ยอดรวมสุทธิต่อเดือน') => number_format((float) $contract->total_amount, 2) . ' ' . __('บาท'),
            ],
            route('marketing.v24.contract.show', $contract->id),
            $editable && $user->canAny(['edit security employment contract', 'manage marketing workspace'])
                ? route('security-employment-contract.edit', encrypt($contract->id)) : null,
            $contract->items
        );
    }

    private function payload(string $title, array $pills, array $fields, string $fullUrl, ?string $editUrl, $items = null): array
    {
        return [
            'title' => $title,
            'html' => view('marketing.partials.reference-preview-body', compact('pills', 'fields', 'items'))->render(),
            'full_url' => $fullUrl,
            'edit_url' => $editUrl,
        ];
    }
}
