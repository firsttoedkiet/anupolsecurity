@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบสำรวจหน้างาน') }} — {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        @if (in_array(Auth::user()->type ?? '', ['super admin', 'owner'], true) || Gate::check('manage marketing workspace'))
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานระหว่างแผนก') }}</a></li>
        @endif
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
                            @if (filled($survey->establishment_policy))
                                <div class="col-md-6">
                                    <div class="mkt-kv-label">{{ __('ธุรกิจ') }}</div>
                                    <div class="mkt-kv-value">{{ $survey->establishment_policy }}</div>
                                </div>
                            @endif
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
                                    {{ __('นัด') }}: {{ btDate($survey->appointment_at, 'd/m/Y H:i') ?: ($survey->survey_date ? dateFormatThaiBuddhist($survey->survey_date->format('Y-m-d')) : '-') }}
                                    <span class="text-muted mx-1">|</span>
                                    {{ __('ส่งผล') }}: {{ btDate($survey->patrol_submitted_at, 'd/m/Y H:i') ?: '-' }}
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
                        @if ($survey->status === 'draft')
                            <div class="alert alert-secondary py-2 small mb-3">
                                <i class="ti ti-file-pencil me-1"></i> {{ __('ใบสำรวจนี้อยู่ในสถานะฉบับร่าง ยังไม่ได้ส่งคำขอไปยังฝ่ายปฏิบัติการ') }}
                            </div>
                            <a href="{{ route('site-survey-info.edit', $survey->id) }}" class="btn btn-outline-secondary w-100 mb-2">
                                <i class="ti ti-edit me-1"></i> {{ __('แก้ไขแบบร่าง') }}
                            </a>
                            <form id="cmk_submit_draft_to_op_form" method="POST" action="{{ route('marketing.v24.survey.submit-draft', $survey->id) }}">
                                @csrf
                                <input type="hidden" name="note" id="cmk_submit_draft_note" value="">
                                <button type="button"
                                    class="btn btn-success w-100"
                                    data-cmk-confirm-form="cmk_submit_draft_to_op_form"
                                    data-cmk-confirm-title="{{ __('ยืนยันการส่งต่อให้ฝ่ายปฏิบัติการ') }}"
                                    data-cmk-confirm-message="{{ __('ระบบจะเปลี่ยนสถานะใบสำรวจนี้จากฉบับร่างเป็นรอฝ่ายปฏิบัติการมอบหมายสายตรวจ และส่งการแจ้งเตือนไปยังฝ่ายปฏิบัติการทันที ต้องการดำเนินการต่อหรือไม่?') }}"
                                    data-cmk-confirm-btn="{{ __('ยืนยันส่งต่อฝ่ายปฏิบัติการ') }}"
                                    data-cmk-confirm-btn-class="btn-success">
                                    <i class="ti ti-send me-1"></i> {{ __('ส่งต่อให้ฝ่ายปฏิบัติการ') }}
                                </button>
                            </form>
                        @elseif (in_array($survey->status, ['requested', 'scheduled'], true))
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
                                <a href="{{ route('marketing.v24.quotation.show', $survey->quotation_id) }}" data-ref-preview="{{ route('marketing.v24.reference-preview', ['quotation', $survey->quotation_id]) }}" class="btn btn-primary w-100">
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

    {{-- CMK-14: Bootstrap Confirmation Modal for Workflow Actions --}}
    <div class="modal fade" id="cmkSurveyConfirmModal" tabindex="-1" aria-labelledby="cmkSurveyConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="cmkSurveyConfirmModalLabel">{{ __('ยืนยันการดำเนินการ') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <p id="cmkSurveyConfirmMessage" class="mb-3"></p>
                    <div>
                        <label for="cmkSurveyConfirmNoteInput" class="form-label small text-muted">{{ __('หมายเหตุเพิ่มเติม (ถ้ามี)') }}</label>
                        <textarea id="cmkSurveyConfirmNoteInput" class="form-control" rows="2" placeholder="{{ __('ระบุหมายเหตุถึงฝ่ายปฏิบัติการ (ไม่บังคับ)') }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                    <button type="button" id="cmkSurveyConfirmAcceptBtn" class="btn btn-success">
                        <i class="ti ti-check me-1"></i>{{ __('ยืนยัน') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @include('marketing.partials.reference-preview-modal')
@endsection

@push('script-page')
<script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('cmkSurveyConfirmModal');
            var titleEl = document.getElementById('cmkSurveyConfirmModalLabel');
            var msgEl = document.getElementById('cmkSurveyConfirmMessage');
            var noteInput = document.getElementById('cmkSurveyConfirmNoteInput');
            var acceptBtn = document.getElementById('cmkSurveyConfirmAcceptBtn');
            var pendingFormId = null;

            if (!modalEl || !acceptBtn) return;

            document.querySelectorAll('[data-cmk-confirm-form]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    pendingFormId = trigger.getAttribute('data-cmk-confirm-form');
                    if (titleEl) titleEl.textContent = trigger.getAttribute('data-cmk-confirm-title') || '{{ __('ยืนยันการดำเนินการ') }}';
                    if (msgEl) msgEl.textContent = trigger.getAttribute('data-cmk-confirm-message') || '';
                    if (noteInput) noteInput.value = '';
                    var btnLabel = trigger.getAttribute('data-cmk-confirm-btn') || '{{ __('ยืนยัน') }}';
                    var btnClass = trigger.getAttribute('data-cmk-confirm-btn-class') || 'btn-success';
                    acceptBtn.className = 'btn ' + btnClass;
                    acceptBtn.innerHTML = '<i class="ti ti-check me-1"></i>' + btnLabel;

                    if (window.bootstrap && window.bootstrap.Modal) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                });
            });

            acceptBtn.addEventListener('click', function () {
                if (!pendingFormId) return;
                var form = document.getElementById(pendingFormId);
                if (!form) return;
                var hiddenNote = form.querySelector('input[name="note"]');
                if (hiddenNote && noteInput) {
                    hiddenNote.value = noteInput.value.trim();
                }
                acceptBtn.disabled = true;
                form.submit();
            });
        });
    })();
</script>
@endpush
