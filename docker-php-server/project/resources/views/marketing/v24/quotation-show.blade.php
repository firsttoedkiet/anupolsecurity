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
        $isMkMgr = \App\Services\Marketing\MarketingWorkflowLogService::isMarketingManager(auth()->user());
        $isExec = \App\Services\Marketing\MarketingWorkflowLogService::isExecutive(auth()->user());
        $appMap = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
            'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'mkt-pill-success'],
            'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
        ];
        [$appLbl, $appPill] = $appMap[$appStatus] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];

        $qtStep = match (true) {
            !empty($linkedContract) => 5,
            $appStatus === 'approved' => 4,
            $appStatus === 'pending_executive' => 3,
            $appStatus === 'pending_mk_manager' => 2,
            default => 1,
        };
        $qtRejected = in_array($appStatus, ['mk_manager_rejected', 'rejected'], true) || $custStatus === 'rejected';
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
                        <span>{{ $sLbl }}</span>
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
                            @if (!$linkedContract && in_array($appStatus, ['draft', 'mk_manager_rejected', 'rejected'], true))
                                <a href="{{ route('quotation.edit', encrypt($quotation->id)) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-edit me-1"></i> {{ __('แก้ไขเอกสาร') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($quotation->mk_manager_note)
                        <div class="alert alert-{{ $appStatus === 'mk_manager_rejected' ? 'danger' : 'info' }} py-2 mb-3 small">
                            <strong>{{ __('หมายเหตุหัวหน้าฝ่ายการตลาด') }}:</strong> {{ $quotation->mk_manager_note }}
                        </div>
                    @endif
                    @if ($quotation->executive_note)
                        <div class="alert alert-{{ $appStatus === 'rejected' ? 'danger' : 'info' }} py-2 mb-3 small">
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
                                <a href="{{ route('marketing.v24.survey.show', $quotation->siteSurvey->id) }}" class="btn btn-xs btn-outline-primary">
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
                        <div class="mkt-doc-heading"><i class="ti ti-list-details"></i> {{ __('รายการอัตราค่าบริการ') }}</div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0 mkt-table-compact">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('ตำแหน่ง') }}</th>
                                        <th class="text-center">{{ __('กะกลางวัน') }}</th>
                                        <th class="text-center">{{ __('กะกลางคืน') }}</th>
                                        <th class="text-center">{{ __('รวม (นาย)') }}</th>
                                        <th class="text-end">{{ __('ราคา/คน') }}</th>
                                        <th class="text-end">{{ __('รวมต่อเดือน') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($quotation->items as $it)
                                        <tr>
                                            <td class="fw-medium">{{ $it->position }}</td>
                                            <td class="text-center">{{ $it->day_shift_count }}</td>
                                            <td class="text-center">{{ $it->night_shift_count }}</td>
                                            <td class="text-center fw-bold">{{ $it->total_count }}</td>
                                            <td class="text-end">{{ number_format((float) $it->price_per_person, 2) }}</td>
                                            <td class="text-end fw-bold">{{ number_format((float) $it->price_per_month, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="5" class="text-end text-muted">{{ __('รวมก่อนภาษีมูลค่าเพิ่ม') }}</td>
                                        <td class="text-end">{{ number_format((float) $quotation->total_amount, 2) }}</td>
                                    </tr>
                                    @if ($quotation->vat_included)
                                        <tr>
                                            <td colspan="5" class="text-end text-muted">{{ __('ภาษีมูลค่าเพิ่ม 7%') }}</td>
                                            <td class="text-end">{{ number_format((float) $quotation->vat_amount, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr class="fw-bold">
                                        <td colspan="5" class="text-end">{{ __('ยอดรวมสุทธิต่อเดือน') }}</td>
                                        <td class="text-end text-primary fs-6">{{ number_format((float) $quotation->grand_total, 2) }} {{ __('บาท') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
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
                        {{-- State 1: Draft or Returned -> MK Submit to Marketing Manager (or 1-click self-verify if user is MK Manager) --}}
                        @if (in_array($appStatus, ['draft', 'mk_manager_rejected', 'rejected'], true))
                            @if ($isMkMgr)
                                <p class="small text-muted mb-3">{{ __('บัญชีของคุณมีสิทธิ์หัวหน้าฝ่ายการตลาด สามารถยืนยันตรวจสอบและส่งต่อผู้บริหารอนุมัติได้ทันทีใน 1 คลิก') }}</p>
                                <form method="POST" action="{{ route('marketing.workflow.quotation.submit-mk-manager', $quotation->id) }}">
                                    @csrf
                                    <input type="hidden" name="direct_to_executive" value="1">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="ti ti-circle-check me-1"></i> {{ __('ยืนยันตรวจสอบและส่งผู้บริหารอนุมัติทันที') }}
                                    </button>
                                </form>
                            @else
                                <p class="small text-muted mb-3">{{ __('ตรวจสอบรายละเอียดและอัตราค่าบริการเรียบร้อยแล้ว กดส่งให้หัวหน้าฝ่ายการตลาดตรวจสอบก่อนส่งผู้บริหาร') }}</p>
                                <form method="POST" action="{{ route('marketing.workflow.quotation.submit-mk-manager', $quotation->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="ti ti-send me-1"></i> {{ in_array($appStatus, ['mk_manager_rejected', 'rejected'], true) ? __('ส่งหัวหน้าการตลาดตรวจสอบอีกครั้ง') : __('ส่งหัวหน้าการตลาดตรวจสอบ') }}
                                    </button>
                                </form>
                            @endif
                        @endif

                        {{-- State 1.5: Pending Marketing Manager -> Review & Forward to Executive or Return --}}
                        @if ($appStatus === 'pending_mk_manager')
                            @if ($isMkMgr)
                                <h6 class="fw-bold small text-dark mb-2">{{ __('การตรวจสอบของหัวหน้าฝ่ายการตลาด') }}</h6>
                                <form method="POST" action="{{ route('marketing.workflow.quotation.mk-manager-review', $quotation->id) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <input type="text" name="mk_manager_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                    <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ') }}</button>
                                </form>
                                <details class="mkt-reject-disclosure">
                                    <summary><i class="ti ti-arrow-back-up"></i> {{ __('ไม่ถูกต้อง — ส่งกลับการตลาดแก้ไข') }}</summary>
                                    <form method="POST" action="{{ route('marketing.workflow.quotation.mk-manager-review', $quotation->id) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <textarea name="mk_manager_note" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุจุดที่ต้องแก้ไข *') }}" required></textarea>
                                        <button type="submit" class="btn btn-sm btn-danger w-100">{{ __('ยืนยันส่งกลับแก้ไข') }}</button>
                                    </form>
                                </details>
                            @else
                                <div class="alert alert-info py-2 small mb-0">
                                    {{ __('อยู่ระหว่างรอหัวหน้าฝ่ายการตลาดตรวจสอบความถูกต้อง') }}
                                </div>
                            @endif
                        @endif

                        {{-- State 2: Pending Executive -> CEO/Owner Approve or Reject --}}
                        @if ($appStatus === 'pending_executive')
                            @if ($isExec)
                                <h6 class="fw-bold small text-dark mb-2">{{ __('การพิจารณาของผู้บริหาร') }}</h6>
                                <form method="POST" action="{{ route('marketing.workflow.quotation.executive-review', $quotation->id) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <input type="text" name="executive_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                    <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติใบเสนอราคา') }}</button>
                                </form>
                                <details class="mkt-reject-disclosure">
                                    <summary><i class="ti ti-arrow-back-up"></i> {{ __('ส่งกลับเพื่อแก้ไข') }}</summary>
                                    <form method="POST" action="{{ route('marketing.workflow.quotation.executive-review', $quotation->id) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <textarea name="executive_note" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุหมายเหตุส่งกลับให้ฝ่ายการตลาดแก้ไข *') }}" required></textarea>
                                        <button type="submit" class="btn btn-sm btn-danger w-100">{{ __('ยืนยันส่งกลับแก้ไข') }}</button>
                                    </form>
                                </details>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">
                                    {{ __('อยู่ระหว่างรอผู้บริหารพิจารณาอนุมัติ') }}
                                </div>
                            @endif
                        @endif

                        {{-- State 3: Approved -> Record Customer Response & 1-Click Contract --}}
                        @if ($appStatus === 'approved')
                            @if ($custStatus !== 'accepted')
                                <form method="POST" action="{{ route('marketing.workflow.quotation.customer-response', $quotation->id) }}" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="decision" value="accepted">
                                    <button type="submit" class="btn btn-outline-success w-100"><i class="ti ti-thumb-up me-1"></i> {{ __('บันทึกลูกค้ายอมรับข้อเสนอ') }}</button>
                                </form>
                            @endif

                            @if ($linkedContract)
                                <a href="{{ route('marketing.v24.contract.show', $linkedContract->id) }}" class="btn btn-success w-100">
                                    <i class="ti ti-file-check me-1"></i> {{ __('เปิดสัญญาที่สร้างไว้') }} ({{ $linkedContract->contract_no }})
                                </a>
                            @else
                                <form method="POST" action="{{ route('marketing.workflow.quotation.create-contract', $quotation->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success w-100"><i class="ti ti-file-plus me-1"></i> {{ __('จัดทำสัญญาจ้างจากใบเสนอราคา') }}</button>
                                </form>
                            @endif

                            @if ($custStatus !== 'accepted')
                                <details class="mkt-reject-disclosure is-warning">
                                    <summary><i class="ti ti-alert-circle"></i> {{ __('กรณีลูกค้าไม่ยอมรับข้อเสนอ') }}</summary>
                                    <form method="POST" action="{{ route('marketing.workflow.quotation.customer-response', $quotation->id) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <textarea name="customer_rejection_reason" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('บันทึกเหตุผลที่ลูกค้าไม่ยอมรับ *') }}" required></textarea>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="needs_resurvey" value="1" id="v24NeedsResurvey">
                                            <label class="form-check-label small" for="v24NeedsResurvey">{{ __('ต้องให้สายตรวจเข้าสำรวจหน้างานใหม่') }}</label>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-warning w-100">{{ __('บันทึกไม่ยอมรับและแจ้งผู้บริหาร') }}</button>
                                    </form>
                                </details>
                            @endif
                        @endif
                    </div>
                </div>

                @include('marketing.partials.workflow-timeline', ['subjectType' => 'quotation', 'subjectId' => $quotation->id])
            </div>
        </div>
    </div>
    </div>
@endsection
