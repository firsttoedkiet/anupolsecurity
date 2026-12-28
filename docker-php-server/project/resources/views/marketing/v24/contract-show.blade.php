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
        $execStatusMap = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'pending' => [__('รอดำเนินการ'), 'mkt-pill-warning'],
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
            'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'mkt-pill-success'],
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
        $isMkMgr = \App\Services\Marketing\MarketingWorkflowLogService::isMarketingManager(auth()->user());
        $isExec = \App\Services\Marketing\MarketingWorkflowLogService::isExecutive(auth()->user());
        $stepNum = match (true) {
            $signStatus === 'signed' => 6,
            $signStatus === 'sent_to_client' => 5,
            $execStatus === 'approved' => 4,
            $execStatus === 'pending_executive' => 3,
            $execStatus === 'pending_mk_manager' => 2,
            default => 1,
        };
        $ctRejected = in_array($execStatus, ['mk_manager_rejected', 'rejected'], true) || $signStatus === 'revision_requested';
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
                        <small class="text-muted">{{ $contract->employer_company_name ?: '-' }} | {{ $contract->contract_start_date?->format('d/m/Y') }} – {{ $contract->contract_end_date?->format('d/m/Y') }}</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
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
                        <div class="alert alert-{{ $execStatus === 'rejected' ? 'danger' : 'info' }} py-2 mb-3 small">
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
                                        <a href="{{ route('marketing.v24.quotation.show', $contract->quotation->id) }}" class="btn btn-xs btn-outline-primary">
                                            {{ $contract->quotation->quotation_prefix_id }}
                                        </a>
                                    @endif
                                    @if ($linkedSurvey)
                                        <a href="{{ route('marketing.v24.survey.show', $linkedSurvey->id) }}" class="btn btn-xs btn-outline-secondary">
                                            {{ $linkedSurvey->survey_no ?: ('SUR-' . $linkedSurvey->id) }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-md-4"><span class="text-muted">{{ __('กำลังพล') }}:</span> <strong>{{ $linkedSurvey?->guard_headcount ?: (($contract->head_count ?? 0) + ($contract->guard_count ?? 0)) }} {{ __('นาย') }}</strong></div>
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

                    <div class="mkt-doc-section">
                        <div class="mkt-doc-heading"><i class="ti ti-receipt-2"></i> {{ __('สรุปอัตราค่าบริการตามสัญญา') }}</div>
                        <div class="border rounded p-3 bg-light bg-opacity-50">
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
                </div>
            </div>

            {{-- Post-Signing 2-Way Handoff Cards (Finance & Warehouse) --}}
            @php
                $isSigned = $signStatus === 'signed';
                $billingSent = !empty($billingHandoffDone);
                $uType = strtolower(trim((string) (auth()->user()->type ?? '')));
                $isOpOrAdmin = in_array($uType, ['operations', 'manager', 'owner', 'super admin'], true);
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
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($billingSent ? 'is-done' : '') }}">
                                <span class="mkt-pill mkt-pill-primary align-self-start mb-2">{{ __('การตลาด → ฝ่ายการเงิน') }}</span>
                                <h6 class="fw-bold mb-1">{{ __('ส่งข้อมูลสัญญาทำใบวางบิล') }}</h6>
                                <p class="small text-muted mb-3">
                                    @if ($billingSent)
                                        {{ __('ส่งข้อมูลสัญญาและแจ้งเตือนฝ่ายการเงินเรียบร้อยแล้ว') }}
                                    @elseif (!$isSigned)
                                        {{ __('เปิดใช้งานเมื่อลูกค้าลงนามสัญญาเรียบร้อย') }}
                                    @else
                                        {{ __('ส่งเอกสารสัญญาและแจ้งเตือนฝ่ายการเงินเพื่อจัดทำใบวางบิล') }}
                                    @endif
                                </p>
                                @if ($isSigned)
                                    @if ($billingSent)
                                        <span class="mkt-pill mkt-pill-success justify-content-center py-2 mt-auto w-100">
                                            <i class="ti ti-circle-check"></i> {{ __('ส่งข้อมูลให้ฝ่ายการเงินแล้ว') }}
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('marketing.workflow.contract.handoff-billing', $contract->id) }}" class="mt-auto">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                                <i class="ti ti-send me-1"></i> {{ __('ส่งข้อมูลสัญญาให้ฝ่ายการเงิน') }}
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-auto w-100" disabled>{{ __('รอลูกค้าลงนาม') }}</button>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($linkedEqu ? 'is-done' : '') }}">
                                <span class="mkt-pill mkt-pill-warning align-self-start mb-2">{{ __('ปฏิบัติการ → แผนกการคลัง') }}</span>
                                <h6 class="fw-bold mb-1">{{ __('ใบเบิกอุปกรณ์เปิดหน่วยงาน') }}</h6>
                                <p class="small text-muted mb-3">
                                    @if ($linkedEqu)
                                        {{ __('ส่งใบเบิกเลขที่') }} <strong>{{ $linkedEqu->requisition_no }}</strong> {{ __('ให้แผนกการคลังแล้ว') }}
                                    @elseif (!$isSigned)
                                        {{ __('เปิดใช้งานเมื่อลูกค้าลงนามสัญญาเรียบร้อย') }}
                                    @else
                                        {{ __('ฝ่ายปฏิบัติการเลือกอุปกรณ์จากคลังเพื่อส่งเบิกเตรียมเปิดหน่วยงาน') }}
                                    @endif
                                </p>
                                @if ($isSigned && $isOpOrAdmin)
                                    @if ($linkedEqu)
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
                                @elseif ($isSigned)
                                    <span class="mkt-pill {{ $linkedEqu ? 'mkt-pill-success' : 'mkt-pill-muted' }} justify-content-center py-2 mt-auto w-100">
                                        {{ $linkedEqu ? __('ส่งใบเบิกแล้ว') . ' (' . $linkedEqu->requisition_no . ')' : __('รอฝ่ายปฏิบัติการดำเนินการ') }}
                                    </span>
                                @else
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-auto w-100" disabled>{{ __('รอลูกค้าลงนาม') }}</button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- OP-Only Optional Manpower Readiness Strip (Create PR with Auto-fill OR Confirm Existing Reserve Staff) --}}
                    @if ($isOpOrAdmin)
                        @php
                            $manpowerReady = !empty($manpowerInternalReady);
                            $guardNeed = $linkedSurvey?->guard_headcount ?: (($contract->head_count ?? 0) + ($contract->guard_count ?? 0));
                        @endphp
                        <div class="mt-3 pt-3 border-top">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : (($linkedPr || $manpowerReady) ? 'is-done' : '') }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <span class="mkt-pill mkt-pill-info mb-1">{{ __('เฉพาะฝ่ายปฏิบัติการ · การจัดเตรียมกำลังพล') }}</span>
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
                                            <form method="POST" action="{{ route('marketing.workflow.contract.manpower-internal-ready', $contract->id) }}" class="mt-2 pt-2 border-top d-flex flex-wrap gap-2">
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
                    <div class="card-body">
                        {{-- Step 1: Draft or Returned --}}
                        @if (in_array($execStatus, ['draft', 'mk_manager_rejected', 'rejected'], true) && $signStatus !== 'signed')
                            @if ($isMkMgr)
                                <p class="small text-muted mb-3">{{ __('บัญชีของคุณมีสิทธิ์หัวหน้าฝ่ายการตลาด สามารถยืนยันตรวจสอบและส่งต่อผู้บริหารอนุมัติได้ทันทีใน 1 คลิก') }}</p>
                                <form method="POST" action="{{ route('marketing.workflow.contract.submit-mk-manager', $contract->id) }}">
                                    @csrf
                                    <input type="hidden" name="direct_to_executive" value="1">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="ti ti-circle-check me-1"></i> {{ __('ยืนยันตรวจสอบและส่งผู้บริหารอนุมัติทันที') }}
                                    </button>
                                </form>
                            @else
                                <p class="small text-muted mb-3">{{ __('ตรวจสอบร่างสัญญาเรียบร้อยแล้ว กดส่งให้หัวหน้าฝ่ายการตลาดตรวจสอบก่อนส่งผู้บริหาร') }}</p>
                                <form method="POST" action="{{ route('marketing.workflow.contract.submit-mk-manager', $contract->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="ti ti-send me-1"></i> {{ in_array($execStatus, ['mk_manager_rejected', 'rejected'], true) ? __('ส่งสัญญาให้หัวหน้าการตลาดตรวจสอบอีกครั้ง') : __('ส่งสัญญาให้หัวหน้าการตลาดตรวจสอบ') }}
                                    </button>
                                </form>
                            @endif
                        @endif

                        {{-- Step 2: Pending Marketing Manager --}}
                        @if ($execStatus === 'pending_mk_manager')
                            @if ($isMkMgr)
                                <h6 class="fw-bold small text-dark mb-2">{{ __('การตรวจสอบของหัวหน้าฝ่ายการตลาด') }}</h6>
                                <form method="POST" action="{{ route('marketing.workflow.contract.mk-manager-review', $contract->id) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <input type="text" name="mk_manager_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                    <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ') }}</button>
                                </form>
                                <details class="mkt-reject-disclosure">
                                    <summary><i class="ti ti-arrow-back-up"></i> {{ __('ไม่ถูกต้อง — ส่งกลับการตลาดแก้ไข') }}</summary>
                                    <form method="POST" action="{{ route('marketing.workflow.contract.mk-manager-review', $contract->id) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <textarea name="mk_manager_note" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุจุดที่ต้องแก้ไข *') }}" required></textarea>
                                        <button type="submit" class="btn btn-sm btn-danger w-100">{{ __('ยืนยันส่งกลับแก้ไข') }}</button>
                                    </form>
                                </details>
                            @else
                                <div class="alert alert-info py-2 small mb-0">{{ __('อยู่ระหว่างรอหัวหน้าฝ่ายการตลาดตรวจสอบความถูกต้อง') }}</div>
                            @endif
                        @endif

                        {{-- Step 3: Pending Executive --}}
                        @if ($execStatus === 'pending_executive')
                            @if ($isExec)
                                <h6 class="fw-bold small text-dark mb-2">{{ __('การพิจารณาของผู้บริหาร') }}</h6>
                                <form method="POST" action="{{ route('marketing.workflow.contract.executive-review', $contract->id) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <input type="text" name="executive_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                    <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติสัญญาจ้าง') }}</button>
                                </form>
                                <details class="mkt-reject-disclosure">
                                    <summary><i class="ti ti-arrow-back-up"></i> {{ __('ส่งกลับเพื่อแก้ไข') }}</summary>
                                    <form method="POST" action="{{ route('marketing.workflow.contract.executive-review', $contract->id) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <textarea name="executive_note" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุหมายเหตุส่งกลับแก้ไข *') }}" required></textarea>
                                        <button type="submit" class="btn btn-sm btn-danger w-100">{{ __('ยืนยันส่งกลับแก้ไข') }}</button>
                                    </form>
                                </details>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">{{ __('อยู่ระหว่างรอผู้บริหารพิจารณาอนุมัติสัญญา') }}</div>
                            @endif
                        @endif

                        {{-- Step 4 & 5: Approved -> Send to Client, then Confirm Signed --}}
                        @if ($execStatus === 'approved' && $signStatus !== 'signed')
                            @if ($signStatus === 'pending')
                                <div class="mkt-section-box-muted mb-3">
                                    <div class="small fw-bold text-dark mb-1">{{ __('ขั้นตอนถัดไป: ส่งสัญญาให้ลูกค้า') }}</div>
                                    <div class="small text-muted mb-2">{{ __('บันทึกเมื่อส่งเอกสารสัญญาให้ลูกค้าพิจารณาลงนามแล้ว') }}</div>
                                    <form method="POST" action="{{ route('marketing.workflow.contract.send-to-client', $contract->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary w-100"><i class="ti ti-mail-forward me-1"></i> {{ __('บันทึกส่งสัญญาให้ลูกค้า') }}</button>
                                    </form>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('marketing.workflow.contract.customer-sign', $contract->id) }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="decision" value="signed">
                                <label class="form-label small fw-semibold">{{ __('บันทึกเมื่อลูกค้าลงนามแล้ว') }}</label>
                                <input type="file" name="signed_attachment" class="form-control form-control-sm mb-2" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="small text-muted mb-2">{{ __('แนบไฟล์สัญญาที่มีลายเซ็นลูกค้า (PDF หรือรูปภาพ — ไม่บังคับ)') }}</div>
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-signature me-1"></i> {{ __('ยืนยันลูกค้าลงนามสัญญาแล้ว') }}</button>
                            </form>

                            <details class="mkt-reject-disclosure is-warning">
                                <summary><i class="ti ti-edit"></i> {{ __('กรณีลูกค้าขอแก้ไขสัญญา') }}</summary>
                                <form method="POST" action="{{ route('marketing.workflow.contract.customer-sign', $contract->id) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="revision_requested">
                                    <textarea name="customer_revision_note" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุเงื่อนไขหรือข้อความที่ลูกค้าขอแก้ไข *') }}" required></textarea>
                                    <button type="submit" class="btn btn-sm btn-warning w-100">{{ __('บันทึกคำขอแก้ไขและส่งกลับร่าง') }}</button>
                                </form>
                            </details>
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
@endsection
