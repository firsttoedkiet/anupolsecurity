@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบสำรวจหน้างาน') }} — {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานระหว่างแผนก') }}</a></li>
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
            'patrol_completed' => [__('รอฝ่ายปฏิบัติการตรวจผลสำรวจ'), 'mkt-pill-info'],
            'patrol_returned' => [__('ฝ่ายปฏิบัติการส่งกลับสายตรวจแก้ไข'), 'mkt-pill-danger'],
            'returned' => [__('ผลสำรวจผ่านการตรวจสอบแล้ว'), 'mkt-pill-success'],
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
                @foreach ([1 => __('ส่งคำขอสำรวจ'), 2 => __('สายตรวจลงพื้นที่'), 3 => __('ฝ่ายปฏิบัติการตรวจผล'), 4 => __('พร้อมจัดทำใบเสนอราคา')] as $sIdx => $sLbl)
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
        {{-- Left Column (8 cols): Clean Single-Sheet Document Layout --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                                <i class="ti ti-clipboard-list me-1 text-primary"></i>
                                {{ __('ใบสำรวจหน้างาน') }} {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
                            </h5>
                            <span class="mkt-pill {{ $stPill }}">{{ $stLbl }}</span>
                        </div>
                        <small class="text-muted">{{ $survey->establishment_name ?: '-' }}</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <a href="{{ route('site-survey-info.print', $survey->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบสำรวจ') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if ($survey->op_review_status === 'rejected' && $survey->op_review_note)
                        <div class="alert alert-danger py-2 mb-3 small">
                            <strong>{{ __('หมายเหตุที่ฝ่ายปฏิบัติการส่งกลับให้สายตรวจแก้ไข') }}:</strong> {{ $survey->op_review_note }}
                        </div>
                    @endif

                    {{-- Key Summary Strip --}}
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
                            <div class="mkt-kv-value">{{ $survey->patrolUser->name ?? ($survey->surveyor_name ?: __('ยังไม่มอบหมาย')) }}</div>
                        </div>
                    </div>

                    {{-- Section: ข้อมูลลูกค้าและสถานที่ --}}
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

                    {{-- Section: จุดพิเศษและอุปกรณ์ --}}
                    <div class="mkt-doc-section">
                        <div class="mkt-doc-heading"><i class="ti ti-shield-check"></i> {{ __('รายละเอียดหน้างานและอุปกรณ์เบื้องต้น') }}</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('จุดพิเศษหน้างาน') }}</div>
                                <div class="mkt-kv-value">{{ $survey->special_points ?: __('ไม่มีจุดพิเศษเพิ่มเติม') }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="mkt-kv-label">{{ __('อุปกรณ์เบื้องต้นที่แนะนำ') }}</div>
                                <div class="mkt-kv-value">{{ $survey->equipment_notes ?: __('รอสายตรวจบันทึกรายการอุปกรณ์') }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- Section: พิกัดและหมายเหตุ --}}
                    <div class="mkt-doc-section">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="mkt-doc-heading mb-0"><i class="ti ti-map-pin"></i> {{ __('ตำแหน่งพิกัดและหมายเหตุเพิ่มเติม') }}</div>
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
                            <div class="col-12">
                                <div class="mkt-kv-label">{{ __('หมายเหตุจากสายตรวจ') }}</div>
                                <div class="mkt-kv-value">{{ $survey->survey_result_notes ?: '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (4 cols): Sticky Status & Next Action + Timeline --}}
        <div class="col-lg-4">
            <div class="mkt-sticky-rail">
                <div class="card mkt-card border-primary mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-bolt me-1 text-primary"></i> {{ __('การดำเนินการขั้นถัดไป') }}
                        </h6>
                    </div>
                    <div class="card-body">
                        @if (in_array($survey->status, ['draft', 'requested', 'scheduled'], true))
                            <div class="alert alert-warning py-2 small mb-2">
                                <i class="ti ti-clock me-1"></i> {{ __('ส่งคำขอไปยังฝ่ายปฏิบัติการแล้ว อยู่ระหว่างรอมอบหมายสายตรวจลงพื้นที่') }}
                            </div>
                            <div class="small text-muted">{{ __('เมื่อฝ่ายปฏิบัติการตรวจสอบผลสำรวจเรียบร้อย ปุ่มสร้างใบเสนอราคาจะแสดงที่นี่') }}</div>
                        @elseif (in_array($survey->status, ['patrol_assigned', 'in_progress', 'patrol_returned'], true))
                            <div class="alert alert-info py-2 small mb-0">
                                <i class="ti ti-map-pin me-1"></i> {{ __('มอบหมายสายตรวจแล้ว') }} (<strong>{{ $survey->patrolUser->name ?? '-' }}</strong>) — {{ __('อยู่ระหว่างลงพื้นที่เก็บข้อมูล') }}
                            </div>
                        @elseif ($survey->status === 'patrol_completed')
                            <div class="alert alert-info py-2 small mb-0">
                                <i class="ti ti-clipboard-check me-1"></i> {{ __('สายตรวจส่งผลสำรวจแล้ว อยู่ระหว่างรอฝ่ายปฏิบัติการตรวจสอบความครบถ้วน') }}
                            </div>
                        @elseif ($survey->status === 'returned')
                            <div class="mkt-done-banner mb-3">
                                <i class="ti ti-circle-check me-1"></i> {{ __('ผลสำรวจผ่านการตรวจสอบและส่งกลับฝ่ายการตลาดเรียบร้อยแล้ว') }}
                            </div>
                            @if ($survey->quotation_id)
                                <a href="{{ route('marketing.v24.quotation.show', $survey->quotation_id) }}" class="btn btn-primary w-100">
                                    <i class="ti ti-file-text me-1"></i> {{ __('เปิดใบเสนอราคาที่สร้างไว้') }}
                                </a>
                            @else
                                <a href="{{ route('quotation.create', ['survey' => $survey->id]) }}" class="btn btn-success w-100">
                                    <i class="ti ti-file-plus me-1"></i> {{ __('สร้างใบเสนอราคาจากผลสำรวจ') }}
                                </a>
                            @endif
                        @endif
                    </div>
                </div>

                @include('marketing.partials.workflow-timeline', ['subjectType' => 'site_survey', 'subjectId' => $survey->id])
            </div>
        </div>
    </div>
    </div>
@endsection
