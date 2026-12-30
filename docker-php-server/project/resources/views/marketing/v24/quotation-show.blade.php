@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบเสนอราคา') }} — {{ $quotation->quotation_prefix_id }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานระหว่างแผนก') }}</a></li>
        <li class="breadcrumb-item active">{{ $quotation->quotation_prefix_id }}</li>
    </ul>
@endsection
@section('content')
    @php
        $appStatus = $quotation->approval_status ?: 'draft';
        $custStatus = $quotation->customer_status ?: 'pending';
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
        $isReturnedStatus = in_array($appStatus, ['mk_manager_rejected', 'executive_rejected', 'rejected', 'revision_requested'], true);
        $canEditQuotation = !$linkedContract
            && !$isCeoOnly
            && in_array($appStatus, ['draft', 'mk_manager_rejected', 'executive_rejected', 'rejected', 'revision_requested'], true);

        $appMap = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
            'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'mkt-pill-success'],
            'executive_rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'revision_requested' => [__('ส่งกลับแก้ไข'), 'mkt-pill-danger'],
        ];
        [$appLbl, $appPill] = $appMap[$appStatus] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];

        $qtStep = match (true) {
            !empty($linkedContract) => 5,
            $appStatus === 'approved' => 4,
            $appStatus === 'pending_executive' => 3,
            $appStatus === 'pending_mk_manager' => 2,
            default => 1,
        };
        $needsExecutive = $quotation->requiresExecutiveApproval();
        $approvalLimit = $quotation->approvalThresholdAmount();
        $withinLimit = $quotation->approvedWithinThreshold() || (!$needsExecutive && in_array($appStatus, ['draft', 'pending_mk_manager'], true));
        if ($quotation->approvedWithinThreshold()) {
            $appLbl = __('อนุมัติแล้ว (อยู่ในวงเงิน)');
        }
        $canEditRemarks = $appStatus === 'approved' ? ($isMkMgr || $isExec) : ($canMarketing && !in_array($appStatus, ['pending_mk_manager', 'pending_executive'], true));
        $showPrices = $u->canViewDocumentPrices();
        $qtRejected = $isReturnedStatus || $custStatus === 'rejected';
    @endphp

    <div class="mkt-page">
    {{-- 5-Step Quotation Lifecycle Stepper --}}
    <div class="card mkt-card mb-3">
        <div class="card-body py-3">
            <div class="mkt-stepper" style="--mkt-steps: 5;">
                @foreach ([1 => __('จัดทำใบเสนอราคา'), 2 => __('หัวหน้าการตลาดตรวจ'), 3 => __('ผู้บริหารอนุมัติ'), 4 => __('ลูกค้าพิจารณา'), 5 => __('จัดทำสัญญาจ้าง')] as $sIdx => $sLbl)
                    @php
                        $stepClass = $qtStep > $sIdx
                            ? 'is-done'
                            : ($qtStep === $sIdx
                                ? ($qtStep === 5 ? 'is-done' : ($qtRejected ? 'is-rejected' : 'is-current'))
                                : '');
                    @endphp
                    <div class="mkt-step-item {{ $stepClass }}">
                        <span class="mkt-step-num">
                            @if ($qtStep > $sIdx || ($qtStep === 5 && $sIdx === 5))
                                <i class="ti ti-check"></i>
                            @else
                                {{ $sIdx }}
                            @endif
                        </span>
                        <span>{{ $sLbl }}@if ($sIdx === 3 && $withinLimit)<br><small class="text-muted">{{ __('ข้ามขั้น (อยู่ในวงเงิน)') }}</small>@endif</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Column (8 cols): Cascaded Source Summary + Quotation Details --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-column gap-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                                    <i class="ti ti-file-text me-1 text-primary"></i>
                                    {{ __('ใบเสนอราคา') }} {{ $quotation->quotation_prefix_id }}
                                </h5>
                                <span class="mkt-pill mkt-pill-muted">{{ __('ครั้งที่') }} {{ $quotation->revision_no ?: 1 }}</span>
                                <span class="mkt-pill {{ $appPill }}">{{ $appLbl }}</span>
                                @if ($custStatus === 'accepted')
                                    <span class="mkt-pill mkt-pill-success">{{ __('ลูกค้ายอมรับแล้ว') }}</span>
                                @elseif ($custStatus === 'rejected')
                                    <span class="mkt-pill mkt-pill-danger">{{ __('ลูกค้าไม่ยอมรับ') }}</span>
                                @endif
                            </div>
                            <small class="text-muted">{{ $quotation->customer_name ?: '-' }} | {{ __('วันที่') }} {{ $quotation->quotation_date ?: '-' }}</small>
                        </div>
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <a href="{{ route('quotation.document', encrypt($quotation->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-printer me-1"></i> {{ __('พิมพ์') }}
                            </a>
                            <a href="{{ route('quotation.pdf', encrypt($quotation->id)) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-file-type-pdf me-1"></i> {{ __('PDF') }}
                            </a>
                            @if ($canEditRemarks)
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#qtRemarksModal">
                                    <i class="ti ti-notes me-1"></i> {{ __('แก้ไขหมายเหตุ') }}
                                </button>
                            @endif
                            @if ($canEditQuotation)
                                <a href="{{ route('quotation.edit', encrypt($quotation->id)) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-edit me-1"></i> {{ __('แก้ไขเอกสาร') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($showPrices && $approvalLimit > 0 && in_array($appStatus, ['draft', 'pending_mk_manager', 'pending_executive'], true))
                        <div class="alert alert-{{ $needsExecutive ? 'warning' : 'success' }} py-2 mb-3 small">
                            {{ $needsExecutive
                                ? __('ยอดรวม ฿:total เกินวงเงิน ฿:limit ต้องให้ผู้บริหารอนุมัติ', ['total' => number_format((float) $quotation->grand_total, 2), 'limit' => number_format($approvalLimit, 2)])
                                : __('ยอดรวม ฿:total ไม่เกินวงเงิน ฿:limit หัวหน้าฝ่ายการตลาดอนุมัติจบได้', ['total' => number_format((float) $quotation->grand_total, 2), 'limit' => number_format($approvalLimit, 2)]) }}
                        </div>
                    @endif
                    @if ($quotation->mk_manager_note)
                        <div class="alert alert-{{ $appStatus === 'mk_manager_rejected' ? 'danger' : 'info' }} py-2 mb-3 small">
                            <strong>{{ __('หมายเหตุหัวหน้าฝ่ายการตลาด') }}:</strong> {{ $quotation->mk_manager_note }}
                        </div>
                    @endif
                    @if ($quotation->executive_note)
                        <div class="alert alert-{{ in_array($appStatus, ['executive_rejected', 'rejected'], true) ? 'danger' : 'info' }} py-2 mb-3 small">
                            <strong>{{ __('หมายเหตุผู้บริหาร') }}:</strong> {{ $quotation->executive_note }}
                        </div>
                    @endif
                    @if ($quotation->customer_rejection_reason)
                        <div class="alert alert-warning py-2 mb-3 small">
                            <strong>{{ __('เหตุผลที่ลูกค้าไม่ยอมรับ') }}:</strong> {{ $quotation->customer_rejection_reason }}
                        </div>
                    @endif

                    {{-- Cascaded Source Panel --}}
                    @if ($quotation->siteSurvey)
                        <div class="mkt-section-box-muted mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <strong class="small" style="color: var(--mkt-navy);">
                                    <i class="ti ti-link me-1 text-primary"></i> {{ __('ข้อมูลอ้างอิงจากใบสำรวจหน้างาน') }}
                                </strong>
                                <a href="{{ route('marketing.v24.survey.show', $quotation->siteSurvey->id) }}" data-ref-preview="{{ route('marketing.v24.reference-preview', ['survey', $quotation->siteSurvey->id]) }}" class="btn btn-xs btn-outline-primary">
                                    {{ $quotation->siteSurvey->survey_no ?: ('SUR-' . $quotation->siteSurvey->id) }}
                                </a>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-md-4"><span class="text-muted">{{ __('กำลังพล') }}:</span> <strong>{{ $quotation->siteSurvey->guard_headcount ?: '-' }} {{ __('นาย') }}</strong></div>
                                <div class="col-md-4"><span class="text-muted">{{ __('กะ') }}:</span> <strong>{{ $quotation->siteSurvey->shift_info ?: '-' }}</strong></div>
                                <div class="col-md-4"><span class="text-muted">{{ __('จุดพิเศษ') }}:</span> {{ $quotation->siteSurvey->special_points ?: '-' }}</div>
                                <div class="col-12"><span class="text-muted">{{ __('อุปกรณ์เบื้องต้น') }}:</span> {{ $quotation->siteSurvey->equipment_notes ?: '-' }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="mkt-doc-section pt-0">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ลูกค้า / นิติบุคคล') }}</div>
                                <div class="mkt-kv-value">{{ $quotation->customer_name ?: '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ผู้ติดต่อ') }}</div>
                                <div class="mkt-kv-value">{{ $quotation->contact_person ?: '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ที่อยู่วางบิล') }}</div>
                                <div class="mkt-kv-value">{{ $quotation->office_address ?: '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('สถานที่ปฏิบัติงาน') }}</div>
                                <div class="mkt-kv-value">{{ $quotation->work_location ?: '-' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mkt-doc-section">
                        <div class="mkt-doc-heading"><i class="ti ti-list-details"></i> {{ $showPrices ? __('รายการอัตราค่าบริการ') : __('ตำแหน่งและจำนวนกำลังพล') }}</div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0 mkt-table-compact">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ตำแหน่ง') }}</th>
                                        <th class="text-center">{{ __('กะกลางวัน') }}</th>
                                        <th class="text-center">{{ __('กะกลางคืน') }}</th>
                                        <th class="text-center">{{ __('รวม (นาย)') }}</th>
                                        @if ($showPrices)
                                        <th class="text-end">{{ __('ราคา/คน') }}</th>
                                        <th class="text-end">{{ __('รวมต่อเดือน') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($quotation->items as $it)
                                        <tr>
                                            <td class="fw-medium">{{ $it->position }}</td>
                                            <td class="text-center">{{ $it->day_shift_count }}</td>
                                            <td class="text-center">{{ $it->night_shift_count }}</td>
                                            <td class="text-center fw-bold">{{ $it->total_count }}</td>
                                            @if ($showPrices)
                                            <td class="text-end">{{ number_format((float) $it->price_per_person, 2) }}</td>
                                            <td class="text-end fw-bold">{{ number_format((float) $it->price_per_month, 2) }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if ($showPrices)
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="5" class="text-end text-muted">{{ __('รวมก่อนภาษีมูลค่าเพิ่ม') }}</td>
                                        <td class="text-end">{{ number_format((float) $quotation->total_amount, 2) }}</td>
                                    </tr>
                                    @if ($quotation->resolved_discount_amount > 0)
                                        <tr class="text-success">
                                            <td colspan="5" class="text-end">{{ __('ส่วนลดจากผู้บริหาร') }}{{ $quotation->discount_type === 'percent' ? ' ' . rtrim(rtrim(number_format((float) $quotation->discount_value, 2), '0'), '.') . '%' : '' }}</td>
                                            <td class="text-end">-{{ number_format($quotation->resolved_discount_amount, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="5" class="text-end text-muted">{{ __('ยอดหลังหักส่วนลด') }}</td>
                                            <td class="text-end">{{ number_format($quotation->net_subtotal, 2) }}</td>
                                        </tr>
                                    @endif
                                    @if ($quotation->vat_included)
                                        <tr>
                                            <td colspan="5" class="text-end text-muted">{{ __('ภาษีมูลค่าเพิ่ม') }} {{ $quotation->vat_percent_label }}</td>
                                            <td class="text-end">{{ number_format((float) $quotation->vat_amount, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr class="fw-bold">
                                        <td colspan="5" class="text-end">{{ __('ยอดรวมสุทธิต่อเดือน') }}</td>
                                        <td class="text-end text-primary fs-6">{{ number_format((float) $quotation->grand_total, 2) }} {{ __('บาท') }}</td>
                                    </tr>
                                </tfoot>
                                @endif
                            </table>
                        </div>
                        @if ($showPrices && $quotation->resolved_discount_amount > 0)
                            <p class="small text-muted mt-2 mb-0">
                                {{ __('ส่วนลดโดย') }} {{ $quotation->discountApprover?->name ?: '-' }}
                                {{ $quotation->discount_applied_at ? btDate($quotation->discount_applied_at, 'd/m/Y H:i') : '' }} · {{ $quotation->discount_reason }}
                            </p>
                        @endif
                    </div>

                    @if ($quotation->resolved_equipment_items->isNotEmpty())
                        <div class="mkt-doc-section">
                            <div class="mkt-doc-heading"><i class="ti ti-package"></i> {{ __('ตารางรายการอุปกรณ์ที่เกี่ยวข้อง') }}</div>
                            <div class="table-responsive">
                                @include('quotation.partials.equipment-table', [
                                    'quotation' => $quotation,
                                    'showPrices' => $showPrices,
                                    'showInternalCost' => $showPrices, 'showBanner' => false,
                                    'tableClass' => 'table table-bordered align-middle mb-0 mkt-table-compact',
                                ])
                            </div>
                            <p class="small text-muted mt-2 mb-0">{{ __('มูลค่าอุปกรณ์แสดงแยกตาราง ไม่รวมในยอดค่าบริการรายเดือน') }}{{ ($quotation->show_equipment_price_on_pdf ?? true) ? '' : ' · ' . __('ใบนี้ตั้งค่าซ่อนราคาอุปกรณ์บน PDF') }}</p>
                        </div>
                    @endif

                    @if ($showPrices && ($quotation->total_cost > 0 || $quotation->equipment_total_cost > 0))
                        <div class="mkt-doc-section">
                            <div class="mkt-doc-heading"><i class="ti ti-calculator"></i> {{ __('ต้นทุนภายในสำหรับผู้อนุมัติ') }}</div>
                            <div class="row g-3">
                                <div class="col-md-4"><div class="mkt-kv-label">{{ __('ต้นทุนกำลังพลต่อเดือน') }}</div><div class="mkt-kv-value">{{ number_format((float) $quotation->total_cost, 2) }}</div></div>
                                <div class="col-md-4"><div class="mkt-kv-label">{{ __('ต้นทุนอุปกรณ์รวม (ครั้งเดียว)') }}</div><div class="mkt-kv-value">{{ number_format($quotation->equipment_total_cost, 2) }}</div></div>
                                <div class="col-md-4"><div class="mkt-kv-label">{{ __('กำไรค่าบริการ') }}</div><div class="mkt-kv-value">{{ $quotation->profit_percent !== null ? number_format((float) $quotation->profit_percent, 2) . ' %' : __('ยังไม่ได้กรอกต้นทุนกำลังพล') }}</div></div>
                            </div>
                        </div>
                    @endif

                    @php $billingText = \App\Support\BillingCycleCatalog::summary($quotation->billing_cycle, $quotation->billing_day, $quotation->billing_condition); @endphp
                    @if ($billingText !== '' || $quotation->event_start_date || $quotation->operational_notes)
                        <div class="mkt-doc-section">
                            <div class="row g-3">
                                <div class="col-md-6"><div class="mkt-kv-label">{{ __('การวางบิล') }}</div><div class="mkt-kv-value">{{ $billingText ?: '-' }}</div></div>
                                <div class="col-md-6"><div class="mkt-kv-label">{{ __('ช่วงจัดงาน') }}</div><div class="mkt-kv-value">
                                    {{ $quotation->event_start_date ? btDate($quotation->event_start_date, 'd/m/Y') . ($quotation->event_end_date ? ' – ' . btDate($quotation->event_end_date, 'd/m/Y') : '') : '-' }}
                                    @if ($quotation->is_annual_event) <span class="mkt-pill mkt-pill-info">{{ __('งานประจำปี') }}</span> @endif
                                </div></div>
                                @if ($quotation->operational_notes)
                                    <div class="col-12"><div class="mkt-kv-label">{{ __('หมายเหตุการปฏิบัติงาน (ภายใน)') }}</div><div class="mkt-kv-value" style="white-space: pre-wrap;">{{ $quotation->operational_notes }}</div></div>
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
                        {{-- CMK-18: Customer Rejected -> MK Revise & Resubmit --}}
                        @if ($custStatus === 'rejected')
                            @if ($canMarketing)
                                @if ($quotation->needs_resurvey)
                                    @if ($pendingResurvey)
                                        <div class="alert alert-info py-2 small mb-0">
                                            {{ __('อยู่ระหว่างสำรวจหน้างานใหม่') }}:
                                            <a href="{{ route('marketing.v24.survey.show', $pendingResurvey->id) }}">{{ $pendingResurvey->survey_no ?: ('SUR-' . $pendingResurvey->id) }}</a>
                                        </div>
                                    @else
                                        <a href="{{ route('site-survey-info.create', ['quotation_id' => $quotation->id]) }}" class="btn btn-primary w-100">
                                            <i class="ti ti-map-pin me-1"></i> {{ __('จัดทำใบสำรวจหน้างานใหม่') }}
                                        </a>
                                    @endif
                                @endif
                                <p class="small text-muted mb-1">{{ __('ลูกค้าไม่ยอมรับข้อเสนอฉบับนี้ สามารถเปิดฉบับแก้ไขเพื่อปรับปรุงราคาหรือเงื่อนไขและส่งอนุมัติใหม่ได้') }}</p>
                                <button type="button"
                                    class="btn btn-warning w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.customer-response', $quotation->id) }}"
                                    data-title="{{ __('ยืนยันเปิดฉบับแก้ไขใบเสนอราคา') }}"
                                    data-desc="{{ __('ระบบจะเพิ่มเลขครั้งที่แก้ไข (ครั้งที่ :rev) และปลดล็อกเอกสารให้แก้ไข จากนั้นต้องส่งหัวหน้าการตลาดและผู้บริหารอนุมัติใหม่', ['rev' => ((int) ($quotation->revision_no ?: 1)) + 1]) }}"
                                    data-decision="revise"
                                    data-note-field="note"
                                    data-note-required="0"
                                    data-note-placeholder="{{ __('หมายเหตุการปรับปรุงเอกสาร (ไม่บังคับ)') }}"
                                    data-confirm-label="{{ __('เปิดฉบับแก้ไขและไปหน้าแก้ไข') }}"
                                    data-confirm-class="btn-warning">
                                    <i class="ti ti-file-diff me-1"></i> {{ __('ปรับปรุงใบเสนอราคาฉบับใหม่ (ครั้งที่ :rev)', ['rev' => ((int) ($quotation->revision_no ?: 1)) + 1]) }}
                                </button>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">
                                    {{ __('ลูกค้าไม่ยอมรับข้อเสนอ อยู่ระหว่างฝ่ายการตลาดปรับปรุงใบเสนอราคาฉบับใหม่') }}
                                </div>
                            @endif

                        {{-- State 1: Draft or Returned -> MK Submit to Marketing Manager (NEVER skip H-MK after rejection; NEVER show to CEO or H-MK-only after rejection) --}}
                        @elseif (in_array($appStatus, ['draft', 'mk_manager_rejected', 'executive_rejected', 'rejected', 'revision_requested'], true))
                            @if (!$canMarketing)
                                <div class="alert alert-info py-2 small mb-0">
                                    {{ $isReturnedStatus
                                        ? __('เอกสารถูกส่งกลับให้ฝ่ายการตลาดแก้ไข รอฝ่ายการตลาดแก้ไขและส่งผ่านหัวหน้าฝ่ายการตลาดใหม่')
                                        : __('อยู่ระหว่างฝ่ายการตลาดจัดทำใบเสนอราคา') }}
                                </div>
                            @elseif ($isReturnedStatus && $isMkMgrOnly)
                                <div class="alert alert-info py-2 small mb-0">
                                    {{ __('เอกสารถูกส่งกลับให้เจ้าหน้าที่การตลาดแก้ไข รอเจ้าหน้าที่การตลาดแก้ไขและส่งกลับมาตรวจสอบใหม่') }}
                                </div>
                            @elseif (!$isReturnedStatus && $isMkMgr)
                                <p class="small text-muted mb-1">{{ $needsExecutive ? __('บัญชีของคุณมีสิทธิ์หัวหน้าฝ่ายการตลาด สามารถยืนยันตรวจสอบและส่งต่อผู้บริหารอนุมัติได้ทันที') : __('บัญชีของคุณมีสิทธิ์หัวหน้าฝ่ายการตลาด และยอดนี้อยู่ในวงเงิน อนุมัติจบได้ทันที') }}</p>
                                <button type="button"
                                    class="btn btn-primary w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.submit-mk-manager', $quotation->id) }}"
                                    data-title="{{ $needsExecutive ? __('ยืนยันตรวจสอบและส่งผู้บริหารอนุมัติ') : __('ยืนยันอนุมัติใบเสนอราคา') }}"
                                    data-desc="{{ $needsExecutive ? __('ระบบจะบันทึกผลการตรวจสอบของหัวหน้าฝ่ายการตลาดและส่งต่อใบเสนอราคาให้ผู้บริหารพิจารณาอนุมัติทันที') : __('ยอดไม่เกินวงเงิน ใบเสนอราคาจะอนุมัติทันทีโดยไม่ต้องส่งผู้บริหาร') }}"
                                    data-direct-exec="1"
                                    data-confirm-label="{{ $needsExecutive ? __('ยืนยันส่งผู้บริหารอนุมัติ') : __('ยืนยันอนุมัติ') }}"
                                    data-confirm-class="btn-primary">
                                    <i class="ti ti-circle-check me-1"></i> {{ $needsExecutive ? __('ยืนยันตรวจสอบและส่งผู้บริหารอนุมัติทันที') : __('อนุมัติใบเสนอราคา (ภายในวงเงิน)') }}
                                </button>
                            @else
                                <p class="small text-muted mb-1">{{ __('ตรวจสอบรายละเอียดและอัตราค่าบริการเรียบร้อยแล้ว กดส่งให้หัวหน้าฝ่ายการตลาดตรวจสอบก่อนส่งผู้บริหาร') }}</p>
                                @if ($canEditQuotation && $isReturnedStatus)
                                    <a href="{{ route('quotation.edit', encrypt($quotation->id)) }}" class="btn btn-outline-primary w-100">
                                        <i class="ti ti-edit me-1"></i> {{ __('แก้ไขเอกสารใบเสนอราคา') }}
                                    </a>
                                @endif
                                <button type="button"
                                    class="btn btn-primary w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.submit-mk-manager', $quotation->id) }}"
                                    data-title="{{ __('ยืนยันส่งหัวหน้าฝ่ายการตลาดตรวจสอบ') }}"
                                    data-desc="{{ __('เมื่อส่งแล้วเอกสารจะถูกล็อกไม่ให้แก้ไขจนกว่าหัวหน้าฝ่ายการตลาดหรือผู้บริหารจะพิจารณา') }}"
                                    data-note-field="note"
                                    data-note-required="0"
                                    data-note-placeholder="{{ __('หมายเหตุถึงหัวหน้าฝ่ายการตลาด (ไม่บังคับ)') }}"
                                    data-confirm-label="{{ __('ยืนยันส่งตรวจสอบ') }}"
                                    data-confirm-class="btn-primary">
                                    <i class="ti ti-send me-1"></i> {{ $isReturnedStatus ? __('ส่งหัวหน้าการตลาดตรวจสอบอีกครั้ง') : __('ส่งหัวหน้าการตลาดตรวจสอบ') }}
                                </button>
                            @endif
                        @endif

                        {{-- State 1.5: Pending Marketing Manager -> Review & Forward to Executive or Return --}}
                        @if ($appStatus === 'pending_mk_manager')
                            @if ($isMkMgr)
                                <h6 class="fw-bold small text-dark mb-1">{{ __('การตรวจสอบของหัวหน้าฝ่ายการตลาด') }}</h6>
                                @include('marketing.partials.approver-signature-notice')
                                <button type="button"
                                    class="btn btn-success w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.mk-manager-review', $quotation->id) }}"
                                    data-title="{{ $needsExecutive ? __('ยืนยันอนุมัติและส่งต่อผู้บริหาร') : __('ยืนยันอนุมัติใบเสนอราคา') }}"
                                    data-desc="{{ $needsExecutive ? __('ยืนยันว่าใบเสนอราคาถูกต้องครบถ้วนและส่งต่อให้ผู้บริหารพิจารณาอนุมัติ') : __('ยอดไม่เกินวงเงิน ใบเสนอราคาจะอนุมัติทันทีโดยไม่ต้องส่งผู้บริหาร') }}"
                                    data-decision="approve"
                                    data-note-field="mk_manager_note"
                                    data-note-required="0"
                                    data-note-placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}"
                                    data-confirm-label="{{ $needsExecutive ? __('อนุมัติและส่งต่อผู้บริหาร') : __('ยืนยันอนุมัติ') }}"
                                    data-confirm-class="btn-success">
                                    <i class="ti ti-circle-check me-1"></i> {{ $needsExecutive ? __('อนุมัติ — ส่งต่อผู้บริหารอนุมัติ') : __('อนุมัติใบเสนอราคา (ภายในวงเงิน)') }}
                                </button>
                                <button type="button"
                                    class="btn btn-outline-danger w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.mk-manager-review', $quotation->id) }}"
                                    data-title="{{ __('ส่งกลับใบเสนอราคาให้แก้ไข') }}"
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
                                <div class="alert alert-info py-2 small mb-0">
                                    {{ __('อยู่ระหว่างรอหัวหน้าฝ่ายการตลาดตรวจสอบความถูกต้อง') }}
                                </div>
                            @endif
                        @endif

                        {{-- State 2: Pending Executive -> CEO/Owner Approve or Reject --}}
                        @if ($appStatus === 'pending_executive')
                            @if ($isExec)
                                <h6 class="fw-bold small text-dark mb-1">{{ __('การพิจารณาของผู้บริหาร') }}</h6>
                                @include('marketing.partials.approver-signature-notice')
                                <button type="button"
                                    class="btn btn-success w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.executive-review', $quotation->id) }}"
                                    data-title="{{ __('ยืนยันอนุมัติใบเสนอราคา') }}"
                                    data-desc="{{ __('ยืนยันอนุมัติใบเสนอราคาฉบับนี้และแจ้งฝ่ายการตลาดเพื่อนำเสนอลูกค้า') }}"
                                    data-decision="approve"
                                    data-note-field="executive_note"
                                    data-note-required="0"
                                    data-note-placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}"
                                    data-confirm-label="{{ __('ยืนยันอนุมัติ') }}"
                                    data-confirm-class="btn-success">
                                    <i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติใบเสนอราคา') }}
                                </button>
                                <button type="button"
                                    class="btn btn-outline-danger w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#qtWorkflowActionModal"
                                    data-action="{{ route('marketing.workflow.quotation.executive-review', $quotation->id) }}"
                                    data-title="{{ __('ส่งกลับใบเสนอราคาให้ฝ่ายการตลาดแก้ไข') }}"
                                    data-desc="{{ __('กรุณาระบุเหตุผลหรือจุดที่ต้องแก้ไข ระบบจะส่งกลับให้ฝ่ายการตลาดและแจ้งหัวหน้าฝ่ายการตลาดทราบ') }}"
                                    data-decision="reject"
                                    data-note-field="executive_note"
                                    data-note-required="1"
                                    data-note-placeholder="{{ __('ระบุหมายเหตุส่งกลับให้ฝ่ายการตลาดแก้ไข *') }}"
                                    data-confirm-label="{{ __('ยืนยันส่งกลับแก้ไข') }}"
                                    data-confirm-class="btn-danger">
                                    <i class="ti ti-arrow-back-up me-1"></i> {{ __('ส่งกลับแก้ไข') }}
                                </button>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">
                                    {{ __('อยู่ระหว่างรอผู้บริหารพิจารณาอนุมัติ') }}
                                </div>
                            @endif
                        @endif

                        @if ($appStatus === 'approved' && $isExec)
                            <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#qtDiscountModal">
                                <i class="ti ti-discount-2 me-1"></i> {{ $quotation->resolved_discount_amount > 0 ? __('แก้ไขส่วนลด') : __('ให้ส่วนลด') }}
                            </button>
                        @endif

                        {{-- State 3: Approved -> Record Customer Response & Create Contract (MK ONLY, NEVER CEO) --}}
                        @if ($appStatus === 'approved' && $custStatus !== 'rejected')
                            @if ($linkedContract)
                                <a href="{{ route('marketing.v24.contract.show', $linkedContract->id) }}" data-ref-preview="{{ route('marketing.v24.reference-preview', ['contract', $linkedContract->id]) }}" class="btn btn-success w-100">
                                    <i class="ti ti-file-check me-1"></i> {{ __('เปิดสัญญาที่สร้างไว้') }} ({{ $linkedContract->contract_no }})
                                </a>
                            @endif

                            @if ($canMarketing && ($custStatus === 'accepted' || !$linkedContract))
                                @if ($custStatus !== 'accepted')
                                    <button type="button"
                                        class="btn btn-outline-success w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#qtWorkflowActionModal"
                                        data-action="{{ route('marketing.workflow.quotation.customer-response', $quotation->id) }}"
                                        data-title="{{ __('ยืนยันลูกค้ายอมรับข้อเสนอ') }}"
                                        data-desc="{{ __('บันทึกว่าลูกค้ายอมรับข้อเสนอตามใบเสนอราคาฉบับนี้ เพื่อดำเนินการจัดทำสัญญาจ้างต่อไป') }}"
                                        data-decision="accepted"
                                        data-note-field="note"
                                        data-note-required="0"
                                        data-note-placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}"
                                        data-confirm-label="{{ __('ยืนยันลูกค้ายอมรับข้อเสนอ') }}"
                                        data-confirm-class="btn-success">
                                        <i class="ti ti-thumb-up me-1"></i> {{ __('บันทึกลูกค้ายอมรับข้อเสนอ') }}
                                    </button>
                                @endif

                                @if (!$linkedContract && $custStatus !== 'accepted')
                                    <div class="small text-muted">{{ __('บันทึกว่าลูกค้ายอมรับข้อเสนอก่อน จึงจะจัดทำสัญญาจ้างได้') }}</div>
                                @endif

                                @if (!$linkedContract && $custStatus === 'accepted')
                                    <button type="button"
                                        class="btn btn-success w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#qtWorkflowActionModal"
                                        data-action="{{ route('marketing.workflow.quotation.create-contract', $quotation->id) }}"
                                        data-title="{{ __('ยืนยันสร้างสัญญาจ้างจากใบเสนอราคา') }}"
                                        data-desc="{{ __('ระบบจะสร้างร่างสัญญาจ้างโดยดึงข้อมูลจากใบเสนอราคาและพาไปยังหน้าแก้ไขรายละเอียดสัญญา') }}"
                                        data-confirm-label="{{ __('สร้างสัญญาจ้าง') }}"
                                        data-confirm-class="btn-success">
                                        <i class="ti ti-file-plus me-1"></i> {{ __('จัดทำสัญญาจ้างจากใบเสนอราคา') }}
                                    </button>
                                @endif

                                @if ($custStatus !== 'accepted')
                                    <button type="button"
                                        class="btn btn-outline-warning w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#qtWorkflowActionModal"
                                        data-action="{{ route('marketing.workflow.quotation.customer-response', $quotation->id) }}"
                                        data-title="{{ __('บันทึกกรณีลูกค้าไม่ยอมรับข้อเสนอ') }}"
                                        data-desc="{{ __('กรุณาระบุเหตุผลที่ลูกค้าไม่ยอมรับข้อเสนอ เพื่อแจ้งเตือนผู้บริหารและดำเนินการปรับปรุงเอกสาร') }}"
                                        data-decision="rejected"
                                        data-note-field="customer_rejection_reason"
                                        data-note-required="1"
                                        data-note-placeholder="{{ __('บันทึกเหตุผลที่ลูกค้าไม่ยอมรับ *') }}"
                                        data-show-resurvey="1"
                                        data-confirm-label="{{ __('บันทึกไม่ยอมรับและแจ้งผู้บริหาร') }}"
                                        data-confirm-class="btn-warning">
                                        <i class="ti ti-alert-circle me-1"></i> {{ __('กรณีลูกค้าไม่ยอมรับข้อเสนอ') }}
                                    </button>
                                @endif
                            @elseif (!$linkedContract)
                                <div class="alert alert-success py-2 small mb-0">
                                    {{ __('อนุมัติใบเสนอราคาแล้ว อยู่ระหว่างฝ่ายการตลาดนำเสนอราคาให้ลูกค้าและจัดทำสัญญาจ้าง') }}
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                @if ($revisionSnapshots->isNotEmpty())
                    <div class="card mkt-card mb-3">
                        <div class="card-header bg-light"><h6 class="mb-0 fw-bold">{{ __('ประวัติเอกสารฉบับที่อนุมัติเดิม') }}</h6></div>
                        <ul class="list-group list-group-flush small">
                            @foreach ($revisionSnapshots as $snapshot)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between gap-2">
                                        <span>{{ btDate($snapshot->acted_at, 'd/m/Y H:i') }} · {{ $snapshot->actor_name ?: '-' }}</span>
                                        @if ($snapshot->snapshot_pdf_path && $showPrices)
                                            <a href="{{ route('marketing.workflow.quotation.revision-pdf', [$quotation->id, $snapshot->id]) }}" target="_blank">{{ __('เปิดฉบับเดิม') }}</a>
                                        @endif
                                    </div>
                                    <div class="text-muted">{{ $snapshot->reason }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @include('marketing.partials.workflow-timeline', ['subjectType' => 'quotation', 'subjectId' => $quotation->id])
            </div>
        </div>
    </div>
    </div>

    @if ($canEditRemarks)
        @include('marketing.v24.partials.quotation-remarks-modal')
    @endif
    @if ($appStatus === 'approved' && $isExec)
        @include('marketing.v24.partials.quotation-discount-modal')
    @endif

    {{-- CMK-14: Bootstrap 5 Confirmation Modal for Quotation Workflow Actions --}}
    <div class="modal fade" id="qtWorkflowActionModal" tabindex="-1" aria-labelledby="qtWorkflowActionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="qtWorkflowActionForm" action="">
                    @csrf
                    <input type="hidden" name="decision" id="qtModalDecision" value="" disabled>
                    <input type="hidden" name="direct_to_executive" id="qtModalDirectExec" value="1" disabled>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="qtWorkflowActionModalLabel">{{ __('ยืนยันการดำเนินการ') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3" id="qtModalDesc"></p>
                        <div class="mb-3 d-none" id="qtModalNoteWrap">
                            <label for="qtModalNoteInput" class="form-label small fw-semibold" id="qtModalNoteLabel">{{ __('หมายเหตุ') }}</label>
                            <textarea id="qtModalNoteInput" rows="3" class="form-control form-control-sm" placeholder=""></textarea>
                        </div>
                        <div class="form-check d-none" id="qtModalResurveyWrap">
                            <input class="form-check-input" type="checkbox" name="needs_resurvey" value="1" id="qtModalNeedsResurvey">
                            <label class="form-check-label small" for="qtModalNeedsResurvey">{{ __('ต้องให้สายตรวจเข้าสำรวจหน้างานใหม่') }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="qtModalConfirmBtn">{{ __('ยืนยัน') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        (function () {
            var modalEl = document.getElementById('qtWorkflowActionModal');
            if (!modalEl) return;
            modalEl.addEventListener('show.bs.modal', function (event) {
                var btn = event.relatedTarget;
                if (!btn) return;

                var form = document.getElementById('qtWorkflowActionForm');
                var titleEl = document.getElementById('qtWorkflowActionModalLabel');
                var descEl = document.getElementById('qtModalDesc');
                var decisionEl = document.getElementById('qtModalDecision');
                var directExecEl = document.getElementById('qtModalDirectExec');
                var noteWrap = document.getElementById('qtModalNoteWrap');
                var noteLabel = document.getElementById('qtModalNoteLabel');
                var noteInput = document.getElementById('qtModalNoteInput');
                var resurveyWrap = document.getElementById('qtModalResurveyWrap');
                var resurveyInput = document.getElementById('qtModalNeedsResurvey');
                var confirmBtn = document.getElementById('qtModalConfirmBtn');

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
                    noteInput.minLength = noteField === 'customer_rejection_reason' ? 5 : 0;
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

                if (btn.getAttribute('data-show-resurvey') === '1') {
                    resurveyWrap.classList.remove('d-none');
                    resurveyInput.disabled = false;
                    resurveyInput.checked = false;
                } else {
                    resurveyWrap.classList.add('d-none');
                    resurveyInput.disabled = true;
                    resurveyInput.checked = false;
                }

                confirmBtn.textContent = btn.getAttribute('data-confirm-label') || '{{ __('ยืนยัน') }}';
                confirmBtn.className = 'btn btn-sm ' + (btn.getAttribute('data-confirm-class') || 'btn-primary');
            });
        })();
    </script>
    @endpush
    @include('marketing.partials.reference-preview-modal')
@endsection
