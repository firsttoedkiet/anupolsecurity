<?php

namespace App\Http\Controllers;

use App\Models\PersonnelRequest;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Repositories\PersonnelRequestRepository;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\PersonnelRequestService;
use App\Services\PersonnelRequestSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonnelRequestController extends Controller
{
    public function __construct(
        protected PersonnelRequestService $personnelRequestService,
        protected PersonnelRequestRepository $personnelRequestRepository,
        protected PersonnelRequestSignatureImageService $personnelRequestSignatureImageService,
        protected MarketingWorkflowLogService $workflowLog,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequests = $this->personnelRequestRepository->paginateForParent(parentId());

        return view('personnel-request.index', compact('personnelRequests'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('create personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $linkedContract = null;
        $linkedSurvey = null;
        $prefill = null;

        $contractId = (int) $request->query('contract_id', 0);
        if ($contractId > 0) {
            $parentId = (int) parentId();
            $linkedContract = SecurityEmploymentContract::query()
                ->where('parent_id', $parentId)
                ->with(['quotation.siteSurvey'])
                ->find($contractId);

            if ($linkedContract && ($denied = $this->denyContractRequest($linkedContract))) {
                return $denied;
            }

            if ($linkedContract) {
                $linkedSurvey = $linkedContract->quotation?->siteSurvey
                    ?? ($linkedContract->client_id
                        ? SiteSurveyInfo::where('parent_id', $parentId)
                            ->where('client_id', $linkedContract->client_id)
                            ->orderByDesc('id')
                            ->first()
                        : null);

                $user = Auth::user();
                $nameParts = preg_split('/\s+/u', trim((string) ($user->name ?? 'Operations'))) ?: ['Operations'];
                $totalGuards = $linkedContract->requiredHeadcount($linkedSurvey);
                $shiftInfo = $linkedContract->requiredShiftInfo($linkedSurvey);
                $breakdown = $linkedContract->headcountBreakdown();
                $purposes = ['เปิดหน่วยงานใหม่ตามสัญญาจ้าง ' . $linkedContract->contract_no . ' (' . ($linkedContract->employer_company_name ?: '-') . ')'];
                if ($breakdown !== '') {
                    $purposes[] = 'กำลังพลตามสัญญา: ' . $breakdown;
                }

                $resp = [
                    'ปฏิบัติหน้าที่รักษาความปลอดภัย ณ ' . ($linkedContract->site_location_detail ?: ($linkedContract->employer_company_name ?: '-')),
                ];
                if ($shiftInfo) {
                    $resp[] = 'กะการทำงาน: ' . $shiftInfo;
                }
                if ($linkedSurvey?->special_points) {
                    $resp[] = 'จุดพิเศษหน้างาน: ' . $linkedSurvey->special_points;
                }

                $prefill = new PersonnelRequest([
                    'client_id' => $linkedContract->client_id,
                    'client_location_id' => $linkedContract->employer_client_location_id,
                    'security_employment_contract_id' => $linkedContract->id,
                    'site_survey_info_id' => $linkedSurvey?->id,
                    'shift_info' => $shiftInfo,
                    'document_date' => now()->format('Y-m-d'),
                    'requester_first_name' => $nameParts[0] ?? 'Operations',
                    'requester_last_name' => count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : 'OP',
                    'requester_position' => $user->type ?: 'ฝ่ายปฏิบัติการ (OP)',
                    'requester_department' => $linkedContract->employer_company_name ?: 'ฝ่ายปฏิบัติการ',
                    'qty_security_guard_male' => $totalGuards > 0 ? $totalGuards : 1,
                    'qty_security_guard_female' => 0,
                    'required_date' => $linkedContract->contract_start_date?->format('Y-m-d') ?? now()->addDays(7)->format('Y-m-d'),
                    'purposes' => $purposes,
                    'qualifications' => [
                        __('personnel request default qualification 1'),
                        __('personnel request default qualification 2'),
                        __('personnel request default qualification 3'),
                    ],
                    'responsibilities' => $resp,
                ]);
            }
        }

        return view('personnel-request.create', [
            'linkedContract' => $linkedContract,
            'linkedSurvey' => $linkedSurvey,
            'prefill' => $prefill,
        ]);
    }

    /** ใบขอกำลังพลที่ผูกสัญญา: เฉพาะฝ่ายปฏิบัติการ และหลังลูกค้าลงนามแล้ว */
    private function denyContractRequest(SecurityEmploymentContract $contract): ?RedirectResponse
    {
        abort_unless(MarketingWorkflowLogService::isOperationsStaff(Auth::user()), 403, __('เฉพาะฝ่ายปฏิบัติการเท่านั้นที่ทำขั้นตอนนี้ได้'));

        return $contract->customer_sign_status === 'signed'
            ? null
            : redirect()->route('marketing.v24.contract.show', $contract->id)
                ->with('error', __('ส่งมอบงานได้หลังลูกค้าลงนามสัญญาแล้วเท่านั้น'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $data = $this->personnelRequestService->validateAndMapForCreate($request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        $parentId = (int) parentId();
        if (! empty($data['security_employment_contract_id'])) {
            $contract = SecurityEmploymentContract::where('parent_id', $parentId)->findOrFail((int) $data['security_employment_contract_id']);
            if ($denied = $this->denyContractRequest($contract)) {
                return $denied;
            }
        }

        $personnelRequest = $this->personnelRequestRepository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));

        try {
            $this->personnelRequestSignatureImageService->syncInlineSignatures($personnelRequest, $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))
                ->withInput();
        }

        // Notify HR role about the new Personnel Request
        $totalGuards = (int) ($personnelRequest->qty_security_guard_male ?? 0) + (int) ($personnelRequest->qty_security_guard_female ?? 0);
        $contractNo = '';
        if (! empty($personnelRequest->security_employment_contract_id)) {
            $contract = SecurityEmploymentContract::where('parent_id', $parentId)
                ->find((int) $personnelRequest->security_employment_contract_id);
            $contractNo = $contract?->contract_no ? (' (' . $contract->contract_no . ')') : '';

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $personnelRequest->security_employment_contract_id,
                'handoff_pr',
                'signed',
                'pr_submitted',
                __('OP สร้างใบขอกำลังพล PR-#') . $personnelRequest->id . ' (' . $totalGuards . ' ' . __('นาย') . ') ' . __('ส่งให้ฝ่ายบุคคล (HR) แล้ว')
            );
        }

        $this->workflowLog->notifyRoles(
            $parentId,
            ['HR'],
            'personnel_request_submitted',
            __('มีใบขอกำลังพลใหม่') . ' PR-#' . $personnelRequest->id . $contractNo,
            ($personnelRequest->requester_department ?: '-') . ' | ' . __('ต้องการกำลังพล') . ' ' . $totalGuards . ' ' . __('นาย'),
            route('personnel-request.show', $personnelRequest->id),
            'personnel_request',
            (int) $personnelRequest->id
        );

        if (! empty($personnelRequest->security_employment_contract_id)) {
            return redirect()->route('marketing.v24.contract.show', (int) $personnelRequest->security_employment_contract_id)
                ->with('success', __('บันทึกใบขอกำลังพล PR-#') . $personnelRequest->id . ' ' . __('และส่งแจ้งเตือนฝ่ายบุคคล (HR) เรียบร้อยแล้ว'));
        }

        return redirect()->route('personnel-request.index')->with('success', __('personnel request saved'));
    }

    public function show(int $personnel_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('show personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        return view('personnel-request.show', ['personnelRequest' => $personnelRequest]);
    }

    public function edit(int $personnel_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        return view('personnel-request.edit', ['personnelRequest' => $personnelRequest]);
    }

    public function update(Request $request, int $personnel_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        try {
            $data = $this->personnelRequestService->validateAndMapForUpdate($request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        $this->personnelRequestRepository->update($personnelRequest, $data);

        try {
            $this->personnelRequestSignatureImageService->syncInlineSignatures($personnelRequest->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))
                ->withInput();
        }

        return redirect()->route('personnel-request.index')->with('success', __('personnel request updated'));
    }

    public function destroy(int $personnel_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $personnelRequest->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('personnel-request.index')->with('success', __('personnel request deleted'));
    }

    public function print(int $personnel_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('show personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        return view('personnel-request.print', ['personnelRequest' => $personnelRequest]);
    }
}
