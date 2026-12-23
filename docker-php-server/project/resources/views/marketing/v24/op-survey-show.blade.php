@extends('layouts.app')
@section('page-title')
    {{ __('จัดการใบสำรวจหน้างาน (OP)') }} — {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('operations.v24.surveys.index') }}">{{ __('คำขอสำรวจหน้างาน (OP)') }}</a></li>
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
            'returned' => [__('ผ่านการตรวจสอบแล้ว (ส่ง MK แล้ว)'), 'success'],
        ];
        [$stLbl, $stColor] = $stMap[$survey->status] ?? [$survey->status, 'secondary'];
        $mapQuery = ($survey->latitude && $survey->longitude) ? ($survey->latitude . ',' . $survey->longitude) : ($survey->location ?: $survey->establishment_name);
    @endphp

    <div class="mkt-page">
    <div class="row g-3">
        {{-- Left Column (8 cols): 7 Numbered Survey Sections --}}
        <div class="col-lg-8">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="badge bg-dark me-1">ฝ่ายปฏิบัติการ (OP)</span>
                        <h5 class="d-inline mb-0">ใบสำรวจหน้างาน {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</h5>
                        <div class="small text-muted mt-1">{{ $survey->establishment_name ?: '-' }}</div>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <span class="badge bg-{{ $stColor }} fs-6">{{ $stLbl }}</span>
                        <a href="{{ route('site-survey-info.print', $survey->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบสำรวจ') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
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

                    <div class="border rounded p-3 mb-3">
                        <h6 class="fw-bold text-primary mb-2"><span class="badge bg-primary me-2">04</span> ข้อมูลอุปกรณ์เบื้องต้น</h6>
                        <div class="small">{{ $survey->equipment_notes ?: 'รอสายตรวจบันทึกรายการอุปกรณ์' }}</div>
                    </div>

                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="fw-bold text-primary mb-0"><span class="badge bg-primary me-2">05</span> แผนที่และพิกัด</h6>
                            @if ($mapQuery)
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-xs btn-outline-info">เปิดแผนที่</a>
                            @endif
                        </div>
                        <div class="small text-muted">{{ $survey->latitude ? ($survey->latitude . ', ' . $survey->longitude) : 'ยังไม่ได้ระบุพิกัด' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (4 cols): OP Actions (Assign Patrol / Review Completeness) + Timeline --}}
        <div class="col-lg-4">
            <div class="card mkt-card border-primary mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="ti ti-bolt me-1 text-primary"></i> {{ __('การดำเนินการของฝ่ายปฏิบัติการ (OP)') }}</h6>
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
                        <details class="small">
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
                        <form method="POST" action="{{ route('marketing.workflow.survey.op-review', $survey->id) }}" class="mb-3">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <input type="text" name="op_review_note" class="form-control form-control-sm mb-2" placeholder="{{ __('หมายเหตุ OP (ไม่บังคับ)') }}">
                            <button type="submit" class="btn btn-success w-100"><i class="ti ti-circle-check me-1"></i> {{ __('ครบถ้วน — ส่งผลให้การตลาด') }}</button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('marketing.workflow.survey.op-review', $survey->id) }}">
                            @csrf
                            <input type="hidden" name="decision" value="return">
                            <input type="text" name="op_review_note" class="form-control form-control-sm mb-2" placeholder="{{ __('ระบุข้อมูลที่ขาดเพื่อส่งกลับสายตรวจ *') }}" required>
                            <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-arrow-back-up me-1"></i> {{ __('ไม่ครบถ้วน — ตีกลับสายตรวจ') }}</button>
                        </form>
                    @endif

                    @if ($survey->status === 'in_progress' || $survey->status === 'patrol_returned')
                        <div class="alert alert-warning py-2 small mb-0">
                            {{ __('รอสายตรวจบันทึกและส่งผลสำรวจกลับมาให้ OP ตรวจสอบ') }} (<strong>{{ $survey->patrolUser->name ?? '-' }}</strong>)
                        </div>
                    @endif

                    @if ($survey->status === 'returned')
                        <div class="alert alert-success py-2 small mb-0">
                            <i class="ti ti-circle-check me-1"></i> {{ __('ส่งผลสำรวจที่ผ่านการตรวจสอบให้ฝ่ายการตลาดเรียบร้อยแล้ว') }}
                        </div>
                    @endif
                </div>
            </div>

            @include('marketing.partials.workflow-timeline', ['subjectType' => 'site_survey', 'subjectId' => $survey->id])
        </div>
    </div>
    </div>
@endsection
