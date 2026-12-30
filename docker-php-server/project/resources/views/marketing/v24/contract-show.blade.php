@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดสัญญาจ้าง') }} — {{ $contract->contract_no }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('แดชบอร์ด') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานระหว่างแผนก') }}</a></li>
        <li class="breadcrumb-item active">{{ $contract->contract_no }}</li>
    </ul>
@endsection
@section('content')
    @php
        $execStatus = $contract->executive_approval_status ?: 'draft';
        $signStatus = $contract->customer_sign_status ?: 'pending';
        $u = auth()->user();
        $uType = strtolower(trim((string) ($u->type ?? '')));
        $isMkMgr = \App\Services\Marketing\MarketingWorkflowLogService::isMarketingManager($u);
        $isExec = \App\Services\Marketing\MarketingWorkflowLogService::isExecutive($u);
        $isAdmin = in_array($uType, ['super admin', 'owner'], true)
            || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['super admin', 'owner']));
        $isMarketingRole = in_array($uType, ['marketing', 'marketing manager', 'หัวหน้าฝ่ายการตลาด'], true)
            || str_contains($uType, 'marketing')
            || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['Marketing', 'Test - Marketing (MK)', 'Marketing Manager', 'Test - Marketing Manager']));
        $isCeoOnly = !$isAdmin && !$isMarketingRole && (
            $uType === 'ceo'
            || str_contains($uType, 'ceo')
            || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['CEO', 'Test - CEO']))
            || $isExec
        );
        $canMarketing = \App\Services\Marketing\MarketingWorkflowLogService::isMarketingStaff($u);
        $isMkMgrOnly = !$isAdmin && $isMkMgr
            && $uType !== 'marketing'
            && !(method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['Marketing', 'Test - Marketing (MK)']));
        $isReturnedStatus = in_array($execStatus, ['mk_manager_rejected', 'executive_rejected', 'rejected'], true);
        $canEditContract = !$isCeoOnly
            && $signStatus !== 'signed'
            && !$contract->isPendingApproval()
            && !$contract->isApprovalLocked()
            && ($u->can('edit security employment contract') || $u->can('manage marketing workspace'))
            && (in_array($execStatus, ['draft', 'mk_manager_rejected', 'executive_rejected', 'rejected'], true) || $signStatus === 'revision_requested');
        $contractTotalGuards = $contract->items->sum('total_count')
            ?: (($contract->head_count ?? 0) + ($contract->guard_count ?? 0))
            ?: ($contract->quotation?->total_guards ?? 0)
            ?: ($linkedSurvey?->guard_headcount ?? 0);

        $execStatusMap = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'pending' => [__('รอดำเนินการ'), 'mkt-pill-warning'],
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
            'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'mkt-pill-success'],
            'executive_rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
        ];
        $signStatusMap = [
            'pending' => [__('รอลูกค้าลงนาม'), 'mkt-pill-muted'],
            'sent_to_client' => [__('ส่งสัญญาให้ลูกค้าแล้ว'), 'mkt-pill-info'],
            'revision_requested' => [__('ลูกค้าขอแก้ไขสัญญา'), 'mkt-pill-warning'],
            'signed' => [__('ลูกค้าลงนามแล้ว'), 'mkt-pill-success'],
        ];
        [$execStatusLabel, $execStatusPill] = $execStatusMap[$execStatus] ?? [__('รอดำเนินการ'), 'mkt-pill-muted'];
        [$signStatusLabel, $signStatusPill] = $signStatusMap[$signStatus] ?? [__('รอดำเนินการ'), 'mkt-pill-muted'];
        $stepNum = match (true) {
            $signStatus === 'signed' => 6,
            $signStatus === 'sent_to_client' => 5,
            $execStatus === 'approved' => 4,
            $execStatus === 'pending_executive' => 3,
            $execStatus === 'pending_mk_manager' => 2,
            default => 1,
        };
        $ctRejected = $isReturnedStatus || $signStatus === 'revision_requested';
    @endphp

    <div class="mkt-page">
    {{-- 6-Step Contract Lifecycle Stepper (Single-row on desktop via --mkt-steps: 6) --}}
    <div class="card mkt-card mb-3">
        <div class="card-body py-3">
            <div class="mkt-stepper" style="--mkt-steps: 6;">
                @foreach ([1 => __('สร้างสัญญา'), 2 => __('หัวหน้าการตลาดตรวจ'), 3 => __('รอผู้บริหารอนุมัติ'), 4 => __('อนุมัติสัญญา'), 5 => __('ส่งสัญญาให้ลูกค้า'), 6 => __('ลูกค้าลงนามแล้ว')] as $sIdx => $sLbl)
                    @php
                        $stepClass = $stepNum > $sIdx
                            ? 'is-done'
                            : ($stepNum === $sIdx
                                ? ($stepNum === 6 ? 'is-done' : ($ctRejected ? 'is-rejected' : 'is-current'))
                                : '');
                    @endphp
                    <div class="mkt-step-item {{ $stepClass }}">
                        <span class="mkt-step-num">
                            @if ($stepNum > $sIdx || ($stepNum === 6 && $sIdx === 6))
                                <i class="ti ti-check"></i>
                            @else
                                {{ $sIdx }}
                            @endif
                        </span>
                        <span>{{ $sLbl }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Column (8 cols): Contract Details + Cascaded Source + Fees + Post-Signing Handoff --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                                <i class="ti ti-file-check me-1 text-primary"></i>
                                {{ __('สัญญาจ้าง') }} {{ $contract->contract_no }}
                            </h5>
                            <span class="mkt-pill mkt-pill-muted">{{ __('ครั้งที่') }} {{ $contract->revision_no ?: 1 }}</span>
                            <span class="mkt-pill {{ $execStatusPill }}">{{ $execStatusLabel }}</span>
                            <span class="mkt-pill {{ $signStatusPill }}">{{ $signStatusLabel }}</span>
                        </div>
                        <small class="text-muted">{{ $contract->employer_company_name ?: '-' }} | {{ btDate($contract->contract_start_date, 'd/m/Y') }} – {{ btDate($contract->contract_end_date, 'd/m/Y') }}</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        @if ($canEditContract)
                            <a href="{{ route('security-employment-contract.edit', encrypt($contract->id)) }}" class="btn btn-sm btn-warning">
                                <i class="ti ti-edit me-1"></i> {{ __('แก้ไขรายละเอียดสัญญา') }}
                            </a>
                        @endif
                        @if ($contract->hasUploadedSignedFile() && Auth::user()->canAny(['manage security employment contract', 'show security employment contract']))
                            <a href="{{ signedDownloadUrl('security-employment-contract.attachments.download', [encrypt($contract->id), 'signed']) }}" class="btn btn-sm btn-success">
                                <i class="ti ti-download me-1"></i> {{ __('ดาวน์โหลดสัญญาที่ลงนาม') }}
                            </a>
                        @endif
                        <a href="{{ route('security-employment-contract.print', encrypt($contract->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('พิมพ์สัญญา') }}
                        </a>
                        <a href="{{ route('security-employment-contract.show', encrypt($contract->id)) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-file-text me-1"></i> {{ __('ข้อมูลสัญญาฉบับเต็ม') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if ($contract->mk_manager_note)
                        <div class="alert alert-{{ $execStatus === 'mk_manager_rejected' ? 'danger' : 'info' }} py-2 mb-3 small">
                            <strong>{{ __('หมายเหตุหัวหน้าฝ่ายการตลาด') }}:</strong> {{ $contract->mk_manager_note }}
                        </div>
                    @endif
                    @if ($contract->executive_note)
                        <div class="alert alert-{{ in_array($execStatus, ['executive_rejected', 'rejected'], true) ? 'danger' : 'info' }} py-2 mb-3 small">
                            <strong>{{ __('หมายเหตุผู้บริหาร') }}:</strong> {{ $contract->executive_note }}
                        </div>
                    @endif
                    @if ($contract->customer_revision_note)
                        <div class="alert alert-warning py-2 mb-3 small">
                            <strong>{{ __('รายละเอียดที่ลูกค้าขอแก้ไข') }}:</strong> {{ $contract->customer_revision_note }}
                        </div>
                    @endif

                    {{-- Cascaded Source Data --}}
                    @if ($contract->quotation || $linkedSurvey)
                        <div class="mkt-section-box-muted mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <strong class="small" style="color: var(--mkt-navy);">
                                    <i class="ti ti-link me-1 text-primary"></i> {{ __('เอกสารต้นทางที่เชื่อมโยง') }}
                                </strong>
                                <div class="d-flex flex-wrap gap-1">
                                    @if ($contract->quotation)
                                        <a href="{{ route('marketing.v24.quotation.show', $contract->quotation->id) }}" data-ref-preview="{{ route('marketing.v24.reference-preview', ['quotation', $contract->quotation->id]) }}" class="btn btn-xs btn-outline-primary">
                                            {{ $contract->quotation->quotation_prefix_id ?: ('#' . $contract->quotation->id) }}
                                        </a>
                                    @endif
                                    @if ($linkedSurvey)
                                        <a href="{{ route('marketing.v24.survey.show', $linkedSurvey->id) }}" data-ref-preview="{{ route('marketing.v24.reference-preview', ['survey', $linkedSurvey->id]) }}" class="btn btn-xs btn-outline-secondary">
                                            {{ $linkedSurvey->survey_no ?: ('SUR-' . $linkedSurvey->id) }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-md-4"><span class="text-muted">{{ __('กำลังพล') }}:</span> <strong>{{ $contractTotalGuards ?: '-' }} {{ __('นาย') }}</strong>
                                    @if ($contract->headcountBreakdown() !== '')
                                        <div class="text-muted">{{ $contract->headcountBreakdown() }}</div>
                                    @endif
                                    @if ($linkedSurvey?->guard_headcount && (int) $linkedSurvey->guard_headcount !== (int) $contractTotalGuards)
                                        <div class="text-warning"><i class="ti ti-alert-triangle"></i> {{ __('ใบสำรวจระบุไว้ :count นาย', ['count' => $linkedSurvey->guard_headcount]) }}</div>
                                    @endif
                                </div>
                                <div class="col-md-4"><span class="text-muted">{{ __('กะการทำงาน') }}:</span> <strong>{{ $linkedSurvey?->shift_info ?: '-' }}</strong></div>
                                <div class="col-md-4"><span class="text-muted">{{ __('จุดพิเศษ') }}:</span> {{ $linkedSurvey?->special_points ?: '-' }}</div>
                                <div class="col-12"><span class="text-muted">{{ __('อุปกรณ์เบื้องต้น') }}:</span> {{ $linkedSurvey?->equipment_notes ?: '-' }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="mkt-doc-section pt-0">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ผู้ว่าจ้าง') }}</div>
                                <div class="mkt-kv-value">{{ $contract->employer_company_name ?: '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ผู้มีอำนาจลงนาม') }}</div>
                                <div class="mkt-kv-value">{{ $contract->employer_rep_name ?: '-' }}</div>
                            </div>
                            <div class="col-12">
                                <div class="mkt-kv-label">{{ __('สถานที่ปฏิบัติงาน') }}</div>
                                <div class="mkt-kv-value">{{ $contract->site_location_detail ?: '-' }}</div>
                            </div>
                        </div>
                    </div>

                    @if (auth()->user()->canViewDocumentPrices())
                    <div class="mkt-doc-section">
                        <div class="mkt-doc-heading"><i class="ti ti-receipt-2"></i> {{ __('สรุปอัตราค่าบริการตามสัญญา') }}</div>
                        <div class="border rounded p-3 bg-light bg-opacity-50">
                            @if ((float) $contract->discount_amount > 0)
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">{{ __('ค่าบริการก่อนส่วนลด') }}</span>
                                    <span>{{ number_format((float) $contract->subtotal_before_discount, 2) }} {{ __('บาท') }}</span>
                                </div>
                                <div class="d-flex justify-content-between small mb-1 text-success">
                                    <span>{{ __('ส่วนลดจากผู้บริหาร') }}</span>
                                    <span>-{{ number_format((float) $contract->discount_amount, 2) }} {{ __('บาท') }}</span>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">{{ __('ค่าบริการก่อนภาษีมูลค่าเพิ่ม') }}</span>
                                <span>{{ number_format((float) $contract->subtotal_amount, 2) }} {{ __('บาท') }}</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">{{ __('ภาษีมูลค่าเพิ่ม') }} ({{ number_format((float) $contract->vat_rate, 0) }}%)</span>
                                <span>{{ number_format((float) $contract->vat_amount, 2) }} {{ __('บาท') }}</span>
                            </div>
                            <div class="d-flex justify-content-between fw-bold text-primary border-top pt-2 mt-2 fs-6">
                                <span>{{ __('ยอดรวมสุทธิต่อเดือน') }}</span>
                                <span>{{ number_format((float) $contract->total_amount, 2) }} {{ __('บาท') }}</span>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if ($contract->billingTermsText() !== '' || $contract->event_start_date || $contract->operational_notes)
                        <div class="mkt-doc-section">
                            <div class="row g-3">
                                <div class="col-md-6"><div class="mkt-kv-label">{{ __('การวางบิล') }}</div><div class="mkt-kv-value">{{ $contract->billingTermsText() ?: '-' }}</div></div>
                                <div class="col-md-6"><div class="mkt-kv-label">{{ __('ช่วงจัดงาน') }}</div><div class="mkt-kv-value">{{ $contract->event_start_date ? btDate($contract->event_start_date, 'd/m/Y') . ($contract->event_end_date ? ' – ' . btDate($contract->event_end_date, 'd/m/Y') : '') : '-' }}</div></div>
                                @if ($contract->operational_notes)
                                    <div class="col-12"><div class="mkt-kv-label">{{ __('หมายเหตุการปฏิบัติงาน (ภายใน)') }}</div><div class="mkt-kv-value" style="white-space: pre-wrap;">{{ $contract->operational_notes }}</div></div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- การส่งมอบหลังลงนาม: การเงิน กำลังพล อุปกรณ์ ส่งด้วยปุ่มเดียว --}}
            @php
                $isSigned = $signStatus === 'signed';
                $billingSent = !empty($billingHandoffDone);
                $billingInvoice = $billingInvoice ?? null;
                $billingInvoiceNo = $billingInvoice ? ($billingInvoice->ref_no ?: invoiceNewPrefix() . $billingInvoice->invoice_prefix_id) : null;
                $isOpOrAdmin = \App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff($u);
            @endphp
            <div class="card mkt-card border-success mb-3">
                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold text-success">
                        <i class="ti ti-arrows-split me-1"></i> {{ __('การส่งมอบงานหลังลงนามสัญญา') }}
                    </h6>
                    <span class="mkt-pill {{ $isSigned ? 'mkt-pill-success' : 'mkt-pill-muted' }}">
                        {{ $isSigned ? __('พร้อมส่งมอบงาน') : __('รอลูกค้าลงนามสัญญา') }}
                    </span>
                </div>
                <div class="card-body">
                    @if ($isSigned && $canMarketing && !$allHandoffDispatched)
                        <form method="POST" action="{{ route('marketing.workflow.contract.handoff-all', $contract->id) }}" class="mb-3"
                              data-confirm-title="{{ __('ยืนยันส่งเอกสารให้ทุกฝ่าย') }}"
                              data-confirm-desc="{{ __('ระบบจะแจ้งฝ่ายการเงินให้วางบิล แจ้งฝ่ายปฏิบัติการให้จัดกำลังพล และสร้างร่างใบเบิกเมื่อมีรายการอุปกรณ์ รายการที่ส่งแล้วจะไม่ส่งซ้ำ') }}"
                              data-confirm-label="{{ __('ยืนยันส่งเอกสาร') }}" data-confirm-class="btn-success">
                            @csrf
                            <button type="submit" class="btn btn-success w-100 py-2">
                                <i class="ti ti-send me-1"></i> {{ __('ส่งเอกสารให้ฝ่ายการเงินและฝ่ายปฏิบัติการ') }}
                            </button>
                        </form>
                    @elseif ($isSigned && $allHandoffDispatched)
                        <div class="alert alert-success small py-2">
                            <i class="ti ti-circle-check me-1"></i> {{ __('ส่งเอกสารให้ทุกฝ่ายแล้ว') }}
                            @if ($handoffDispatchedLog)
                                · {{ btDate($handoffDispatchedLog->created_at, 'd/m/Y H:i') }} {{ $handoffDispatchedLog->actor?->name }}
                            @endif
                        </div>
                    @endif
                    <div class="row g-3">
                        <div class="{{ $isOpOrAdmin ? 'col-md-6' : 'col-md-4' }}">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($billingSent ? 'is-done' : '') }}">
                                <span class="mkt-pill mkt-pill-primary align-self-start mb-2">{{ __('การตลาด → ฝ่ายการเงิน') }}</span>
                                <h6 class="fw-bold mb-1">{{ __('ส่งข้อมูลสัญญาทำใบวางบิล') }}</h6>
                                <p class="small text-muted mb-3">
                                    @if ($billingInvoice)
                                        {{ __('ฝ่ายการเงินออกใบวางบิลแล้ว ใบล่าสุดเลขที่') }} <strong>{{ $billingInvoiceNo }}</strong>
                                    @elseif ($billingSent)
                                        {{ __('แจ้งฝ่ายการเงินแล้ว ใบวางบิลจะเกิดขึ้นเมื่อฝ่ายการเงินกดออกใบ') }}
                                    @elseif (!$isSigned)
                                        {{ __('เปิดใช้งานเมื่อลูกค้าลงนามสัญญาเรียบร้อย') }}
                                    @else
                                        {{ __('ส่งเอกสารสัญญาและแจ้งเตือนฝ่ายการเงินเพื่อจัดทำใบวางบิล') }}
                                    @endif
                                </p>
                                @if ($isSigned)
                                    @if ($billingInvoice)
                                        <span class="mkt-pill mkt-pill-success justify-content-center py-2 mt-auto w-100">
                                            <i class="ti ti-circle-check"></i> {{ __('ออกใบวางบิลแล้ว') }}
                                        </span>
                                        @can('show invoice-new')
                                            <a href="{{ route('invoice-new.show', encrypt($billingInvoice->id)) }}" class="btn btn-sm btn-outline-success w-100 mt-1">
                                                <i class="ti ti-file-invoice me-1"></i> {{ __('เปิดใบวางบิล') }}
                                            </a>
                                        @endcan
                                    @elseif ($billingSent)
                                        <span class="mkt-pill mkt-pill-warning justify-content-center py-2 mt-auto w-100">
                                            <i class="ti ti-clock"></i> {{ __('ส่งข้อมูลแล้ว รอฝ่ายการเงินออกใบวางบิล') }}
                                        </span>
                                        @can('create invoice-new')
                                            <a href="{{ route('invoice-new.batch-create', ['contract' => $contract->id]) }}" class="btn btn-sm btn-primary w-100 mt-1">
                                                <i class="ti ti-file-invoice me-1"></i> {{ __('ออกใบวางบิลสัญญานี้') }}
                                            </a>
                                        @endcan
                                    @else
                                        <span class="mkt-pill mkt-pill-muted justify-content-center py-2 mt-auto w-100">{{ __('รอฝ่ายการตลาดส่งข้อมูล') }}</span>
                                    @endif
                                @else
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-auto w-100" disabled>{{ __('รอลูกค้าลงนาม') }}</button>
                                @endif
                            </div>
                        </div>
                        @unless ($isOpOrAdmin)
                            <div class="col-md-4">
                                <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($manpowerHandoffDone ? 'is-done' : '') }}">
                                    <span class="mkt-pill mkt-pill-info align-self-start mb-2">{{ __('การตลาด → ฝ่ายปฏิบัติการ') }}</span>
                                    <h6 class="fw-bold mb-1">{{ __('กำลังพลเปิดหน่วยงาน') }} ({{ $contract->requiredHeadcount($linkedSurvey) ?: '-' }} {{ __('นาย') }})</h6>
                                    <p class="small text-muted mb-3">
                                        @if ($linkedPr)
                                            {{ __('ฝ่ายปฏิบัติการออกใบขอกำลังพลแล้ว') }}
                                        @elseif (!empty($manpowerInternalReady))
                                            {{ __('ฝ่ายปฏิบัติการยืนยันใช้กำลังพลที่มีอยู่แล้ว') }}
                                        @elseif ($manpowerHandoffDone)
                                            {{ __('แจ้งฝ่ายปฏิบัติการแล้ว รอจัดกำลังพล') }}
                                        @elseif (!$isSigned)
                                            {{ __('เปิดใช้งานเมื่อลูกค้าลงนามสัญญาเรียบร้อย') }}
                                        @else
                                            {{ __('แจ้งจำนวนคน กะ และวันเริ่มงานให้ฝ่ายปฏิบัติการจัดกำลังพล') }}
                                        @endif
                                    </p>
                                    <span class="mkt-pill {{ !$isSigned || !$manpowerHandoffDone ? 'mkt-pill-muted' : ($linkedPr || !empty($manpowerInternalReady) ? 'mkt-pill-success' : 'mkt-pill-warning') }} justify-content-center py-2 mt-auto w-100">
                                        {{ !$isSigned ? __('รอลูกค้าลงนาม') : (!$manpowerHandoffDone ? __('ยังไม่ส่ง') : ($linkedPr || !empty($manpowerInternalReady) ? __('จัดกำลังพลแล้ว') : __('ส่งแล้ว'))) }}
                                    </span>
                                </div>
                            </div>
                        @endunless
                        <div class="{{ $isOpOrAdmin ? 'col-md-6' : 'col-md-4' }}">
                            @php $equDraft = $linkedEqu && $linkedEqu->isContractDraft(); @endphp
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($linkedEqu && !$equDraft ? 'is-done' : '') }}">
                                <span class="mkt-pill mkt-pill-warning align-self-start mb-2">{{ __('การตลาด → ฝ่ายปฏิบัติการ → แผนกการคลัง') }}</span>
                                <h6 class="fw-bold mb-1">{{ __('ใบเบิกอุปกรณ์เปิดหน่วยงาน') }}</h6>
                                <p class="small text-muted mb-3">
                                    @if ($equDraft)
                                        {{ __('มีร่างใบเบิกแล้ว รอฝ่ายปฏิบัติการตรวจและส่งให้คลัง') }}: <strong>{{ $linkedEqu->requisition_no }}</strong>
                                    @elseif ($linkedEqu)
                                        {{ __('ส่งใบเบิกเลขที่') }} <strong>{{ $linkedEqu->requisition_no }}</strong> {{ __('ให้แผนกการคลังแล้ว') }}
                                    @elseif (!$isSigned)
                                        {{ __('เปิดใช้งานเมื่อลูกค้าลงนามสัญญาเรียบร้อย') }}
                                    @else
                                        {{ $equipmentRowCount > 0 ? __('มีอุปกรณ์ :count รายการ จะสร้างร่างใบเบิกให้ฝ่ายปฏิบัติการตรวจและส่งคลัง', ['count' => $equipmentRowCount]) : __('ใบเสนอราคาและใบสำรวจไม่มีรายการอุปกรณ์ที่เบิกได้ จึงไม่มีใบเบิก') }}
                                    @endif
                                </p>
                                @if ($isSigned && $isOpOrAdmin)
                                    @if ($equDraft)
                                        <a href="{{ route('operations.v24.contract.work.equipment', $contract->id) }}" class="btn btn-sm btn-warning mt-auto w-100">
                                            <i class="ti ti-edit me-1"></i> {{ __('ตรวจและส่งร่างใบเบิก') }}
                                        </a>
                                    @elseif ($linkedEqu)
                                        <div class="d-flex flex-column gap-1 mt-auto">
                                            <a href="{{ route('stock-requisition.show', encrypt($linkedEqu->id)) }}" class="btn btn-sm btn-outline-success w-100">
                                                <i class="ti ti-package me-1"></i> {{ __('เปิดใบเบิกในคลัง') }} ({{ $linkedEqu->requisition_no }})
                                            </a>
                                            <a href="{{ route('stock-requisition.print', encrypt($linkedEqu->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                                                <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบเบิกอุปกรณ์') }}
                                            </a>
                                        </div>
                                    @else
                                        <a href="{{ route('operations.v24.contract.work.equipment', $contract->id) }}" class="btn btn-sm btn-warning mt-auto w-100">
                                            <i class="ti ti-package me-1"></i> {{ __('สร้างใบเบิกอุปกรณ์') }}
                                        </a>
                                    @endif
                                @elseif ($isSigned && $linkedEqu)
                                    <span class="mkt-pill {{ $equDraft ? 'mkt-pill-warning' : 'mkt-pill-success' }} justify-content-center py-2 mt-auto w-100">
                                        {{ $equDraft ? __('ส่งข้อมูลแล้ว รอฝ่ายปฏิบัติการตรวจ') : __('ส่งใบเบิกแล้ว') . ' (' . $linkedEqu->requisition_no . ')' }}
                                    </span>
                                @elseif ($isSigned)
                                    <span class="mkt-pill mkt-pill-muted justify-content-center py-2 mt-auto w-100">{{ $equipmentRowCount > 0 ? __('ยังไม่ส่ง') : __('ไม่มีอุปกรณ์') }}</span>
                                @elseif (!$isSigned)
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-auto w-100" disabled>{{ __('รอลูกค้าลงนาม') }}</button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- OP-Only Optional Manpower Readiness Strip (Create PR with Auto-fill OR Confirm Existing Reserve Staff) --}}
                    @if ($isOpOrAdmin)
                        @php
                            $manpowerReady = !empty($manpowerInternalReady);
                            $guardNeed = $contract->requiredHeadcount($linkedSurvey);
                        @endphp
                        <div class="mt-3 pt-3 border-top">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : (($linkedPr || $manpowerReady) ? 'is-done' : '') }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <span class="mkt-pill mkt-pill-info mb-1">{{ __('เฉพาะฝ่ายปฏิบัติการ · การจัดเตรียมกำลังพล') }}</span>
                                        @if ($isSigned && !$linkedPr && !$manpowerReady && $manpowerHandoffDone)
                                            <span class="mkt-pill mkt-pill-warning mb-1">{{ __('การตลาดส่งเรื่องมาแล้ว') }}</span>
                                        @endif
                                        <h6 class="fw-bold mb-1">{{ __('จัดเตรียมกำลังพล รปภ. เปิดหน่วยงาน') }} ({{ $guardNeed ?: '-' }} {{ __('นาย') }})</h6>
                                        <div class="small text-muted">
                                            @if ($linkedPr)
                                                {{ __('สร้างใบขอกำลังพลส่งฝ่ายบุคคลแล้ว') }} (<strong>PR-#{{ $linkedPr->id }}</strong>)
                                            @elseif ($manpowerReady)
                                                {{ __('ยืนยันใช้กำลังพลสำรองที่มีอยู่แล้ว (ไม่ต้องเปิดรับเพิ่ม)') }}
                                            @elseif (!$isSigned)
                                                {{ __('เปิดใช้งานเมื่อลูกค้าลงนามสัญญาเรียบร้อย') }}
                                            @else
                                                {{ __('เลือกออกใบขอกำลังพลส่งฝ่ายบุคคล (ดึงข้อมูลจากสัญญาอัตโนมัติ) หรือยืนยันใช้กำลังพลสำรองที่มีอยู่แล้ว') }}
                                            @endif
                                        </div>
                                    </div>
                                    @if ($linkedPr)
                                        <span class="mkt-pill mkt-pill-success"><i class="ti ti-circle-check"></i> {{ __('ออกใบขอกำลังพลแล้ว') }}</span>
                                    @elseif ($manpowerReady)
                                        <span class="mkt-pill mkt-pill-success"><i class="ti ti-circle-check"></i> {{ __('กำลังพลพร้อมแล้ว') }}</span>
                                    @endif
                                </div>

                                @if ($isSigned)
                                    @if ($linkedPr)
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <a href="{{ route('personnel-request.show', $linkedPr->id) }}" class="btn btn-sm btn-outline-success">
                                                <i class="ti ti-users me-1"></i> {{ __('เปิดใบขอกำลังพล') }} (PR-#{{ $linkedPr->id }})
                                            </a>
                                            <a href="{{ route('personnel-request.print', $linkedPr->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบขอกำลังพล') }}
                                            </a>
                                        </div>
                                    @elseif ($manpowerReady)
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                                            <span class="small text-success fw-medium"><i class="ti ti-shield-check me-1"></i> {{ __('จัดสรรจากกำลังพลที่มีอยู่เรียบร้อยแล้ว') }}</span>
                                            <a href="{{ route('operations.v24.contract.work.manpower', $contract->id) }}" class="btn btn-xs btn-outline-primary">
                                                <i class="ti ti-user-plus me-1"></i> {{ __('สร้างใบขอกำลังพลเพิ่มเติม') }}
                                            </a>
                                        </div>
                                    @else
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <a href="{{ route('operations.v24.contract.work.manpower', $contract->id) }}" class="btn btn-sm btn-primary">
                                                <i class="ti ti-user-plus me-1"></i> {{ __('สร้างใบขอกำลังพล (ดึงข้อมูลจากสัญญา)') }}
                                            </a>
                                        </div>
                                        <details class="mt-2 small">
                                            <summary class="text-primary fw-medium" style="cursor:pointer;">
                                                <i class="ti ti-checkup-list me-1"></i> {{ __('กรณีใช้กำลังพลสำรองที่มีอยู่แล้ว (ไม่ต้องขอรับเพิ่ม)') }}
                                            </summary>
                                            <form method="POST" action="{{ route('marketing.workflow.contract.manpower-internal-ready', $contract->id) }}" class="mt-2 pt-2 border-top d-flex flex-wrap gap-2" data-confirm-title="{{ __('ยืนยันใช้กำลังพลที่มีอยู่แล้ว') }}" data-confirm-desc="{{ __('ระบบจะบันทึกว่ากำลังพลพร้อมแล้ว โดยไม่สร้างใบขอกำลังพลให้ฝ่ายบุคคล') }}" data-confirm-label="{{ __('ยืนยันใช้กำลังพลเดิม') }}" data-confirm-class="btn-success">
                                                @csrf
                                                <input type="text" name="manpower_note" class="form-control form-control-sm flex-grow-1" style="min-width:220px;" placeholder="{{ __('ระบุแหล่งจัดสรรกำลังพล เช่น โยกจากสายตรวจสำรองเขตบางพลี (ไม่บังคับ)') }}">
                                                <button type="submit" class="btn btn-sm btn-outline-success">
                                                    <i class="ti ti-circle-check me-1"></i> {{ __('ยืนยันใช้กำลังพลที่มีอยู่แล้ว') }}
                                                </button>
                                            </form>
                                        </details>
                                    @endif
                                @else
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-2" disabled>{{ __('รอลูกค้าลงนาม') }}</button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column (4 cols): Sticky Action Panel + Workflow Timeline --}}
        <div class="col-lg-4">
            <div class="mkt-sticky-rail">
                <div class="card mkt-card border-primary mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-bolt me-1 text-primary"></i> {{ __('การดำเนินการขั้นถัดไป') }}
                        </h6>
                    </div>
                    <div class="card-body d-grid gap-2">
                        {{-- Step 1: Draft or Returned (NEVER skip H-MK after rejection; NEVER show submit button to CEO or H-MK-only after rejection) --}}
                        @if (in_array($execStatus, ['draft', 'mk_manager_rejected', 'executive_rejected', 'rejected'], true) && $signStatus !== 'signed')
                            @if (!$canMarketing)
                                <div class="alert alert-info py-2 small mb-0">
                                    {{ $isReturnedStatus
                                        ? __('เอกสารถูกส่งกลับให้ฝ่ายการตลาดแก้ไข รอฝ่ายการตลาดแก้ไขและส่งผ่านหัวหน้าฝ่ายการตลาดใหม่')
                                        : __('อยู่ระหว่างฝ่ายการตลาดจัดทำร่างสัญญาจ้าง') }}
                                </div>
                            @elseif ($isReturnedStatus && $isMkMgrOnly)
                                <div class="alert alert-info py-2 small mb-0">
                                    {{ __('เอกสารถูกส่งกลับให้เจ้าหน้าที่การตลาดแก้ไข รอเจ้าหน้าที่การตลาดแก้ไขและส่งกลับมาตรวจสอบใหม่') }}
                                </div>
                            @else
                                @if ($canEditContract)
                                    <a href="{{ route('security-employment-contract.edit', encrypt($contract->id)) }}" class="btn btn-outline-warning w-100">
                                        <i class="ti ti-edit me-1"></i> {{ __('แก้ไขรายละเอียดสัญญา') }}
                                    </a>
                                @endif
                                @if (!$isReturnedStatus && $isMkMgr)
                                    <p class="small text-muted mb-1">{{ __('บัญชีของคุณมีสิทธิ์หัวหน้าฝ่ายการตลาด สามารถยืนยันตรวจสอบและส่งต่อผู้บริหารอนุมัติได้ทันที') }}</p>
                                    <button type="button"
                                        class="btn btn-primary w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ctWorkflowActionModal"
                                        data-action="{{ route('marketing.workflow.contract.submit-mk-manager', $contract->id) }}"
                                        data-title="{{ __('ยืนยันตรวจสอบและส่งผู้บริหารอนุมัติ') }}"
                                        data-desc="{{ __('ระบบจะบันทึกผลการตรวจสอบของหัวหน้าฝ่ายการตลาดและส่งต่อสัญญาจ้างให้ผู้บริหารพิจารณาอนุมัติทันที') }}"
                                        data-direct-exec="1"
                                        data-confirm-label="{{ __('ยืนยันส่งผู้บริหารอนุมัติ') }}"
                                        data-confirm-class="btn-primary">
                                        <i class="ti ti-circle-check me-1"></i> {{ __('ยืนยันตรวจสอบและส่งผู้บริหารอนุมัติทันที') }}
                                    </button>
                                @else
                                    <p class="small text-muted mb-1">{{ __('ตรวจสอบร่างสัญญาเรียบร้อยแล้ว กดส่งให้หัวหน้าฝ่ายการตลาดตรวจสอบก่อนส่งผู้บริหาร') }}</p>
                                    <button type="button"
                                        class="btn btn-primary w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ctWorkflowActionModal"
                                        data-action="{{ route('marketing.workflow.contract.submit-mk-manager', $contract->id) }}"
                                        data-title="{{ __('ยืนยันส่งหัวหน้าฝ่ายการตลาดตรวจสอบ') }}"
                                        data-desc="{{ __('เมื่อส่งแล้วสัญญาจะถูกล็อกไม่ให้แก้ไขจนกว่าหัวหน้าฝ่ายการตลาดหรือผู้บริหารจะพิจารณา') }}"
                                        data-note-field="note"
                                        data-note-required="0"
                                        data-note-placeholder="{{ __('หมายเหตุถึงหัวหน้าฝ่ายการตลาด (ไม่บังคับ)') }}"
                                        data-confirm-label="{{ __('ยืนยันส่งตรวจสอบ') }}"
                                        data-confirm-class="btn-primary">
                                        <i class="ti ti-send me-1"></i> {{ $isReturnedStatus ? __('ส่งสัญญาให้หัวหน้าการตลาดตรวจสอบอีกครั้ง') : __('ส่งสัญญาให้หัวหน้าการตลาดตรวจสอบ') }}
                                    </button>
                                @endif
                            @endif
                        @endif

                        {{-- Step 2: Pending Marketing Manager --}}
                        @if ($execStatus === 'pending_mk_manager')
                            @if ($isMkMgr)
                                <h6 class="fw-bold small text-dark mb-1">{{ __('การตรวจสอบของหัวหน้าฝ่ายการตลาด') }}</h6>
                                @include('marketing.partials.approver-signature-notice')
                                <button type="button"
                                    class="btn btn-success w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ctWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.contract.mk-manager-review', $contract->id) }}"
                                    data-title="{{ __('ยืนยันอนุมัติและส่งต่อผู้บริหาร') }}"
                                    data-desc="{{ __('ยืนยันว่าสัญญาจ้างถูกต้องครบถ้วนและส่งต่อให้ผู้บริหารพิจารณาอนุมัติ') }}"
                                    data-decision="approve"
                                    data-note-field="mk_manager_note"
                                    data-note-required="0"
                                    data-note-placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}"
                                    data-confirm-label="{{ __('อนุมัติและส่งต่อผู้บริหาร') }}"
                                    data-confirm-class="btn-success">
                                    <i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติ — ส่งต่อผู้บริหารอนุมัติ') }}
                                </button>
                                <button type="button"
                                    class="btn btn-outline-danger w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ctWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.contract.mk-manager-review', $contract->id) }}"
                                    data-title="{{ __('ส่งกลับสัญญาให้แก้ไข') }}"
                                    data-desc="{{ __('กรุณาระบุรายละเอียดจุดที่ต้องแก้ไข เพื่อแจ้งเจ้าหน้าที่ฝ่ายการตลาด') }}"
                                    data-decision="reject"
                                    data-note-field="mk_manager_note"
                                    data-note-required="1"
                                    data-note-placeholder="{{ __('ระบุจุดที่ต้องแก้ไข *') }}"
                                    data-confirm-label="{{ __('ยืนยันส่งกลับแก้ไข') }}"
                                    data-confirm-class="btn-danger">
                                    <i class="ti ti-arrow-back-up me-1"></i> {{ __('ส่งกลับแก้ไข') }}
                                </button>
                            @else
                                <div class="alert alert-info py-2 small mb-0">{{ __('อยู่ระหว่างรอหัวหน้าฝ่ายการตลาดตรวจสอบความถูกต้อง') }}</div>
                            @endif
                        @endif

                        {{-- Step 3: Pending Executive --}}
                        @if ($execStatus === 'pending_executive')
                            @if ($isExec)
                                <h6 class="fw-bold small text-dark mb-1">{{ __('การพิจารณาของผู้บริหาร') }}</h6>
                                @include('marketing.partials.approver-signature-notice')
                                <button type="button"
                                    class="btn btn-success w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ctWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.contract.executive-review', $contract->id) }}"
                                    data-title="{{ __('ยืนยันอนุมัติสัญญาจ้าง') }}"
                                    data-desc="{{ __('ยืนยันอนุมัติสัญญาจ้างฉบับนี้และแจ้งฝ่ายการตลาดเพื่อดำเนินการส่งลูกค้าลงนาม') }}"
                                    data-decision="approve"
                                    data-note-field="executive_note"
                                    data-note-required="0"
                                    data-note-placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}"
                                    data-confirm-label="{{ __('ยืนยันอนุมัติสัญญา') }}"
                                    data-confirm-class="btn-success">
                                    <i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติสัญญาจ้าง') }}
                                </button>
                                <button type="button"
                                    class="btn btn-outline-danger w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ctWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.contract.executive-review', $contract->id) }}"
                                    data-title="{{ __('ส่งกลับสัญญาให้ฝ่ายการตลาดแก้ไข') }}"
                                    data-desc="{{ __('กรุณาระบุเหตุผลหรือจุดที่ต้องแก้ไข ระบบจะส่งกลับให้ฝ่ายการตลาดและแจ้งหัวหน้าฝ่ายการตลาดทราบ') }}"
                                    data-decision="reject"
                                    data-note-field="executive_note"
                                    data-note-required="1"
                                    data-note-placeholder="{{ __('ระบุหมายเหตุส่งกลับแก้ไข *') }}"
                                    data-confirm-label="{{ __('ยืนยันส่งกลับแก้ไข') }}"
                                    data-confirm-class="btn-danger">
                                    <i class="ti ti-arrow-back-up me-1"></i> {{ __('ส่งกลับแก้ไข') }}
                                </button>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">{{ __('อยู่ระหว่างรอผู้บริหารพิจารณาอนุมัติสัญญา') }}</div>
                            @endif
                        @endif

                        {{-- Step 4 & 5: Approved -> Send to Client, then Confirm Signed (MK ONLY, NEVER CEO) --}}
                        @if ($execStatus === 'approved' && $signStatus !== 'signed')
                            @if ($canMarketing)
                                @if (in_array($signStatus, ['pending', 'revision_requested'], true))
                                    <button type="button"
                                        class="btn btn-primary w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ctWorkflowActionModal"
                                        data-action="{{ route('marketing.workflow.contract.send-to-client', $contract->id) }}"
                                        data-title="{{ __('ยืนยันบันทึกส่งสัญญาให้ลูกค้า') }}"
                                        data-desc="{{ __('บันทึกสถานะว่าส่งเอกสารสัญญาให้ลูกค้าพิจารณาลงนามแล้ว') }}"
                                        data-confirm-label="{{ __('ยืนยันส่งสัญญาให้ลูกค้า') }}"
                                        data-confirm-class="btn-primary">
                                        <i class="ti ti-mail-forward me-1"></i> {{ __('บันทึกส่งสัญญาให้ลูกค้า') }}
                                    </button>
                                @endif

                                <button type="button"
                                    class="btn btn-success w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ctWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.contract.customer-sign', $contract->id) }}"
                                    data-title="{{ __('ยืนยันลูกค้าลงนามสัญญาแล้ว') }}"
                                    data-desc="{{ __('เมื่อยืนยันแล้วระบบจะเปลี่ยนสถานะสัญญาเป็นลงนามแล้วและแจ้งเตือนฝ่ายการเงิน + ฝ่ายปฏิบัติการ') }}"
                                    data-decision="signed"
                                    data-show-file="1"
                                    data-file-required="{{ $contract->hasUploadedSignedFile() ? '0' : '1' }}"
                                    data-confirm-label="{{ __('ยืนยันลูกค้าลงนามแล้ว') }}"
                                    data-confirm-class="btn-success">
                                    <i class="ti ti-signature me-1"></i> {{ __('ยืนยันลูกค้าลงนามสัญญาแล้ว') }}
                                </button>

                                <button type="button"
                                    class="btn btn-outline-warning w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#ctWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.contract.customer-sign', $contract->id) }}"
                                    data-title="{{ __('บันทึกกรณีลูกค้าขอแก้ไขสัญญา') }}"
                                    data-desc="{{ __('ระบุเงื่อนไขหรือข้อความที่ลูกค้าขอแก้ไข ระบบจะปลดล็อกสัญญาเป็นฉบับร่างเพื่อแก้ไขและส่งอนุมัติใหม่') }}"
                                    data-decision="revision_requested"
                                    data-note-field="customer_revision_note"
                                    data-note-required="1"
                                    data-note-placeholder="{{ __('ระบุเงื่อนไขหรือข้อความที่ลูกค้าขอแก้ไข *') }}"
                                    data-confirm-label="{{ __('บันทึกคำขอแก้ไขและส่งกลับร่าง') }}"
                                    data-confirm-class="btn-warning">
                                    <i class="ti ti-edit me-1"></i> {{ __('กรณีลูกค้าขอแก้ไขสัญญา') }}
                                </button>
                            @else
                                <div class="alert alert-success py-2 small mb-0">
                                    {{ __('อนุมัติสัญญาจ้างแล้ว อยู่ระหว่างฝ่ายการตลาดดำเนินการส่งสัญญาให้ลูกค้าลงนาม') }}
                                </div>
                            @endif
                        @endif

                        {{-- Step 6: Signed --}}
                        @if ($signStatus === 'signed')
                            <div class="mkt-done-banner">
                                <i class="ti ti-circle-check me-1"></i> {{ __('ลูกค้าลงนามสัญญาเรียบร้อยแล้ว สามารถดำเนินการส่งมอบงานให้ฝ่ายการเงินและแผนกการคลังได้ทันที') }}
                            </div>
                        @endif
                    </div>
                </div>

                @include('marketing.partials.workflow-timeline', ['subjectType' => 'contract', 'subjectId' => $contract->id])
            </div>
        </div>
    </div>
    </div>

    {{-- CMK-14: Bootstrap 5 Confirmation Modal for Contract Workflow Actions --}}
    <div class="modal fade" id="ctWorkflowActionModal" tabindex="-1" aria-labelledby="ctWorkflowActionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="ctWorkflowActionForm" action="" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="decision" id="ctModalDecision" value="" disabled>
                    <input type="hidden" name="direct_to_executive" id="ctModalDirectExec" value="1" disabled>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="ctWorkflowActionModalLabel">{{ __('ยืนยันการดำเนินการ') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3" id="ctModalDesc"></p>
                        <div class="mb-3 d-none" id="ctModalNoteWrap">
                            <label for="ctModalNoteInput" class="form-label small fw-semibold" id="ctModalNoteLabel">{{ __('หมายเหตุ') }}</label>
                            <textarea id="ctModalNoteInput" rows="3" class="form-control form-control-sm" placeholder=""></textarea>
                        </div>
                        <div class="mb-2 d-none" id="ctModalFileWrap">
                            <label for="ctModalFileInput" class="form-label small fw-semibold">{{ __('ไฟล์สัญญาที่ลูกค้าลงนามแล้ว') }} <span class="text-danger" id="ctModalFileRequired">*</span></label>
                            <input type="file" name="signed_attachment" id="ctModalFileInput" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" disabled>
                            <div class="form-text" id="ctModalFileHint"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="ctModalConfirmBtn">{{ __('ยืนยัน') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        (function () {
            var modalEl = document.getElementById('ctWorkflowActionModal');
            if (!modalEl) return;
            var signedFile = document.getElementById('ctModalFileInput');
            signedFile.addEventListener('invalid', function () {
                signedFile.setCustomValidity(@json(__('กรุณาแนบไฟล์สัญญาที่ลูกค้าลงนามแล้ว')));
            });
            signedFile.addEventListener('change', function () {
                signedFile.setCustomValidity('');
            });
            modalEl.addEventListener('show.bs.modal', function (event) {
                var btn = event.relatedTarget;
                if (!btn) return;

                var form = document.getElementById('ctWorkflowActionForm');
                var titleEl = document.getElementById('ctWorkflowActionModalLabel');
                var descEl = document.getElementById('ctModalDesc');
                var decisionEl = document.getElementById('ctModalDecision');
                var directExecEl = document.getElementById('ctModalDirectExec');
                var noteWrap = document.getElementById('ctModalNoteWrap');
                var noteLabel = document.getElementById('ctModalNoteLabel');
                var noteInput = document.getElementById('ctModalNoteInput');
                var fileWrap = document.getElementById('ctModalFileWrap');
                var fileInput = document.getElementById('ctModalFileInput');
                var confirmBtn = document.getElementById('ctModalConfirmBtn');

                form.action = btn.getAttribute('data-action') || '';
                titleEl.textContent = btn.getAttribute('data-title') || '{{ __('ยืนยันการดำเนินการ') }}';
                descEl.textContent = btn.getAttribute('data-desc') || '';

                var decision = btn.getAttribute('data-decision');
                if (decision) {
                    decisionEl.value = decision;
                    decisionEl.disabled = false;
                } else {
                    decisionEl.value = '';
                    decisionEl.disabled = true;
                }

                directExecEl.disabled = btn.getAttribute('data-direct-exec') !== '1';

                var noteField = btn.getAttribute('data-note-field');
                var noteRequired = btn.getAttribute('data-note-required') === '1';
                if (noteField) {
                    noteWrap.classList.remove('d-none');
                    noteInput.name = noteField;
                    noteInput.disabled = false;
                    noteInput.required = noteRequired;
                    noteInput.value = '';
                    noteInput.placeholder = btn.getAttribute('data-note-placeholder') || '';
                    noteLabel.textContent = noteRequired ? '{{ __('หมายเหตุ / เหตุผล *') }}' : '{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}';
                } else {
                    noteWrap.classList.add('d-none');
                    noteInput.removeAttribute('name');
                    noteInput.disabled = true;
                    noteInput.required = false;
                    noteInput.value = '';
                }

                if (btn.getAttribute('data-show-file') === '1') {
                    fileWrap.classList.remove('d-none');
                    fileInput.disabled = false;
                    fileInput.value = '';
                    var fileRequired = btn.getAttribute('data-file-required') === '1';
                    fileInput.required = fileRequired;
                    document.getElementById('ctModalFileRequired').classList.toggle('d-none', !fileRequired);
                    document.getElementById('ctModalFileHint').textContent = fileRequired
                        ? @json(__('ต้องแนบไฟล์ PDF, JPG หรือ PNG ไม่เกิน 10 MB'))
                        : @json(__('มีไฟล์ที่ลงนามแล้วในระบบ แนบใหม่ได้ถ้าต้องการเปลี่ยน'));
                } else {
                    fileWrap.classList.add('d-none');
                    fileInput.disabled = true;
                    fileInput.required = false;
                    fileInput.value = '';
                }

                fileInput.setCustomValidity('');

                confirmBtn.textContent = btn.getAttribute('data-confirm-label') || '{{ __('ยืนยัน') }}';
                confirmBtn.className = 'btn btn-sm ' + (btn.getAttribute('data-confirm-class') || 'btn-primary');
            });
        })();
    </script>
    @endpush
    @include('marketing.partials.reference-preview-modal')
    @include('marketing.partials.confirm-submit-modal')
@endsection
