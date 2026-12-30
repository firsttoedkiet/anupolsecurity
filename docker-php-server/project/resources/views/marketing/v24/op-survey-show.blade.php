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
        $canOperate = \App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff(auth()->user());
        $stMap = [
            'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
            'requested' => [__('รอฝ่ายปฏิบัติการมอบหมายสายตรวจ'), 'mkt-pill-warning'],
            'scheduled' => [__('นัดหมายเข้าสำรวจแล้ว'), 'mkt-pill-info'],
            'patrol_assigned' => [__('รอสายตรวจรับงาน'), 'mkt-pill-warning'],
            'in_progress' => [__('สายตรวจรับงานแล้ว'), 'mkt-pill-info'],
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
        $formatThaiDateTime = static function ($dt): string {
            if (!$dt) {
                return '-';
            }
            return sprintf('%02d/%02d/%d %s น.', $dt->day, $dt->month, $dt->year + 543, $dt->format('H:i'));
        };
        $apptDateVal = $survey->appointment_at?->format('Y-m-d') ?? '';
        $apptHourVal = $survey->appointment_at?->format('H') ?? '09';
        $apptMinVal = $survey->appointment_at?->format('i') ?? '00';
        $minuteChoices = ['00', '15', '30', '45'];
        if (!in_array($apptMinVal, $minuteChoices, true)) {
            $minuteChoices[] = $apptMinVal;
            sort($minuteChoices);
        }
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
                            @if (is_array($survey->equipment_items) && count($survey->equipment_items) > 0)
                                <div class="col-12">
                                    <div class="mkt-kv-label mb-1">{{ __('รายการอุปกรณ์ที่สายตรวจเลือกจากคลัง') }}</div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 50px;" class="text-center">#</th>
                                                    <th>{{ __('รายการอุปกรณ์') }}</th>
                                                    <th style="width: 100px;" class="text-center">{{ __('จำนวน') }}</th>
                                                    <th style="width: 90px;" class="text-center">{{ __('หน่วย') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($survey->equipment_items as $eqIdx => $eqItem)
                                                    <tr>
                                                        <td class="text-center">{{ $eqIdx + 1 }}</td>
                                                        <td>{{ $eqItem['name'] ?? '-' }}</td>
                                                        <td class="text-center fw-semibold">{{ (int) ($eqItem['quantity'] ?? 1) }}</td>
                                                        <td class="text-center">{{ $eqItem['unit'] ?? __('ชิ้น') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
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
                                    {{ __('นัด') }}: {{ btDate($survey->appointment_at, 'd/m/Y H:i') ?: '-' }}
                                    <span class="text-muted mx-1">|</span>
                                    {{ __('ส่งผล') }}: {{ btDate($survey->patrol_submitted_at, 'd/m/Y H:i') ?: '-' }}
                                </div>
                            </div>
                            @if ($survey->patrol_user_id)
                                <div class="col-md-6">
                                    <div class="mkt-kv-label">{{ __('มอบหมายเมื่อ') }}</div>
                                    <div class="mkt-kv-value">{{ btDate($survey->patrol_assigned_at, 'd/m/Y H:i') ?: '-' }}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mkt-kv-label">{{ __('สายตรวจรับงานเมื่อ') }}</div>
                                    <div class="mkt-kv-value">
                                        @if ($survey->needsPatrolAcceptance())
                                            {{ $survey->status === 'patrol_returned' ? __('รอสายตรวจรับงานแก้ไข') : __('รอสายตรวจรับงาน') }}
                                        @else
                                            {{ btDate($survey->patrol_accepted_at, 'd/m/Y H:i') ?: '-' }}
                                            {{-- ใบที่เคยส่งกลับแก้ไข เวลารับงานเป็นของรอบแก้ไข จึงไม่เทียบกับเวลามอบหมาย --}}
                                            @if ($survey->patrol_assigned_at && $survey->patrol_accepted_at && $survey->op_review_status !== 'rejected')
                                                <span class="text-muted">({{ __('ตอบรับใน :duration', ['duration' => $survey->patrol_assigned_at->locale('th')->diffForHumans($survey->patrol_accepted_at, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2])]) }})</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endif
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
                        @if (!$canOperate && $survey->status !== 'returned')
                            <div class="alert alert-info py-2 small mb-0">{{ __('ขั้นตอนนี้ดำเนินการโดยฝ่ายปฏิบัติการ') }}</div>
                        @endif
                        @if ($canOperate && in_array($survey->status, ['draft', 'requested', 'scheduled'], true))
                            <h6 class="fw-bold small text-primary mb-2">{{ __('มอบหมายสายตรวจในพื้นที่ใกล้เคียง') }}</h6>
                            <form method="POST" action="{{ route('marketing.workflow.survey.assign-patrol', $survey->id) }}" data-confirm-title="{{ __('ยืนยันมอบหมายสายตรวจ') }}" data-confirm-desc="{{ __('ระบบจะส่งงานสำรวจนี้และแจ้งเตือนไปยังสายตรวจที่เลือก') }}" data-confirm-label="{{ __('ยืนยันมอบหมาย') }}" data-confirm-class="btn-primary">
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
                                <div class="mb-2 js-thai-dt-group">
                                    <label class="form-label small">{{ __('วัน-เวลานัดเข้าสำรวจ (24 ชม.)') }}</label>
                                    <input type="hidden" name="appointment_at" class="js-thai-dt-hidden" value="{{ $survey->appointment_at?->format('Y-m-d H:i') }}">
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <input type="date" lang="th" class="form-control form-control-sm js-thai-dt-date" value="{{ $apptDateVal }}" aria-label="{{ __('วันที่นัดเข้าสำรวจ') }}">
                                        </div>
                                        <div class="col-3">
                                            <select class="form-select form-select-sm js-thai-dt-hour" aria-label="{{ __('ชั่วโมง') }}">
                                                @for ($h = 0; $h < 24; $h++)
                                                    @php $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
                                                    <option value="{{ $hh }}" @selected($apptHourVal === $hh)>{{ $hh }} {{ __('น.') }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div class="col-3">
                                            <select class="form-select form-select-sm js-thai-dt-minute" aria-label="{{ __('นาที') }}">
                                                @foreach ($minuteChoices as $mm)
                                                    <option value="{{ $mm }}" @selected($apptMinVal === $mm)>:{{ $mm }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-text small js-thai-dt-preview">
                                        @if ($survey->appointment_at)
                                            {{ __('เวลานัด') }}: {{ $formatThaiDateTime($survey->appointment_at) }}
                                        @else
                                            {{ __('ระบุวันที่และเวลาแบบ 24 ชั่วโมง (เช่น 09:00 น., 14:30 น.)') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">{{ __('คำสั่งเพิ่มเติม') }}</label>
                                    <input type="text" name="note" class="form-control form-control-sm" placeholder="{{ __('ระบุจุดที่ต้องตรวจสอบ...') }}">
                                </div>
                                <button type="submit" class="btn btn-primary w-100"><i class="ti ti-user-check me-1"></i> {{ __('มอบหมายสายตรวจ') }}</button>
                            </form>
                        @endif

                        @if ($survey->status === 'in_progress')
                            <div class="mkt-section-box-muted mb-2 small">
                                <div class="fw-bold text-dark"><i class="ti ti-user-check me-1 text-success"></i>{{ __('สายตรวจกำลังลงพื้นที่') }}</div>
                                @if ($survey->patrol_draft_saved_at)
                                    <div class="text-muted">{{ __('สายตรวจกำลังบันทึกแบบร่าง (อัปเดตล่าสุด :time)', ['time' => btDate($survey->patrol_draft_saved_at, 'd/m/Y H:i')]) }}</div>
                                @endif
                                <div class="text-muted">{{ __('ตรวจผลได้หลังสายตรวจกดส่งผลสำรวจ') }}</div>
                            </div>
                        @endif

                        @if ($canOperate && $survey->status === 'patrol_assigned')
                            <div class="mkt-section-box-muted mb-2">
                                <div class="small fw-bold text-dark mb-1"><i class="ti ti-user-check me-1 text-primary"></i> {{ __('มอบหมายสายตรวจเรียบร้อยแล้ว') }}</div>
                                <div class="small text-muted">{{ __('ผู้รับผิดชอบ') }}: <strong>{{ $survey->patrolUser->name ?? '-' }}</strong></div>
                                @if ($survey->appointment_at)
                                    <div class="small text-muted">{{ __('เวลานัด') }}: {{ btDate($survey->appointment_at, 'd/m/Y H:i') }}</div>
                                @endif
                            </div>
                            <details class="small mt-2">
                                <summary class="text-muted" style="cursor:pointer;">{{ __('เปลี่ยนสายตรวจที่มอบหมาย') }}</summary>
                                <form method="POST" action="{{ route('marketing.workflow.survey.assign-patrol', $survey->id) }}" class="mt-2 pt-2 border-top" data-confirm-title="{{ __('ยืนยันมอบหมายสายตรวจ') }}" data-confirm-desc="{{ __('ระบบจะส่งงานสำรวจนี้และแจ้งเตือนไปยังสายตรวจที่เลือก') }}" data-confirm-label="{{ __('ยืนยันมอบหมาย') }}" data-confirm-class="btn-primary">
                                    @csrf
                                    <div class="mb-2">
                                        <select name="patrol_user_id" class="form-control form-control-sm" required>
                                            <option value="">-- {{ __('เลือกสายตรวจใหม่') }} --</option>
                                            @foreach ($patrolUsers as $pu)
                                                <option value="{{ $pu->id }}" @selected((int)$survey->patrol_user_id === (int)$pu->id)>{{ $pu->name }} ({{ $pu->type }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-2 js-thai-dt-group">
                                        <label class="form-label small">{{ __('วัน-เวลานัดเข้าสำรวจใหม่ (24 ชม.)') }}</label>
                                        <input type="hidden" name="appointment_at" class="js-thai-dt-hidden" value="{{ $survey->appointment_at?->format('Y-m-d H:i') }}">
                                        <div class="row g-1">
                                            <div class="col-6">
                                                <input type="date" lang="th" class="form-control form-control-sm js-thai-dt-date" value="{{ $apptDateVal }}" aria-label="{{ __('วันที่นัดเข้าสำรวจ') }}">
                                            </div>
                                            <div class="col-3">
                                                <select class="form-select form-select-sm js-thai-dt-hour" aria-label="{{ __('ชั่วโมง') }}">
                                                    @for ($h = 0; $h < 24; $h++)
                                                        @php $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
                                                        <option value="{{ $hh }}" @selected($apptHourVal === $hh)>{{ $hh }} {{ __('น.') }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div class="col-3">
                                                <select class="form-select form-select-sm js-thai-dt-minute" aria-label="{{ __('นาที') }}">
                                                    @foreach ($minuteChoices as $mm)
                                                        <option value="{{ $mm }}" @selected($apptMinVal === $mm)>:{{ $mm }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-text small js-thai-dt-preview">
                                            @if ($survey->appointment_at)
                                                {{ __('เวลานัด') }}: {{ $formatThaiDateTime($survey->appointment_at) }}
                                            @else
                                                {{ __('ระบุวันที่และเวลาแบบ 24 ชั่วโมง (เช่น 09:00 น., 14:30 น.)') }}
                                            @endif
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">{{ __('บันทึกการเปลี่ยนสายตรวจ') }}</button>
                                </form>
                            </details>
                        @endif

                        @if ($canOperate && $survey->status === 'patrol_completed')
                            <h6 class="fw-bold small text-success mb-2">{{ __('ตรวจสอบความครบถ้วนของผลสำรวจ') }}</h6>
                            <p class="small text-muted mb-3">
                                {{ __('ฝ่ายปฏิบัติการสามารถตรวจสอบผลสำรวจที่สายตรวจส่งมา และเลือกยืนยันส่งกลับฝ่ายการตลาด หรือตีกลับให้สายตรวจแก้ไขเพิ่มเติมได้') }}
                            </p>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#opApproveSurveyModal">
                                    <i class="ti ti-circle-check me-1"></i> {{ __('ผลสำรวจครบถ้วน — ส่งให้การตลาด') }}
                                </button>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#opReturnSurveyModal">
                                    <i class="ti ti-arrow-back-up me-1"></i> {{ __('ข้อมูลไม่ครบถ้วน — ตีกลับสายตรวจ') }}
                                </button>
                            </div>
                        @endif

                        @if ($canOperate && in_array($survey->status, ['in_progress', 'patrol_returned'], true))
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

    @if ($canOperate && $survey->status === 'patrol_completed')
        {{-- CMK-14: Approve Survey Confirmation Modal --}}
        <div class="modal fade" id="opApproveSurveyModal" tabindex="-1" aria-labelledby="opApproveSurveyModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('marketing.workflow.survey.op-review', $survey->id) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="decision" value="approve">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-success" id="opApproveSurveyModalLabel">
                            <i class="ti ti-circle-check me-1"></i> {{ __('ยืนยันผลสำรวจครบถ้วนและส่งให้ฝ่ายการตลาด') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">
                            {{ __('เมื่อยืนยันแล้ว ผลสำรวจจะถูกส่งกลับไปยังฝ่ายการตลาดเพื่อใช้จัดทำใบเสนอราคาต่อไป') }}
                        </p>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">{{ __('หมายเหตุเพิ่มเติม (ไม่บังคับ)') }}</label>
                            <textarea name="op_review_note" rows="3" class="form-control" placeholder="{{ __('ระบุข้อเสนอแนะหรือหมายเหตุเพิ่มเติมถึงฝ่ายการตลาด...') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                        <button type="submit" class="btn btn-success">
                            <i class="ti ti-circle-check me-1"></i> {{ __('ยืนยันส่งให้ฝ่ายการตลาด') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- CMK-14: Return Survey to Patrol Confirmation Modal --}}
        <div class="modal fade" id="opReturnSurveyModal" tabindex="-1" aria-labelledby="opReturnSurveyModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('marketing.workflow.survey.op-review', $survey->id) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="decision" value="return">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-danger" id="opReturnSurveyModalLabel">
                            <i class="ti ti-arrow-back-up me-1"></i> {{ __('ยืนยันตีกลับใบสำรวจให้สายตรวจแก้ไข') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">
                            {{ __('ระบบจะแจ้งเตือนสายตรวจผู้รับผิดชอบให้นำใบสำรวจกลับไปเก็บข้อมูลเพิ่มเติมและส่งกลับมาตรวจสอบใหม่') }}
                        </p>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">{{ __('ระบุเหตุผล / ข้อมูลที่ต้องแก้ไข') }} <span class="text-danger">*</span></label>
                            <textarea name="op_review_note" rows="3" class="form-control" placeholder="{{ __('ระบุข้อมูลที่ขาดเพื่อให้สายตรวจไปเก็บเพิ่ม *') }}" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="ti ti-arrow-back-up me-1"></i> {{ __('ยืนยันตีกลับสายตรวจ') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    @include('marketing.partials.confirm-submit-modal')
@endsection
@push('script-page')
<script>
    (function () {
        function syncThaiDtGroup(group) {
            var dateInput = group.querySelector('.js-thai-dt-date');
            var hourSel = group.querySelector('.js-thai-dt-hour');
            var minSel = group.querySelector('.js-thai-dt-minute');
            var hidden = group.querySelector('.js-thai-dt-hidden');
            var preview = group.querySelector('.js-thai-dt-preview');
            if (!dateInput || !hourSel || !minSel || !hidden) return;
            var dVal = (dateInput.value || '').trim();
            if (!dVal) {
                hidden.value = '';
                if (preview) {
                    preview.textContent = '{{ __('ระบุวันที่และเวลาแบบ 24 ชั่วโมง (เช่น 09:00 น., 14:30 น.)') }}';
                }
                return;
            }
            var hh = hourSel.value || '09';
            var mm = minSel.value || '00';
            hidden.value = dVal + ' ' + hh + ':' + mm;
            var parts = dVal.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (parts && preview) {
                var thYear = parseInt(parts[1], 10) + 543;
                preview.textContent = '{{ __('เวลานัด') }}: ' + parts[3] + '/' + parts[2] + '/' + thYear + ' ' + hh + ':' + mm + ' {{ __('น.') }}';
            }
        }
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.js-thai-dt-group').forEach(function (group) {
                syncThaiDtGroup(group);
                group.addEventListener('change', function () { syncThaiDtGroup(group); });
                group.addEventListener('input', function () { syncThaiDtGroup(group); });
                var form = group.closest('form');
                if (form) {
                    form.addEventListener('submit', function () { syncThaiDtGroup(group); });
                }
            });
        });
    })();
</script>
@endpush
