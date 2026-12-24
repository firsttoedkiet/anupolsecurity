@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบเสนอราคา') }} — {{ $quotation->quotation_prefix_id }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานการตลาด') }}</a></li>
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
            'draft' => [__('ฉบับร่าง'), 'secondary'],
            'pending_mk_manager' => [__('รอหัวหน้าฝ่ายการตลาดตรวจ'), 'info'],
            'mk_manager_rejected' => [__('หัวหน้าฝ่ายการตลาดส่งกลับแก้ไข'), 'danger'],
            'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'warning'],
            'approved' => [__('ผู้บริหารอนุมัติแล้ว'), 'success'],
            'rejected' => [__('ส่งกลับแก้ไข'), 'danger'],
        ];
        [$appLbl, $appColor] = $appMap[$appStatus] ?? [$appStatus, 'secondary'];
    @endphp

    <div class="mkt-page">
    <div class="row g-3">
        {{-- Left Column (8 cols): Cascaded Source Summary + Quotation Details --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0"><i class="ti ti-file-text me-1 text-primary"></i> ใบเสนอราคา {{ $quotation->quotation_prefix_id }} <span class="badge bg-light text-dark border ms-1">Rev. {{ $quotation->revision_no ?: 1 }}</span></h5>
                        <small class="text-muted">{{ $quotation->customer_name ?: '-' }} | วันที่ {{ $quotation->quotation_date ?: '-' }}</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <span class="badge bg-{{ $appColor }} fs-6">{{ $appLbl }}</span>
                        @if ($custStatus === 'accepted')
                            <span class="badge bg-success">{{ __('ลูกค้ายอมรับแล้ว') }}</span>
                        @elseif ($custStatus === 'rejected')
                            <span class="badge bg-danger">{{ __('ลูกค้าไม่ยอมรับ') }}</span>
                        @endif
                        <a href="{{ route('quotation.document', encrypt($quotation->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('พิมพ์เอกสาร') }}
                        </a>
                        <a href="{{ route('quotation.pdf', encrypt($quotation->id)) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                            <i class="ti ti-file-type-pdf me-1"></i> {{ __('ดาวน์โหลด PDF') }}
                        </a>
                        @if (!$linkedContract && in_array($appStatus, ['draft', 'mk_manager_rejected', 'rejected'], true))
                            <a href="{{ route('quotation.edit', encrypt($quotation->id)) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-edit me-1"></i> {{ __('แก้ไขใบเสนอราคา') }}
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if ($quotation->mk_manager_note)
                        <div class="alert alert-{{ $appStatus === 'mk_manager_rejected' ? 'danger' : 'info' }} py-2 mb-3">
                            <strong>{{ __('หมายเหตุหัวหน้าฝ่ายการตลาด') }}:</strong> {{ $quotation->mk_manager_note }}
                        </div>
                    @endif
                    @if ($quotation->executive_note)
                        <div class="alert alert-{{ $appStatus === 'rejected' ? 'danger' : 'info' }} py-2 mb-3">
                            <strong>หมายเหตุผู้บริหาร:</strong> {{ $quotation->executive_note }}
                        </div>
                    @endif
                    @if ($quotation->customer_rejection_reason)
                        <div class="alert alert-warning py-2 mb-3">
                            <strong>เหตุผลที่ลูกค้าไม่ยอมรับ:</strong> {{ $quotation->customer_rejection_reason }}
                        </div>
                    @endif

                    {{-- Cascaded Source Panel (ข้อมูลต้นทาง) --}}
                    @if ($quotation->siteSurvey)
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="small text-primary"><i class="ti ti-link me-1"></i> ข้อมูลต้นทางจากใบสำรวจหน้างาน</strong>
                                <a href="{{ route('marketing.v24.survey.show', $quotation->siteSurvey->id) }}" class="badge bg-info text-decoration-none">
                                    {{ $quotation->siteSurvey->survey_no ?: ('SUR-' . $quotation->siteSurvey->id) }} →
                                </a>
                            </div>
                            <div class="row g-2 small">
                                <div class="col-md-4"><strong>กำลังพล:</strong> {{ $quotation->siteSurvey->guard_headcount ?: '-' }} นาย</div>
                                <div class="col-md-4"><strong>กะ:</strong> {{ $quotation->siteSurvey->shift_info ?: '-' }}</div>
                                <div class="col-md-4"><strong>จุดพิเศษ:</strong> {{ $quotation->siteSurvey->special_points ?: '-' }}</div>
                                <div class="col-12"><strong>อุปกรณ์เบื้องต้น:</strong> {{ $quotation->siteSurvey->equipment_notes ?: '-' }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="row g-2 small mb-3">
                        <div class="col-md-6"><strong>ลูกค้า / นิติบุคคล:</strong> {{ $quotation->customer_name ?: '-' }}</div>
                        <div class="col-md-6"><strong>ผู้ติดต่อ:</strong> {{ $quotation->contact_person ?: '-' }}</div>
                        <div class="col-md-6"><strong>ที่อยู่วางบิล:</strong> {{ $quotation->office_address ?: '-' }}</div>
                        <div class="col-md-6"><strong>สถานที่ปฏิบัติงาน:</strong> {{ $quotation->work_location ?: '-' }}</div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ตำแหน่ง</th>
                                    <th class="text-center">กะกลางวัน</th>
                                    <th class="text-center">กะกลางคืน</th>
                                    <th class="text-center">TOTAL</th>
                                    <th class="text-end">ราคา/คน</th>
                                    <th class="text-end">ราคา/ต่อเดือน</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($quotation->items as $it)
                                    <tr>
                                        <td>{{ $it->position }}</td>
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
                                    <td colspan="5" class="text-end">รวมก่อน VAT</td>
                                    <td class="text-end">{{ number_format((float) $quotation->total_amount, 2) }}</td>
                                </tr>
                                @if ($quotation->vat_included)
                                    <tr>
                                        <td colspan="5" class="text-end">VAT 7%</td>
                                        <td class="text-end">{{ number_format((float) $quotation->vat_amount, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="fw-bold">
                                    <td colspan="5" class="text-end">รวมทั้งสิ้นต่อเดือน</td>
                                    <td class="text-end text-primary">{{ number_format((float) $quotation->grand_total, 2) }} บาท</td>
                                </tr>
                            </tfoot>
                        </table>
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
                                    <i class="ti ti-send me-1"></i> {{ in_array($appStatus, ['mk_manager_rejected', 'rejected'], true) ? __('ส่งหัวหน้าฝ่ายการตลาดตรวจสอบใหม่อีกครั้ง') : __('ส่งใบเสนอราคาให้หัวหน้าฝ่ายการตลาดตรวจสอบ') }}
                                </button>
                            </form>
                        @endif
                    @endif

                    {{-- State 1.5: Pending Marketing Manager -> Review & Forward to Executive or Return --}}
                    @if ($appStatus === 'pending_mk_manager')
                        @if ($isMkMgr)
                            <h6 class="fw-bold small text-dark mb-2">{{ __('การตรวจสอบของหัวหน้าฝ่ายการตลาด') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.quotation.mk-manager-review', $quotation->id) }}" class="mb-3">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <input type="text" name="mk_manager_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ') }}</button>
                            </form>
                            <hr>
                            <form method="POST" action="{{ route('marketing.workflow.quotation.mk-manager-review', $quotation->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input type="text" name="mk_manager_note" class="form-control form-control-sm mb-2" placeholder="{{ __('เขียนหมายเหตุส่งกลับให้การตลาดแก้ไข *') }}" required>
                                <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-arrow-back-up me-1"></i> {{ __('ไม่ถูกต้อง — ส่งกลับการตลาดแก้ไข') }}</button>
                            </form>
                        @else
                            <div class="alert alert-info py-2 small mb-0">
                                {{ __('อยู่ระหว่างรอหัวหน้าฝ่ายการตลาดตรวจสอบความถูกต้อง') }}
                            </div>
                        @endif
                    @endif

                    {{-- State 2: Pending Executive -> CEO/Owner Approve or Reject --}}
                    @if ($appStatus === 'pending_executive')
                        @if ($isExec)
                            <h6 class="fw-bold small text-dark mb-2">{{ __('การพิจารณาของผู้บริหาร (CEO / Owner)') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.quotation.executive-review', $quotation->id) }}" class="mb-3">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <input type="text" name="executive_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('อนุมัติใบเสนอราคา') }}</button>
                            </form>
                            <hr>
                            <form method="POST" action="{{ route('marketing.workflow.quotation.executive-review', $quotation->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input type="text" name="executive_note" class="form-control form-control-sm mb-2" placeholder="{{ __('เขียนหมายเหตุส่งกลับให้การตลาดแก้ไข *') }}" required>
                                <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-arrow-back-up me-1"></i> {{ __('ส่งกลับเพื่อแก้ไข') }}</button>
                            </form>
                        @else
                            <div class="alert alert-warning py-2 small mb-0">
                                {{ __('อยู่ระหว่างรอผู้บริหาร (CEO / Owner) พิจารณาอนุมัติ') }}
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
                            <a href="{{ route('marketing.v24.contract.show', $linkedContract->id) }}" class="btn btn-success w-100 mb-2">
                                <i class="ti ti-file-check me-1"></i> {{ __('เปิดสัญญาที่สร้างไว้') }} ({{ $linkedContract->contract_no }})
                            </a>
                        @else
                            <form method="POST" action="{{ route('marketing.workflow.quotation.create-contract', $quotation->id) }}" class="mb-2">
                                @csrf
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-file-plus me-1"></i> {{ __('จัดทำสัญญาจากใบเสนอราคา (1 คลิก)') }}</button>
                            </form>
                        @endif

                        @if ($custStatus !== 'accepted')
                            <hr>
                            <h6 class="fw-bold small text-warning mb-2">กรณีลูกค้าไม่ยอมรับข้อเสนอ</h6>
                            <form method="POST" action="{{ route('marketing.workflow.quotation.customer-response', $quotation->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <input type="text" name="customer_rejection_reason" class="form-control form-control-sm mb-2" placeholder="บันทึกเหตุผลที่ลูกค้าไม่ยอมรับ *" required>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="needs_resurvey" value="1" id="v24NeedsResurvey">
                                    <label class="form-check-label small" for="v24NeedsResurvey">ต้องสำรวจหน้างานใหม่ (วนกลับจุด C)</label>
                                </div>
                                <button type="submit" class="btn btn-outline-warning w-100"><i class="ti ti-alert-circle me-1"></i> บันทึกไม่ยอมรับ (แจ้งผู้บริหาร)</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>

            @include('marketing.partials.workflow-timeline', ['subjectType' => 'quotation', 'subjectId' => $quotation->id])
        </div>
    </div>
    </div>
@endsection
