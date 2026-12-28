@extends('layouts.app')
@section('page-title')
    {{ __('จัดการใบสำรวจหน้างาน (ฝ่ายปฏิบัติการ)') }} — {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('operations.v24.surveys.index') }}">{{ __('คำขอสำรวจหน้างาน (ฝ่ายปฏิบัติการ)') }}</a></li>
        <li class="breadcrumb-item active">{{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</li>
    </ul>
@endsection
@section('content')
    @php
        $stMap = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'requested' => [__('รอฝ่ายปฏิบัติการมอบหมายสายตรวจ'), 'mkt-pill-warning'],
            'scheduled' => [__('นัดหมายเข้าสำรวจแล้ว'), 'mkt-pill-info'],
            'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'mkt-pill-primary'],
            'in_progress' => [__('สายตรวจกำลังลงพื้นที่'), 'mkt-pill-warning'],
            'patrol_completed' => [__('สายตรวจส่งผลแล้ว · รอฝ่ายปฏิบัติการตรวจ'), 'mkt-pill-info'],
            'patrol_returned' => [__('ฝ่ายปฏิบัติการส่งกลับสายตรวจแก้ไข'), 'mkt-pill-danger'],
            'returned' => [__('ผ่านการตรวจสอบแล้ว (ส่งฝ่ายการตลาดแล้ว)'), 'mkt-pill-success'],
        ];
        [$stLbl, $stPill] = $stMap[$survey->status] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];
        $mapQuery = ($survey->latitude && $survey->longitude) ? ($survey->latitude . ',' . $survey->longitude) : ($survey->location ?: $survey->establishment_name);
        $svStep = match ($survey->status) {
            'returned' => 4,
            'patrol_completed' => 3,
            'patrol_assigned', 'in_progress', 'patrol_returned' => 2,
            default => 1,
        };
    @endphp

    <div class="mkt-page">
    {{-- 4-Step Survey Progress Stepper --}}
    <div class="card mkt-card mb-3">
        <div class="card-body py-3">
            <div class="mkt-stepper" style="--mkt-steps: 4;">
                @foreach ([1 => __('รับคำขอจากฝ่ายการตลาด'), 2 => __('สายตรวจลงพื้นที่'), 3 => __('ฝ่ายปฏิบัติการตรวจผลสำรวจ'), 4 => __('ส่งผลกลับฝ่ายการตลาดแล้ว')] as $sIdx => $sLbl)
                    @php
                        $stepClass = $svStep > $sIdx
                            ? 'is-done'
                            : ($svStep === $sIdx
                                ? ($svStep === 4 ? 'is-done' : ($survey->status === 'patrol_returned' ? 'is-rejected' : 'is-current'))
                                : '');
                    @endphp
                    <div class="mkt-step-item {{ $stepClass }}">
                        <span class="mkt-step-num">
                            @if ($svStep > $sIdx || ($svStep === 4 && $sIdx === 4))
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
        {{-- Left Column (8 cols): Full Survey Details (including notes & surveyor info) --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-dark">{{ __('ฝ่ายปฏิบัติการ') }}</span>
                            <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                                {{ __('ใบสำรวจหน้างาน') }} {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
                            </h5>
                            <span class="mkt-pill {{ $stPill }}">{{ $stLbl }}</span>
                        </div>
                        <small class="text-muted">{{ $survey->establishment_name ?: '-' }}</small>
                    </div>
                    <a href="{{ route('site-survey-info.print', $survey->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบสำรวจ') }}
                    </a>
                </div>
                <div class="card-body">
                    {{-- KPI Strip --}}
                    <div class="mkt-kpi-strip mb-3">
                        <div>
                            <div class="mkt-kv-label">{{ __('จำนวนกำลังพลที่ต้องการ') }}</div>
                            <div class="fs-5 fw-bold" style="color: var(--mkt-navy);">
                                {{ $survey->guard_headcount ? ($survey->guard_headcount . ' ' . __('นาย')) : __('รอสายตรวจบันทึก') }}
                            </div>
                        </div>
                        <div>
                            <div class="mkt-kv-label">{{ __('กะการทำงาน') }}</div>
                            <div class="mkt-kv-value">{{ $survey->shift_info ?: '-' }}</div>
                        </div>
                        <div>
                            <div class="mkt-kv-label">{{ __('สายตรวจผู้รับผิดชอบ') }}</div>
                            <div class="mkt-kv-value">{{ $survey->patrolUser->name ?? __('ยังไม่มอบหมาย') }}</div>
                        </div>
                    </div>

                    <div class="mkt-doc-section">
                        <div class="mkt-doc-heading"><i class="ti ti-building"></i> {{ __('ข้อมูลลูกค้าและสถานที่ปฏิบัติงาน') }}</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ชื่อหน่วยงาน') }}</div>
                                <div class="mkt-kv-value">{{ $survey->establishment_name ?: '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ประเภทหน่วยงาน') }}</div>
                                <div class="mkt-kv-value">{{ filled($survey->establishment_type) ? __($survey->establishment_type) : '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('ตัวแทนผู้ว่าจ้าง') }}</div>
                                <div class="mkt-kv-value">{{ $survey->employer_representative ?: '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('เบอร์โทรติดต่อ') }}</div>
                                <div class="mkt-kv-value">{{ $survey->contact_phone ?: ($survey->representative_phone ?: '-') }}</div>
                            </div>
                            <div class="col-12">
                                <div class="mkt-kv-label">{{ __('สถานที่ปฏิบัติงาน') }}</div>
                                <div class="mkt-kv-value">{{ $survey->location ?: '-' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mkt-doc-section">
                        <div class="mkt-doc-heading"><i class="ti ti-shield-check"></i> {{ __('ผลสำรวจหน้างานและอุปกรณ์เบื้องต้น') }}</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('จุดพิเศษหน้างาน') }}</div>
                                <div class="mkt-kv-value">{{ $survey->special_points ?: __('ไม่มีจุดพิเศษเพิ่มเติม') }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('อุปกรณ์เบื้องต้นที่สายตรวจแนะนำ') }}</div>
                                <div class="mkt-kv-value">{{ $survey->equipment_notes ?: __('รอสายตรวจบันทึกรายการอุปกรณ์') }}</div>
                            </div>
                            <div class="col-12">
                                <div class="mkt-kv-label">{{ __('หมายเหตุและสภาพแวดล้อมหน้างานจากสายตรวจ') }}</div>
                                <div class="mkt-kv-value">{{ $survey->survey_result_notes ?: '-' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mkt-doc-section">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="mkt-doc-heading mb-0"><i class="ti ti-map-pin"></i> {{ __('ตำแหน่งพิกัดและการนัดหมาย') }}</div>
                            @if ($mapQuery)
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-xs btn-outline-primary">
                                    <i class="ti ti-map me-1"></i> {{ __('เปิดตำแหน่งบนแผนที่') }}
                                </a>
                            @endif
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('พิกัด GPS') }}</div>
                                <div class="mkt-kv-value">{{ $survey->latitude ? ($survey->latitude . ', ' . $survey->longitude) : __('ยังไม่ได้ระบุพิกัด GPS') }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('วันเวลานัด / ส่งผลสำรวจ') }}</div>
                                <div class="mkt-kv-value">
                                    {{ __('นัด') }}: {{ $survey->appointment_at?->format('d/m/Y H:i') ?: '-' }}
                                    <span class="text-muted mx-1">|</span>
                                    {{ __('ส่งผล') }}: {{ $survey->patrol_submitted_at?->format('d/m/Y H:i') ?: '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (4 cols): Sticky OP Actions + Timeline --}}
        <div class="col-lg-4">
            <div class="mkt-sticky-rail">
                <div class="card mkt-card border-primary mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-bolt me-1 text-primary"></i> {{ __('การดำเนินการของฝ่ายปฏิบัติการ') }}
                        </h6>
                    </div>
                    <div class="card-body">
                        @if (in_array($survey->status, ['draft', 'requested', 'scheduled'], true))
                            <h6 class="fw-bold small text-primary mb-2">{{ __('มอบหมายสายตรวจในพื้นที่ใกล้เคียง') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.survey.assign-patrol', $survey->id) }}">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small">{{ __('เลือกสายตรวจ') }} <span class="text-danger">*</span></label>
                                    <select name="patrol_user_id" class="form-control form-control-sm basic-select" required>
                                        <option value="">-- {{ __('เลือกสายตรวจ') }} --</option>
                                        @foreach ($patrolUsers as $pu)
                                            <option value="{{ $pu->id }}" @selected((int)$survey->patrol_user_id === (int)$pu->id)>{{ $pu->name }} ({{ $pu->type }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">{{ __('วัน-เวลานัดเข้าสำรวจ') }}</label>
                                    <input type="datetime-local" name="appointment_at" class="form-control form-control-sm" value="{{ $survey->appointment_at?->format('Y-m-d\TH:i') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">{{ __('คำสั่งเพิ่มเติม') }}</label>
                                    <input type="text" name="note" class="form-control form-control-sm" placeholder="{{ __('ระบุจุดที่ต้องตรวจสอบ...') }}">
                                </div>
                                <button type="submit" class="btn btn-primary w-100"><i class="ti ti-user-check me-1"></i> {{ __('มอบหมายสายตรวจ') }}</button>
                            </form>
                        @endif

                        @if ($survey->status === 'patrol_assigned')
                            <div class="mkt-section-box-muted mb-2">
                                <div class="small fw-bold text-dark mb-1"><i class="ti ti-user-check me-1 text-primary"></i> {{ __('มอบหมายสายตรวจเรียบร้อยแล้ว') }}</div>
                                <div class="small text-muted">{{ __('ผู้รับผิดชอบ') }}: <strong>{{ $survey->patrolUser->name ?? '-' }}</strong></div>
                                @if ($survey->appointment_at)
                                    <div class="small text-muted">{{ __('เวลานัด') }}: {{ $survey->appointment_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </div>
                            <details class="small mt-2">
                                <summary class="text-muted" style="cursor:pointer;">{{ __('เปลี่ยนสายตรวจที่มอบหมาย') }}</summary>
                                <form method="POST" action="{{ route('marketing.workflow.survey.assign-patrol', $survey->id) }}" class="mt-2 pt-2 border-top">
                                    @csrf
                                    <div class="mb-2">
                                        <select name="patrol_user_id" class="form-control form-control-sm" required>
                                            <option value="">-- {{ __('เลือกสายตรวจใหม่') }} --</option>
                                            @foreach ($patrolUsers as $pu)
                                                <option value="{{ $pu->id }}" @selected((int)$survey->patrol_user_id === (int)$pu->id)>{{ $pu->name }} ({{ $pu->type }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <input type="datetime-local" name="appointment_at" class="form-control form-control-sm" value="{{ $survey->appointment_at?->format('Y-m-d\TH:i') }}">
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">{{ __('บันทึกการเปลี่ยนสายตรวจ') }}</button>
                                </form>
                            </details>
                        @endif

                        @if ($survey->status === 'patrol_completed')
                            <h6 class="fw-bold small text-success mb-2">{{ __('ตรวจสอบความครบถ้วนของผลสำรวจ') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.survey.op-review', $survey->id) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <input type="text" name="op_review_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}">
                                <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('ผลสำรวจครบถ้วน — ส่งให้การตลาด') }}</button>
                            </form>

                            <details class="mkt-reject-disclosure">
                                <summary><i class="ti ti-arrow-back-up"></i> {{ __('ข้อมูลไม่ครบถ้วน — ตีกลับสายตรวจ') }}</summary>
                                <form method="POST" action="{{ route('marketing.workflow.survey.op-review', $survey->id) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="return">
                                    <textarea name="op_review_note" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุข้อมูลที่ขาดเพื่อให้สายตรวจไปเก็บเพิ่ม *') }}" required></textarea>
                                    <button type="submit" class="btn btn-sm btn-danger w-100">{{ __('ยืนยันตีกลับสายตรวจ') }}</button>
                                </form>
                            </details>
                        @endif

                        @if ($survey->status === 'in_progress' || $survey->status === 'patrol_returned')
                            <div class="alert alert-warning py-2 small mb-0">
                                {{ __('รอสายตรวจบันทึกและส่งผลสำรวจกลับมาให้ตรวจสอบ') }} (<strong>{{ $survey->patrolUser->name ?? '-' }}</strong>)
                            </div>
                        @endif

                        @if ($survey->status === 'returned')
                            <div class="mkt-done-banner">
                                <i class="ti ti-circle-check me-1"></i> {{ __('ส่งผลสำรวจที่ผ่านการตรวจสอบให้ฝ่ายการตลาดเรียบร้อยแล้ว') }}
                            </div>
                        @endif
                    </div>
                </div>

                @include('marketing.partials.workflow-timeline', ['subjectType' => 'site_survey', 'subjectId' => $survey->id])
            </div>
        </div>
    </div>
    </div>
@endsection
