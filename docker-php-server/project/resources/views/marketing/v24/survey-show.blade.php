@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบสำรวจหน้างาน') }} — {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานการตลาด') }}</a></li>
        <li class="breadcrumb-item active">{{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</li>
    </ul>
@endsection
@section('content')
    @php
        $stMap = [
            'draft' => [__('ฉบับร่าง'), 'secondary'],
            'requested' => [__('รอ OP มอบหมายสายตรวจ'), 'warning'],
            'scheduled' => [__('นัดหมายแล้ว'), 'info'],
            'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'primary'],
            'in_progress' => [__('สายตรวจกำลังลงพื้นที่'), 'warning'],
            'patrol_completed' => [__('สายตรวจส่งผลแล้ว — รอ OP ตรวจ'), 'info'],
            'patrol_returned' => [__('OP ส่งกลับสายตรวจแก้ไข'), 'danger'],
            'returned' => [__('ผลสำรวจผ่านการตรวจสอบแล้ว'), 'success'],
        ];
        [$stLbl, $stColor] = $stMap[$survey->status] ?? [$survey->status, 'secondary'];
        $mapQuery = ($survey->latitude && $survey->longitude) ? ($survey->latitude . ',' . $survey->longitude) : ($survey->location ?: $survey->establishment_name);
    @endphp

    <div class="mkt-page">
    <div class="row g-3">
        {{-- Left Column (8 cols): 7 Numbered Survey Sections (Demo v24 Structure) --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0"><i class="ti ti-clipboard-list me-1 text-primary"></i> {{ __('ใบสำรวจหน้างาน') }} {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</h5>
                        <small class="text-muted">{{ $survey->establishment_name ?: '-' }}</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge bg-{{ $stColor }} fs-6">{{ $stLbl }}</span>
                        <a href="{{ route('site-survey-info.print', $survey->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('ตัวอย่างเอกสาร') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if ($survey->op_review_status === 'rejected' && $survey->op_review_note)
                        <div class="alert alert-danger mb-3">
                            <strong>หมายเหตุที่ OP ส่งกลับให้สายตรวจแก้ไข:</strong> {{ $survey->op_review_note }}
                        </div>
                    @endif

                    {{-- 01 ข้อมูลลูกค้าเบื้องต้น --}}
                    <div class="border rounded p-3 mb-3">
                        <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">01</span> ข้อมูลลูกค้าเบื้องต้น</h6>
                        <div class="row g-2 small">
                            <div class="col-md-6"><strong>ชื่อหน่วยงาน:</strong> {{ $survey->establishment_name ?: '-' }}</div>
                            <div class="col-md-6"><strong>ประเภทหน่วยงาน:</strong> {{ $survey->establishment_type ?: '-' }}</div>
                            <div class="col-md-6"><strong>ตัวแทนผู้ว่าจ้าง:</strong> {{ $survey->employer_representative ?: '-' }}</div>
                            <div class="col-md-6"><strong>เบอร์โทรติดต่อ:</strong> {{ $survey->contact_phone ?: ($survey->representative_phone ?: '-') }}</div>
                            <div class="col-12"><strong>สถานที่ปฏิบัติงาน:</strong> {{ $survey->location ?: '-' }}</div>
                        </div>
                    </div>

                    {{-- 02 จำนวนกำลังพล & 03 จุดพิเศษ --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">02</span> จำนวนกำลังพลที่ต้องการ</h6>
                                <div class="fs-4 fw-bold text-dark">{{ $survey->guard_headcount ? ($survey->guard_headcount . ' นาย') : 'รอสายตรวจบันทึก' }}</div>
                                <div class="small text-muted mt-1">กะการทำงาน: {{ $survey->shift_info ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">03</span> จุดพิเศษหน้างาน</h6>
                                <div class="small">{{ $survey->special_points ?: 'ไม่มีจุดพิเศษเพิ่มเติม' }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- 04 ข้อมูลอุปกรณ์เบื้องต้น --}}
                    <div class="border rounded p-3 mb-3">
                        <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">04</span> ข้อมูลอุปกรณ์เบื้องต้น</h6>
                        <div class="small">{{ $survey->equipment_notes ?: 'รอสายตรวจบันทึกรายการอุปกรณ์' }}</div>
                    </div>

                    {{-- 05 แผนที่ & พิกัด --}}
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-primary mb-0"><span class="badge bg-primary me-2">05</span> แผนที่สถานที่ตั้งหน่วยงาน</h6>
                            @if ($mapQuery)
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-xs btn-outline-info">
                                    <i class="ti ti-map me-1"></i> เปิดตำแหน่งบนแผนที่
                                </a>
                            @endif
                        </div>
                        <div class="small text-muted">
                            พิกัด: {{ $survey->latitude ? ($survey->latitude . ', ' . $survey->longitude) : 'ยังไม่ได้ระบุพิกัด GPS' }}
                        </div>
                    </div>

                    {{-- 06 หมายเหตุเพิ่มเติม & 07 ผู้สำรวจข้อมูล --}}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">06</span> หมายเหตุ / รายละเอียดเพิ่มเติม</h6>
                                <div class="small">{{ $survey->survey_result_notes ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">07</span> ผู้สำรวจข้อมูล (สายตรวจ)</h6>
                                <div class="small"><strong>สายตรวจผู้รับผิดชอบ:</strong> {{ $survey->patrolUser->name ?? ($survey->surveyor_name ?: '-') }}</div>
                                <div class="small text-muted">วันเวลานัด: {{ $survey->appointment_at?->format('d/m/Y H:i') ?: '-' }}</div>
                                <div class="small text-muted">ส่งผลเมื่อ: {{ $survey->patrol_submitted_at?->format('d/m/Y H:i') ?: '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (4 cols): Marketing-ONLY Status Tracking + Workflow Timeline --}}
        <div class="col-lg-4">
            <div class="card mkt-card border-primary mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="ti ti-eye me-1 text-primary"></i> {{ __('สถานะการดำเนินงาน (มุมมองการตลาด)') }}</h6>
                </div>
                <div class="card-body">
                    @if (in_array($survey->status, ['draft', 'requested', 'scheduled'], true))
                        <div class="alert alert-warning py-2 small mb-2">
                            <i class="ti ti-clock me-1"></i> {{ __('ส่งคำขอไปยังฝ่ายปฏิบัติการ (OP) แล้ว — อยู่ระหว่างรอ OP มอบหมายสายตรวจลงพื้นที่') }}
                        </div>
                        <div class="small text-muted">{{ __('การมอบหมายสายตรวจและตรวจสอบผลสำรวจจะดำเนินการในส่วนงานของฝ่ายปฏิบัติการ (OP)') }}</div>
                    @elseif (in_array($survey->status, ['patrol_assigned', 'in_progress', 'patrol_returned'], true))
                        <div class="alert alert-info py-2 small mb-2">
                            <i class="ti ti-map-pin me-1"></i> {{ __('OP มอบหมายสายตรวจแล้ว') }} (<strong>{{ $survey->patrolUser->name ?? '-' }}</strong>) — {{ __('อยู่ระหว่างลงพื้นที่เก็บข้อมูล') }}
                        </div>
                    @elseif ($survey->status === 'patrol_completed')
                        <div class="alert alert-info py-2 small mb-2">
                            <i class="ti ti-clipboard-check me-1"></i> {{ __('สายตรวจส่งผลสำรวจแล้ว — อยู่ระหว่างรอฝ่ายปฏิบัติการ (OP) ตรวจสอบความครบถ้วนก่อนส่งกลับการตลาด') }}
                        </div>
                    @elseif ($survey->status === 'returned')
                        <div class="mkt-done-banner mb-3">
                            <i class="ti ti-circle-check me-1"></i> {{ __('OP ตรวจสอบผลสำรวจครบถ้วนและส่งกลับให้ฝ่ายการตลาดแล้ว') }}
                        </div>
                        @if ($survey->quotation_id)
                            <div class="small text-muted mb-2">{{ __('ออกใบเสนอราคาจากใบสำรวจนี้เรียบร้อยแล้ว') }}</div>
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
@endsection
