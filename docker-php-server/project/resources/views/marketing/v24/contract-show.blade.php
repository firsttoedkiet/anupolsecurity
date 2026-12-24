@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดสัญญาจ้าง') }} — {{ $contract->contract_no }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานการตลาด') }}</a></li>
        <li class="breadcrumb-item active">{{ $contract->contract_no }}</li>
    </ul>
@endsection
@section('content')
    @php
        $execStatus = $contract->executive_approval_status ?: 'draft';
        $signStatus = $contract->customer_sign_status ?: 'pending';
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
    @endphp

    <div class="mkt-page">
    {{-- 6-Step Contract Lifecycle Stepper (MK -> MK Manager -> Executive -> Client Sign) --}}
    <div class="card mkt-card mb-3">
        <div class="card-body py-3">
            <div class="mkt-stepper">
                @foreach ([1 => __('สร้างเอกสาร'), 2 => __('หัวหน้าตรวจ'), 3 => __('ส่งผู้บริหารอนุมัติ'), 4 => __('อนุมัติสัญญา'), 5 => __('ส่งสัญญาให้ลูกค้า'), 6 => __('ลูกค้าลงนามแล้ว')] as $sIdx => $sLbl)
                    @php
                        $stepClass = $stepNum > $sIdx ? 'is-done' : ($stepNum === $sIdx ? ($stepNum === 6 ? 'is-done' : 'is-current') : '');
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
        {{-- Left Column (8 cols): Contract Details + Cascaded Source + Fees --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0"><i class="ti ti-file-check me-1 text-primary"></i> สัญญาจ้าง {{ $contract->contract_no }} <span class="badge bg-light text-dark border ms-1">Rev. {{ $contract->revision_no ?: 1 }}</span></h5>
                        <small class="text-muted">{{ $contract->employer_company_name ?: '-' }} | {{ $contract->contract_start_date?->format('d/m/Y') }} – {{ $contract->contract_end_date?->format('d/m/Y') }}</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <a href="{{ route('security-employment-contract.print', encrypt($contract->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('ตัวอย่างเอกสาร') }}
                        </a>
                        <a href="{{ route('security-employment-contract.show', encrypt($contract->id)) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-file-text me-1"></i> {{ __('หน้าข้อมูลสัญญาเต็ม') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if ($contract->mk_manager_note)
                        <div class="alert alert-{{ $execStatus === 'mk_manager_rejected' ? 'danger' : 'info' }} py-2 mb-3">
                            <strong>{{ __('หมายเหตุหัวหน้าฝ่ายการตลาด') }}:</strong> {{ $contract->mk_manager_note }}
                        </div>
                    @endif
                    @if ($contract->executive_note)
                        <div class="alert alert-{{ $execStatus === 'rejected' ? 'danger' : 'info' }} py-2 mb-3">
                            <strong>หมายเหตุผู้บริหาร:</strong> {{ $contract->executive_note }}
                        </div>
                    @endif
                    @if ($contract->customer_revision_note)
                        <div class="alert alert-warning py-2 mb-3">
                            <strong>รายละเอียดที่ลูกค้าขอแก้ไข:</strong> {{ $contract->customer_revision_note }}
                        </div>
                    @endif

                    {{-- Cascaded Source Data (ข้อมูลต้นทาง) --}}
                    @if ($contract->quotation || $linkedSurvey)
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <strong class="small text-primary"><i class="ti ti-link me-1"></i> ข้อมูลต้นทางที่เชื่อมโยง</strong>
                                <div class="d-flex gap-1">
                                    @if ($contract->quotation)
                                        <a href="{{ route('marketing.v24.quotation.show', $contract->quotation->id) }}" class="badge bg-primary text-decoration-none">
                                            {{ $contract->quotation->quotation_prefix_id }} →
                                        </a>
                                    @endif
                                    @if ($linkedSurvey)
                                        <a href="{{ route('marketing.v24.survey.show', $linkedSurvey->id) }}" class="badge bg-info text-decoration-none">
                                            {{ $linkedSurvey->survey_no ?: ('SUR-' . $linkedSurvey->id) }} →
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-md-4"><strong>กำลังพล:</strong> {{ $linkedSurvey?->guard_headcount ?: (($contract->head_count ?? 0) + ($contract->guard_count ?? 0)) }} นาย</div>
                                <div class="col-md-4"><strong>กะการทำงาน:</strong> {{ $linkedSurvey?->shift_info ?: '-' }}</div>
                                <div class="col-md-4"><strong>จุดพิเศษ:</strong> {{ $linkedSurvey?->special_points ?: '-' }}</div>
                                <div class="col-12"><strong>อุปกรณ์เบื้องต้น:</strong> {{ $linkedSurvey?->equipment_notes ?: '-' }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="row g-2 small mb-3">
                        <div class="col-md-6"><strong>ผู้ว่าจ้าง:</strong> {{ $contract->employer_company_name ?: '-' }}</div>
                        <div class="col-md-6"><strong>ผู้มีอำนาจลงนาม:</strong> {{ $contract->employer_rep_name ?: '-' }}</div>
                        <div class="col-12"><strong>สถานที่ปฏิบัติงาน:</strong> {{ $contract->site_location_detail ?: '-' }}</div>
                    </div>

                    <div class="border rounded p-3 bg-white">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>ค่าบริการก่อน VAT</span>
                            <span>{{ number_format((float) $contract->subtotal_amount, 2) }} บาท</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span>ภาษีมูลค่าเพิ่ม ({{ number_format((float) $contract->vat_rate, 0) }}%)</span>
                            <span>{{ number_format((float) $contract->vat_amount, 2) }} บาท</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold text-primary border-top pt-2 mt-1">
                            <span>รวมทั้งสิ้นต่อเดือน</span>
                            <span>{{ number_format((float) $contract->total_amount, 2) }} บาท</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Post-Signing 3-Way Handoff Cards (งานหลังลงนาม) --}}
            @php
                $isSigned = $signStatus === 'signed';
                $billingSent = !empty($billingHandoffDone);
                $uType = strtolower(trim((string) (auth()->user()->type ?? '')));
                $isOpOrAdmin = in_array($uType, ['operations', 'manager', 'owner', 'super admin'], true);
            @endphp
            <div class="card mkt-card border-success mb-3">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-success"><i class="ti ti-arrows-split me-1"></i> {{ __('งานหลังลงนามสัญญา (ส่งต่อฝ่ายการเงินและฝ่ายคลัง)') }}</h6>
                    <span class="badge bg-{{ $isSigned ? 'success' : 'secondary' }}">
                        {{ $isSigned ? __('พร้อมดำเนินการส่งต่อ') : __('รอลูกค้าลงนาม') }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($billingSent ? 'is-done' : '') }}">
                                <span class="badge bg-primary align-self-start mb-2">MK → การเงิน</span>
                                <h6 class="fw-bold mb-1">{{ __('ส่งข้อมูลสัญญาให้ฝ่ายการเงินทำใบวางบิล') }}</h6>
                                <p class="small text-muted mb-3">
                                    @if ($billingSent)
                                        <span class="badge bg-success">ส่งข้อมูลสัญญาให้ฝ่ายการเงินแล้ว</span>
                                    @elseif (!$isSigned)
                                        รอลูกค้าลงนามสัญญาก่อนส่งข้อมูลให้ฝ่ายการเงิน
                                    @else
                                        ส่งเอกสารสัญญาและแจ้งเตือนให้ฝ่ายการเงินจัดทำใบวางบิล
                                    @endif
                                </p>
                                @if ($isSigned)
                                    @if ($billingSent)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle py-2 mt-auto w-100">
                                            <i class="ti ti-circle-check me-1"></i> {{ __('ส่งข้อมูลสัญญาให้ฝ่ายการเงินเรียบร้อยแล้ว') }}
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
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-auto w-100" disabled>รอลูกค้าลงนาม</button>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mkt-handoff-card {{ !$isSigned ? 'is-locked' : ($linkedEqu ? 'is-done' : '') }}">
                                <span class="badge bg-warning text-dark align-self-start mb-2">OP → แผนกการคลัง</span>
                                <h6 class="fw-bold mb-1">ใบเบิกอุปกรณ์ (EQU)</h6>
                                <p class="small text-muted mb-3">
                                    @if ($linkedEqu)
                                        <span class="badge bg-success">ส่งแล้ว ({{ $linkedEqu->requisition_no }})</span>
                                    @elseif (!$isSigned)
                                        รอลูกค้าลงนามสัญญา
                                    @else
                                        รอดำเนินการโดยฝ่ายปฏิบัติการ (OP)
                                    @endif
                                </p>
                                @if ($isSigned && $isOpOrAdmin)
                                    @if ($linkedEqu)
                                        <div class="d-flex flex-column gap-1 mt-auto">
                                            <a href="{{ route('stock-requisition.show', encrypt($linkedEqu->id)) }}" class="btn btn-sm btn-outline-success w-100">
                                                <i class="ti ti-package me-1"></i> เปิดใบเบิกในคลัง ({{ $linkedEqu->requisition_no }})
                                            </a>
                                            <a href="{{ route('stock-requisition.print', encrypt($linkedEqu->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                                                <i class="ti ti-printer me-1"></i> พิมพ์ใบเบิกอุปกรณ์
                                            </a>
                                        </div>
                                    @else
                                        <a href="{{ route('operations.v24.contract.work.equipment', $contract->id) }}" class="btn btn-sm btn-warning mt-auto w-100">
                                            <i class="ti ti-package me-1"></i> สร้างใบเบิกอุปกรณ์ (OP)
                                        </a>
                                    @endif
                                @elseif (!$isSigned)
                                    <button type="button" class="btn btn-sm btn-light border text-muted mt-auto w-100" disabled>รอลูกค้าลงนาม</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (4 cols): Context-Aware Action Panel + Workflow Timeline --}}
        <div class="col-lg-4">
            <div class="card mkt-card border-primary mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="ti ti-bolt me-1 text-primary"></i> {{ __('การดำเนินการขั้นถัดไป') }}</h6>
                </div>
                <div class="card-body">
                    {{-- Step 1: Draft or Returned -> MK Submit to Marketing Manager (or 1-click self-verify if user is MK Manager) --}}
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
                                    <i class="ti ti-send me-1"></i> {{ in_array($execStatus, ['mk_manager_rejected', 'rejected'], true) ? __('ส่งสัญญาให้หัวหน้าฝ่ายการตลาดตรวจสอบใหม่') : __('ส่งสัญญาให้หัวหน้าฝ่ายการตลาดตรวจสอบ') }}
                                </button>
                            </form>
                        @endif
                    @endif

                    {{-- Step 2: Pending Marketing Manager -> Review & Forward to Executive or Return --}}
                    @if ($execStatus === 'pending_mk_manager')
                        @if ($isMkMgr)
                            <h6 class="fw-bold small text-dark mb-2">{{ __('การตรวจสอบของหัวหน้าฝ่ายการตลาด') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.contract.mk-manager-review', $contract->id) }}" class="mb-3">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <input type="text" name="mk_manager_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ') }}</button>
                            </form>
                            <hr>
                            <form method="POST" action="{{ route('marketing.workflow.contract.mk-manager-review', $contract->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input type="text" name="mk_manager_note" class="form-control form-control-sm mb-2" placeholder="{{ __('เขียนหมายเหตุส่งกลับแก้ไข *') }}" required>
                                <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-arrow-back-up me-1"></i> {{ __('ไม่ถูกต้อง — ส่งกลับการตลาดแก้ไข') }}</button>
                            </form>
                        @else
                            <div class="alert alert-info py-2 small mb-0">{{ __('อยู่ระหว่างรอหัวหน้าฝ่ายการตลาดตรวจสอบความถูกต้อง') }}</div>
                        @endif
                    @endif

                    {{-- Step 2: Pending Executive -> CEO/Owner Approve or Reject --}}
                    @if ($execStatus === 'pending_executive')
                        @if ($isExec)
                            <h6 class="fw-bold small text-dark mb-2">{{ __('การพิจารณาของผู้บริหาร (CEO / Owner)') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.contract.executive-review', $contract->id) }}" class="mb-3">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <input type="text" name="executive_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติสัญญา') }}</button>
                            </form>
                            <hr>
                            <form method="POST" action="{{ route('marketing.workflow.contract.executive-review', $contract->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input type="text" name="executive_note" class="form-control form-control-sm mb-2" placeholder="{{ __('เขียนหมายเหตุส่งกลับแก้ไข *') }}" required>
                                <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-arrow-back-up me-1"></i> {{ __('ส่งกลับเพื่อแก้ไข') }}</button>
                            </form>
                        @else
                            <div class="alert alert-warning py-2 small mb-0">{{ __('อยู่ระหว่างรอผู้บริหาร (CEO / Owner) พิจารณาอนุมัติสัญญา') }}</div>
                        @endif
                    @endif

                    {{-- Step 3 & 4: Approved -> Send to Client / Confirm Client Signed --}}
                    @if ($execStatus === 'approved' && $signStatus !== 'signed')
                        @if ($signStatus === 'pending')
                            <form method="POST" action="{{ route('marketing.workflow.contract.send-to-client', $contract->id) }}" class="mb-3">
                                @csrf
                                <button type="submit" class="btn btn-info w-100"><i class="ti ti-mail-forward me-1"></i> {{ __('บันทึกส่งสัญญาให้ลูกค้า') }}</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('marketing.workflow.contract.customer-sign', $contract->id) }}" enctype="multipart/form-data" class="mb-3">
                            @csrf
                            <input type="hidden" name="decision" value="signed">
                            <label class="form-label small">{{ __('แนบไฟล์สัญญาที่ลูกค้าลงนามแล้ว (PDF/รูป)') }}</label>
                            <input type="file" name="signed_attachment" class="form-control form-control-sm mb-2" accept=".pdf,.jpg,.jpeg,.png">
                            <button type="submit" class="btn btn-success w-100"><i class="ti ti-signature me-1"></i> {{ __('ยืนยันลูกค้าลงนามแล้ว') }}</button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('marketing.workflow.contract.customer-sign', $contract->id) }}">
                            @csrf
                            <input type="hidden" name="decision" value="revision_requested">
                            <input type="text" name="customer_revision_note" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุข้อที่ลูกค้าขอแก้ไข *') }}" required>
                            <button type="submit" class="btn btn-outline-warning w-100"><i class="ti ti-edit me-1"></i> {{ __('ลูกค้าขอแก้ไขสัญญา (วนกลับ)') }}</button>
                        </form>
                    @endif

                    {{-- Step 6: Signed --}}
                    @if ($signStatus === 'signed')
                        <div class="alert alert-success py-2 small mb-0">
                            <i class="ti ti-circle-check me-1"></i> {{ __('ลูกค้าลงนามสัญญาเรียบร้อยแล้ว สามารถส่งข้อมูลสัญญาให้ฝ่ายการเงินและเบิกอุปกรณ์ฝ่ายคลังด้านซ้ายมือได้เลย') }}
                        </div>
                    @endif
                </div>
            </div>

            @include('marketing.partials.workflow-timeline', ['subjectType' => 'contract', 'subjectId' => $contract->id])
        </div>
    </div>
    </div>
@endsection
