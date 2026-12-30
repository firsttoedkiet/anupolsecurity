@extends('layouts.app')
@section('page-title')
    {{ __('บันทึกผลสำรวจหน้างาน (สายตรวจ)') }} — {{ $survey->survey_no ?: ('SUR-' . $survey->id) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('marketing.workflow.patrol.inbox') }}">{{ __('งานสำรวจสายตรวจ') }}</a></li>
        <li class="breadcrumb-item active">{{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</li>
    </ul>
@endsection
@section('content')
    @php
        $mapQuery = ($survey->latitude && $survey->longitude) ? ($survey->latitude . ',' . $survey->longitude) : ($survey->location ?: $survey->establishment_name);
        $isPatrolSubmitted = in_array($survey->status, ['patrol_completed', 'returned'], true);
        $needsAccept = $survey->needsPatrolAcceptance();
        $isReturnedWork = $survey->status === 'patrol_returned';
        $formLocked = $isPatrolSubmitted || $needsAccept;
        // เคยบันทึกร่างแล้วให้แสดงค่าที่บันทึกจริง ไม่เติมค่าตัวอย่างทับช่องที่ตั้งใจเว้นว่าง
        $hasDraft = $survey->patrol_draft_saved_at !== null;
        $equipmentNotesText = app(\App\Services\Marketing\PatrolSurveyPayloadService::class)->manualEquipmentNotes($survey);
        $apptText = $survey->appointment_at
            ? sprintf('%02d/%02d/%d %s น.', $survey->appointment_at->day, $survey->appointment_at->month, $survey->appointment_at->year + 543, $survey->appointment_at->format('H:i'))
            : '-';
        $contactDisplay = $survey->contact_person ?: ($survey->employer_representative ?: '-');
        $phoneDisplay = $survey->contact_phone ?: ($survey->representative_phone ?: '-');
        $stockById = collect($stockItemsJson ?? [])->keyBy('id');
        $savedEqRows = [];
        if (is_array($survey->equipment_items) && count($survey->equipment_items) > 0) {
            foreach ($survey->equipment_items as $eRow) {
                $sid = (int) ($eRow['stock_item_id'] ?? 0);
                if ($sid <= 0) {
                    continue;
                }
                $sInfo = $stockById->get($sid);
                $savedEqRows[] = [
                    'stock_item_id' => $sid,
                    'code' => (string) ($sInfo['code'] ?? ''),
                    'name' => (string) ($sInfo['name'] ?? ($eRow['name'] ?? '-')),
                    'stock_qty' => (int) ($sInfo['quantity'] ?? 0),
                    'quantity' => max(1, (int) ($eRow['quantity'] ?? 1)),
                    'unit' => (string) ($eRow['unit'] ?? __('ชิ้น')),
                ];
            }
        }
    @endphp
    <div class="mkt-page">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            {{-- CMK-08: Read-Only Header Card Auto-Pulled from MK's Request --}}
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="mkt-pill mkt-pill-primary">{{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</span>
                            @if ($isPatrolSubmitted)
                                <span class="mkt-pill mkt-pill-success">{{ $survey->status === 'returned' ? __('ผ่านตรวจแล้ว') : __('ส่งผลให้ฝ่ายปฏิบัติการแล้ว') }}</span>
                            @elseif ($needsAccept)
                                <span class="mkt-pill mkt-pill-warning">{{ __('รอรับงาน') }}</span>
                            @else
                                <span class="mkt-pill mkt-pill-info">{{ __('กำลังลงพื้นที่สำรวจ') }}</span>
                            @endif
                        </div>
                        <h5 class="fw-bold mb-0" style="color: var(--mkt-navy);">
                            {{ __('ข้อมูลคำขอสำรวจจากฝ่ายการตลาด (อ่านอย่างเดียว)') }}
                        </h5>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('site-survey-info.print', $survey->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบสำรวจ') }}
                        </a>
                        @if ($survey->contact_phone || $survey->representative_phone)
                            <a href="tel:{{ $survey->contact_phone ?: $survey->representative_phone }}" class="btn btn-sm btn-success">
                                <i class="ti ti-phone me-1"></i> {{ __('โทรติดต่อ') }}
                            </a>
                        @endif
                        @if ($mapQuery)
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-map me-1"></i> {{ __('เปิดแผนที่') }}
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="mkt-kv-label">{{ __('ชื่อหน่วยงาน') }}</div>
                            <div class="mkt-kv-value fw-semibold">{{ $survey->establishment_name ?: '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="mkt-kv-label">{{ __('ประเภทหน่วยงาน') }}</div>
                            <div class="mkt-kv-value">{{ filled($survey->establishment_type) ? __($survey->establishment_type) : '-' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="mkt-kv-label">{{ __('สถานที่ปฏิบัติงาน') }}</div>
                            <div class="mkt-kv-value"><i class="ti ti-map-pin me-1 text-primary"></i>{{ $survey->location ?: '-' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="mkt-kv-label">{{ __('ผู้ติดต่อ / ตัวแทนผู้ว่าจ้าง') }}</div>
                            <div class="mkt-kv-value">{{ $contactDisplay }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="mkt-kv-label">{{ __('เบอร์โทรติดต่อ') }}</div>
                            <div class="mkt-kv-value">{{ $phoneDisplay }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="mkt-kv-label">{{ __('วัน-เวลานัดเข้าสำรวจ') }}</div>
                            <div class="mkt-kv-value">{{ $apptText }}</div>
                        </div>
                        @if (filled($survey->survey_result_notes) && !$isPatrolSubmitted)
                            <div class="col-12">
                                <div class="mkt-kv-label">{{ __('รายละเอียดคำขอเพิ่มเติม') }}</div>
                                <div class="mkt-kv-value bg-light rounded p-2 small">{{ $survey->survey_result_notes }}</div>
                            </div>
                        @endif
                    </div>

                    @if ($survey->op_review_status === 'rejected' && $survey->op_review_note)
                        <div class="alert alert-danger py-2 small mb-3">
                            <strong>{{ __('ฝ่ายปฏิบัติการส่งกลับให้แก้ไข') }}:</strong> {{ $survey->op_review_note }}
                        </div>
                    @endif

                    @if ($isPatrolSubmitted)
                        <div class="mkt-done-banner">
                            <i class="ti ti-circle-check me-1"></i>
                            {{ $survey->status === 'returned' ? __('ผลสำรวจนี้ผ่านการตรวจจากฝ่ายปฏิบัติการและส่งให้การตลาดเรียบร้อยแล้ว') : __('ส่งผลสำรวจให้ฝ่ายปฏิบัติการตรวจสอบเรียบร้อยแล้ว อยู่ระหว่างรอผลตรวจ') }}
                        </div>
                    @elseif ($needsAccept)
                        <div class="mkt-section-box-muted d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small">
                                <strong class="d-block text-dark">{{ $isReturnedWork ? __('ขั้นตอนที่ 1: กดรับงานแก้ไขก่อนแก้ผลสำรวจ') : __('ขั้นตอนที่ 1: กดรับงานก่อนเริ่มสำรวจพื้นที่') }}</strong>
                                <span class="text-muted">{{ __('ฟอร์มด้านล่างเปิดให้กรอก บันทึกแบบร่าง และส่งผลหลังกดรับงาน') }}</span>
                            </div>
                            <form method="POST" action="{{ route('marketing.workflow.survey.patrol-accept', $survey->id) }}" data-confirm-title="{{ $isReturnedWork ? __('ยืนยันรับงานแก้ไข') : __('ยืนยันรับงานสำรวจ') }}" data-confirm-desc="{{ __('ระบบจะบันทึกเวลารับงานและเปลี่ยนสถานะเป็นกำลังลงพื้นที่') }}" data-confirm-label="{{ __('ยืนยันรับงาน') }}" data-confirm-class="btn-warning">
                                @csrf
                                <button type="submit" class="btn btn-warning">
                                    <i class="ti ti-player-play me-1"></i> {{ $isReturnedWork ? __('รับทราบ/รับงานแก้ไข') : __('กดรับงานและเริ่มลงพื้นที่') }}
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="small text-muted">
                            <i class="ti ti-user-check me-1 text-success"></i>{{ __('รับงานเมื่อ') }} {{ btDate($survey->patrol_accepted_at, 'd/m/Y H:i') }} {{ __('น.') }}
                            @if ($hasDraft)
                                <span class="mx-1">|</span>
                                <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึกร่างล่าสุด') }}: {{ btDate($survey->patrol_draft_saved_at, 'd/m/Y H:i') }} {{ __('น.') }}
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- CMK-08: Complete Field Survey Form (All SiteSurveyInfo Questions + Manpower + Shifts + GPS + Equipment Picker) --}}
            <form method="POST" action="{{ route('marketing.workflow.survey.patrol-submit', $survey->id) }}" id="patrolSurveyForm" data-confirm-title="{{ __('ยืนยันส่งผลสำรวจ') }}" data-confirm-desc="{{ __('เมื่อส่งแล้วจะแก้ไขไม่ได้จนกว่าฝ่ายปฏิบัติการจะส่งกลับให้แก้') }}" data-confirm-label="{{ __('ยืนยันส่งผลสำรวจ') }}" data-confirm-class="btn-success">
                @csrf
                <input type="hidden" name="equipment_form" value="1">
                <fieldset @disabled($formLocked)>

                {{-- Section 1: Manpower, Shifts & GPS --}}
                <div class="card mkt-card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-users me-1 text-primary"></i> {{ __('ส่วนที่ 1: กำลังพล กะการทำงาน และพิกัดหน้างาน') }}
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label mkt-label-nowrap">{{ __('จำนวนกำลังพลที่ต้องการ (นาย)') }} <span class="text-danger">*</span></label>
                                <input type="number" name="guard_headcount" min="1" class="form-control" value="{{ old('guard_headcount', $survey->guard_headcount ?: ($hasDraft ? '' : 4)) }}" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">{{ __('รายละเอียดกะการทำงาน') }} <span class="text-danger">*</span></label>
                                <input type="text" name="shift_info" class="form-control" value="{{ old('shift_info', $survey->shift_info ?: ($hasDraft ? '' : __('กลางวัน 2 นาย / กลางคืน 2 นาย'))) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('จุดพิเศษหน้างาน (เช่น จุดจราจร, ประตูหลัก, จุดเสี่ยง)') }}</label>
                                <textarea name="special_points" rows="2" class="form-control" placeholder="{{ __('เช่น จุดจราจร 1 จุด, ประตูคลังสินค้า 2 จุด') }}">{{ old('special_points', $survey->special_points) }}</textarea>
                            </div>
                            <div class="col-12">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <label class="form-label mb-0">{{ __('พิกัด GPS หน้างาน') }}</label>
                                    @if (!$isPatrolSubmitted)
                                        <button type="button" id="patrolGetGpsBtn" class="btn btn-xs btn-outline-primary">
                                            <i class="ti ti-current-location me-1"></i> {{ __('ดึงพิกัดปัจจุบันอัตโนมัติ') }}
                                        </button>
                                    @endif
                                </div>
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="text" name="latitude" id="patrolLatInput" class="form-control" value="{{ old('latitude', $survey->latitude) }}" placeholder="{{ __('ละติจูด เช่น 13.7563') }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="text" name="longitude" id="patrolLngInput" class="form-control" value="{{ old('longitude', $survey->longitude) }}" placeholder="{{ __('ลองจิจูด เช่น 100.5018') }}">
                                    </div>
                                </div>
                                <div id="patrolGpsHint" class="small text-muted mt-1"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Equipment Selection via Table Modal (CMK-09) --}}
                <div class="card mkt-card mb-3">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-package me-1 text-primary"></i> {{ __('ส่วนที่ 2: รายการอุปกรณ์หน้างาน (เลือกจากคลังสินค้า)') }}
                        </h6>
                        @if (!$isPatrolSubmitted)
                            <button type="button" id="patrolOpenEqPickerBtn" class="btn btn-sm btn-primary">
                                <i class="ti ti-plus me-1"></i> {{ __('เลือกอุปกรณ์จากคลังสินค้า') }}
                            </button>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="table-responsive mb-2">
                            <style>
                                #patrolEquipTable th, #patrolEquipTable td, #patrolEquipTable .badge { white-space: normal; padding: .5rem; }
                                #patrolEquipTable .badge { padding: .25rem .4rem; line-height: 1.4; }
                            </style>
                            <table class="table table-bordered table-sm align-middle mb-0" id="patrolEquipTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="min-width: 180px;">{{ __('รหัส / ชื่ออุปกรณ์') }}</th>
                                        <th style="min-width: 90px; width: 90px;" class="text-center">{{ __('คงเหลือในคลัง') }}</th>
                                        <th style="min-width: 100px; width: 100px;" class="text-center">{{ __('จำนวน') }}</th>
                                        <th style="min-width: 90px; width: 90px;" class="text-center">{{ __('หน่วย') }}</th>
                                        <th style="min-width: 150px; width: 170px;" class="text-center">{{ __('สถานะสต็อก') }}</th>
                                        <th style="width: 48px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="patrolEquipTbody">
                                    @foreach ($savedEqRows as $eIdx => $eRow)
                                        @php $isShort = (int) $eRow['quantity'] > (int) $eRow['stock_qty'] || (int) $eRow['stock_qty'] <= 0; @endphp
                                        <tr data-stock="{{ (int) $eRow['stock_qty'] }}">
                                            <td>
                                                <input type="hidden" name="equipment_items[{{ $eIdx }}][stock_item_id]" value="{{ (int) $eRow['stock_item_id'] }}">
                                                <div class="fw-semibold">{{ $eRow['code'] ? '[' . $eRow['code'] . '] ' : '' }}{{ $eRow['name'] }}</div>
                                            </td>
                                            <td class="text-center fw-semibold">{{ (int) $eRow['stock_qty'] }}</td>
                                            <td>
                                                <input type="number" name="equipment_items[{{ $eIdx }}][quantity]" min="1" class="form-control form-control-sm text-center patrol-eq-qty" value="{{ (int) $eRow['quantity'] }}" required>
                                            </td>
                                            <td>
                                                <input type="text" name="equipment_items[{{ $eIdx }}][unit]" class="form-control form-control-sm text-center" value="{{ $eRow['unit'] }}">
                                            </td>
                                            <td class="text-center patrol-eq-status">
                                                @if ($isShort)
                                                    <span class="badge bg-warning text-dark">{{ __('สต็อกไม่พอ — ส่งคลังจัดเตรียม/จัดซื้อ') }}</span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success">{{ __('พร้อมจ่าย') }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if (!$isPatrolSubmitted)
                                                    <button type="button" class="btn btn-xs btn-outline-danger patrol-del-eq"><i class="ti ti-trash"></i></button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div id="patrolEquipEmptyHint" class="text-muted small py-2 text-center {{ count($savedEqRows) > 0 ? 'd-none' : '' }}">
                            {{ __('ยังไม่ได้เลือกอุปกรณ์จากคลัง — กดปุ่ม "เลือกอุปกรณ์จากคลังสินค้า" ด้านบน (ระบุจำนวนได้ไม่จำกัดแม้สต็อกเป็น 0)') }}
                        </div>
                        <div class="mt-2">
                            <label class="form-label small">{{ __('อุปกรณ์เพิ่มเติม / หมายเหตุด้านอุปกรณ์') }}</label>
                            <textarea name="equipment_notes" rows="2" class="form-control" placeholder="{{ __('ระบุอุปกรณ์เพิ่มเติมเป็นข้อความ เช่น วิทยุสื่อสาร 4 เครื่อง, เสื้อจราจร 4 ตัว') }}">{{ old('equipment_notes', $equipmentNotesText) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Section 3: Site Physical & Operational Details (Questions 2-15) --}}
                <div class="card mkt-card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#patrolSectionPhysical" aria-expanded="true">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-building me-1 text-primary"></i> {{ __('ส่วนที่ 3: ข้อมูลสภาพพื้นที่และสถานประกอบการ (ข้อ 2–15)') }}
                        </h6>
                        <i class="ti ti-chevron-down text-muted"></i>
                    </div>
                    <div class="collapse show" id="patrolSectionPhysical">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">2.</span>{{ __('ssi_q2') }}</label>
                                    <input type="text" name="area_size" class="form-control" value="{{ old('area_size', $survey->area_size) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">6.</span>{{ __('ssi_q6') }}</label>
                                    <input type="text" name="fence_wall_details" class="form-control" value="{{ old('fence_wall_details', $survey->fence_wall_details) }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">3.</span>{{ __('ssi_q3') }}</label>
                                    <textarea name="building_percentage_info" rows="2" class="form-control">{{ old('building_percentage_info', $survey->building_percentage_info) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">4.</span>{{ __('ssi_q4') }}</label>
                                    <textarea name="entrance_exit_info" rows="2" class="form-control">{{ old('entrance_exit_info', $survey->entrance_exit_info) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">5.</span>{{ __('ssi_q5') }}</label>
                                    <textarea name="restricted_areas" rows="2" class="form-control">{{ old('restricted_areas', $survey->restricted_areas) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">7.</span>{{ __('ssi_q7') }}</label>
                                    <input type="text" name="building_count" class="form-control" value="{{ old('building_count', $survey->building_count) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">8.</span>{{ __('ssi_q8') }}</label>
                                    <input type="text" name="energy_source" class="form-control" value="{{ old('energy_source', $survey->energy_source) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">9.</span>{{ __('ssi_q9') }}</label>
                                    <input type="text" name="resident_employee_count" class="form-control" value="{{ old('resident_employee_count', $survey->resident_employee_count) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">10.</span>{{ __('ssi_q10') }}</label>
                                    <input type="text" name="security_guard_count" class="form-control" value="{{ old('security_guard_count', $survey->security_guard_count) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">11.</span>{{ __('ssi_q11') }}</label>
                                    <input type="text" name="property_loss_history" class="form-control" value="{{ old('property_loss_history', $survey->property_loss_history) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">12.</span>{{ __('ssi_q12') }}</label>
                                    <input type="text" name="internal_construction_status" class="form-control" value="{{ old('internal_construction_status', $survey->internal_construction_status) }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">13.</span>{{ __('ssi_q13') }}</label>
                                    <textarea name="external_connection_details" rows="2" class="form-control">{{ old('external_connection_details', $survey->external_connection_details) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">14.</span>{{ __('ssi_q14') }}</label>
                                    <textarea name="local_influence_impact" rows="2" class="form-control">{{ old('local_influence_impact', $survey->local_influence_impact) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">15.</span>{{ __('ssi_q15') }}</label>
                                    <textarea name="establishment_policy" rows="2" class="form-control">{{ old('establishment_policy', $survey->establishment_policy) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 4: Security Systems & Measures (Questions 16-24) --}}
                <div class="card mkt-card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#patrolSectionSecurity" aria-expanded="true">
                        <h6 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-shield-check me-1 text-primary"></i> {{ __('ส่วนที่ 4: มาตรการและระบบรักษาความปลอดภัย (ข้อ 16–24)') }}
                        </h6>
                        <i class="ti ti-chevron-down text-muted"></i>
                    </div>
                    <div class="collapse show" id="patrolSectionSecurity">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">16.</span>{{ __('ssi_q16') }}</label>
                                    <textarea name="barrier_use" rows="2" class="form-control">{{ old('barrier_use', $survey->barrier_use) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">17.</span>{{ __('ssi_q17') }}</label>
                                    <textarea name="lighting" rows="2" class="form-control">{{ old('lighting', $survey->lighting) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">18.</span>{{ __('ssi_q18') }}</label>
                                    <textarea name="communication" rows="2" class="form-control">{{ old('communication', $survey->communication) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">19.</span>{{ __('ssi_q19') }}</label>
                                    <textarea name="alarm_system" rows="2" class="form-control">{{ old('alarm_system', $survey->alarm_system) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">20.</span>{{ __('ssi_q20') }}</label>
                                    <textarea name="training_focus" rows="2" class="form-control">{{ old('training_focus', $survey->training_focus) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><span class="fw-semibold me-1">21.</span>{{ __('ssi_q21') }}</label>
                                    <textarea name="person_vehicle_control" rows="2" class="form-control">{{ old('person_vehicle_control', $survey->person_vehicle_control) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">22.</span>{{ __('ssi_q22') }}</label>
                                    <textarea name="inspection_measures" rows="2" class="form-control">{{ old('inspection_measures', $survey->inspection_measures) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">23.</span>{{ __('ssi_q23') }}</label>
                                    <textarea name="record_keeping" rows="2" class="form-control">{{ old('record_keeping', $survey->record_keeping) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><span class="fw-semibold me-1">24.</span>{{ __('ssi_q24') }}</label>
                                    <textarea name="vulnerable_points" rows="2" class="form-control">{{ old('vulnerable_points', $survey->vulnerable_points) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 5: Summary Notes & Submit --}}
                <div class="card mkt-card mb-3">
                    <div class="card-body">
                        <label class="form-label fw-semibold">{{ __('หมายเหตุ / สภาพแวดล้อมหน้างานเพิ่มเติม') }}</label>
                        <textarea name="survey_result_notes" rows="3" class="form-control">{{ old('survey_result_notes', $survey->survey_result_notes) }}</textarea>
                    </div>
                    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <a href="{{ route('marketing.workflow.patrol.inbox') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        @if ($isPatrolSubmitted)
                            <span class="mkt-pill mkt-pill-success"><i class="ti ti-circle-check"></i> {{ __('ส่งผลสำรวจแล้ว') }}</span>
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                                @if ($needsAccept)
                                    <span class="small text-muted">{{ __('กรุณากดรับงานก่อนบันทึกหรือส่งผลสำรวจ') }}</span>
                                @endif
                                <button type="submit" formaction="{{ route('marketing.workflow.survey.patrol-draft', $survey->id) }}" formnovalidate data-skip-confirm class="btn btn-outline-primary">
                                    <i class="ti ti-device-floppy me-1"></i> {{ __('บันทึกแบบร่าง') }}
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="ti ti-send me-1"></i> {{ __('ส่งผลสำรวจให้ฝ่ายปฏิบัติการตรวจ') }}
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                </fieldset>
            </form>
        </div>
    </div>
    </div>

    @if (!$isPatrolSubmitted)
        @include('marketing.partials.equipment-picker-modal', [
            'modalId' => 'patrolEquipmentPickerModal',
            'stockItemsJson' => $stockItemsJson ?? [],
        ])
    @endif
    @include('marketing.partials.confirm-submit-modal')
@endsection
@push('script-page')
<script>
    (function () {
        const STOCK_ITEMS = @json($stockItemsJson ?? []);
        let eqIdx = document.querySelectorAll('#patrolEquipTbody tr').length;
        const I18N = {
            pcs: @json(__('ชิ้น')),
            ready: @json(__('พร้อมจ่าย')),
            shortage: @json(__('สต็อกไม่พอ — ส่งคลังจัดเตรียม/จัดซื้อ')),
        };

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function syncEmptyHint() {
            const tbody = document.getElementById('patrolEquipTbody');
            const hint = document.getElementById('patrolEquipEmptyHint');
            if (!tbody || !hint) return;
            hint.classList.toggle('d-none', tbody.querySelectorAll('tr').length > 0);
        }

        function updateRowBadge(tr) {
            const stock = parseInt(tr.getAttribute('data-stock') || '0', 10);
            const qtyInput = tr.querySelector('.patrol-eq-qty');
            const qty = parseInt(qtyInput ? qtyInput.value : '1', 10) || 1;
            const statusCell = tr.querySelector('.patrol-eq-status');
            if (!statusCell) return;
            if (stock <= 0 || qty > stock) {
                statusCell.innerHTML = `<span class="badge bg-warning text-dark">${escHtml(I18N.shortage)}</span>`;
            } else {
                statusCell.innerHTML = `<span class="badge bg-success-subtle text-success">${escHtml(I18N.ready)}</span>`;
            }
        }

        function addEquipmentRow(item) {
            const tbody = document.getElementById('patrolEquipTbody');
            if (!tbody) return;
            const stockQty = parseInt(item.quantity || 0, 10);
            const label = (item.code ? '[' + item.code + '] ' : '') + (item.name || '-');
            const unit = item.unit || I18N.pcs;
            const tr = document.createElement('tr');
            tr.setAttribute('data-stock', String(stockQty));
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="equipment_items[${eqIdx}][stock_item_id]" value="${item.id}">
                    <div class="fw-semibold">${escHtml(label)}</div>
                </td>
                <td class="text-center fw-semibold">${stockQty}</td>
                <td>
                    <input type="number" name="equipment_items[${eqIdx}][quantity]" min="1" class="form-control form-control-sm text-center patrol-eq-qty" value="1" required>
                </td>
                <td>
                    <input type="text" name="equipment_items[${eqIdx}][unit]" class="form-control form-control-sm text-center" value="${escHtml(unit)}">
                </td>
                <td class="text-center patrol-eq-status"></td>
                <td class="text-center">
                    <button type="button" class="btn btn-xs btn-outline-danger patrol-del-eq"><i class="ti ti-trash"></i></button>
                </td>
            `;
            eqIdx++;
            tbody.appendChild(tr);
            updateRowBadge(tr);
            syncEmptyHint();
        }

        const picker = window.MktEquipmentPicker
            ? window.MktEquipmentPicker.init('patrolEquipmentPickerModal', STOCK_ITEMS, {
                onSelect: function (item) {
                    addEquipmentRow(item);
                },
            })
            : null;

        const openBtn = document.getElementById('patrolOpenEqPickerBtn');
        if (openBtn && picker) {
            openBtn.addEventListener('click', function () {
                picker.open();
            });
        }

        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('patrol-eq-qty')) {
                const tr = e.target.closest('tr');
                if (tr) updateRowBadge(tr);
            }
        });

        document.addEventListener('click', function (e) {
            const delBtn = e.target.closest('.patrol-del-eq');
            if (!delBtn) return;
            const tr = delBtn.closest('tr');
            if (tr) tr.remove();
            syncEmptyHint();
        });

        const gpsBtn = document.getElementById('patrolGetGpsBtn');
        if (gpsBtn) {
            gpsBtn.addEventListener('click', function () {
                const hint = document.getElementById('patrolGpsHint');
                if (!navigator.geolocation) {
                    if (hint) hint.textContent = @json(__('เบราว์เซอร์ไม่รองรับการดึงพิกัด GPS กรุณากรอกพิกัดด้วยตนเอง'));
                    return;
                }
                gpsBtn.disabled = true;
                if (hint) hint.textContent = @json(__('กำลังดึงพิกัด GPS ปัจจุบัน...'));
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        document.getElementById('patrolLatInput').value = pos.coords.latitude.toFixed(6);
                        document.getElementById('patrolLngInput').value = pos.coords.longitude.toFixed(6);
                        if (hint) hint.textContent = @json(__('ดึงพิกัดสำเร็จแล้ว'));
                        gpsBtn.disabled = false;
                    },
                    function () {
                        if (hint) hint.textContent = @json(__('ไม่สามารถดึงพิกัดได้ กรุณาอนุญาตการเข้าถึงตำแหน่งหรือกรอกพิกัดด้วยตนเอง'));
                        gpsBtn.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            });
        }
    })();
</script>
@endpush
