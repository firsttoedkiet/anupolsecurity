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
    @endphp
    <div class="mkt-page">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            {{-- Quick Mobile Action Bar --}}
            <div class="card mkt-card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="badge bg-primary mb-1">{{ $survey->survey_no ?: ('SUR-' . $survey->id) }}</span>
                            <h5 class="mb-1">{{ $survey->establishment_name ?: '-' }}</h5>
                            <div class="small text-muted"><i class="ti ti-map-pin me-1"></i>{{ $survey->location ?: '-' }}</div>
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
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-sm btn-info">
                                    <i class="ti ti-map me-1"></i> {{ __('เปิดแผนที่') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    @if ($survey->op_review_status === 'rejected' && $survey->op_review_note)
                        <div class="alert alert-danger py-2 small mb-2">
                            <strong>OP ส่งกลับให้แก้ไข:</strong> {{ $survey->op_review_note }}
                        </div>
                    @endif

                    @if ($isPatrolSubmitted)
                        <div class="mkt-done-banner mt-2">
                            <i class="ti ti-circle-check me-1"></i>
                            {{ $survey->status === 'returned' ? __('ผลสำรวจนี้ผ่านการตรวจสอบจาก OP และส่งให้การตลาดเรียบร้อยแล้ว') : __('ส่งผลสำรวจให้ฝ่ายปฏิบัติการ (OP) ตรวจสอบเรียบร้อยแล้ว อยู่ระหว่างรอผลตรวจ') }}
                        </div>
                    @elseif (in_array($survey->status, ['patrol_assigned', 'patrol_returned'], true))
                        <form method="POST" action="{{ route('marketing.workflow.survey.patrol-accept', $survey->id) }}" class="mt-2">
                            @csrf
                            <button type="submit" class="btn btn-warning w-100">
                                <i class="ti ti-player-play me-1"></i> {{ __('กดรับงานและเริ่มลงพื้นที่สำรวจ') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Field Survey Form --}}
            <form method="POST" action="{{ route('marketing.workflow.survey.patrol-submit', $survey->id) }}">
                @csrf
                <fieldset @disabled($isPatrolSubmitted)>
                <div class="card mkt-card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti ti-clipboard-check me-1 text-primary"></i> {{ __('บันทึกข้อมูลจากการลงสำรวจพื้นที่จริง') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label mkt-label-nowrap">{{ __('จำนวนกำลังพลที่ต้องการ (นาย)') }} <span class="text-danger">*</span></label>
                                <input type="number" name="guard_headcount" min="1" class="form-control" value="{{ old('guard_headcount', $survey->guard_headcount ?: 4) }}" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">{{ __('รายละเอียดกะการทำงาน') }} <span class="text-danger">*</span></label>
                                <input type="text" name="shift_info" class="form-control" value="{{ old('shift_info', $survey->shift_info ?: 'กลางวัน 2 นาย / กลางคืน 2 นาย') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('จุดพิเศษหน้างาน (เช่น จุดจราจร, ประตูหลัก, จุดเสี่ยง)') }}</label>
                                <textarea name="special_points" rows="2" class="form-control" placeholder="{{ __('เช่น จุดจราจร 1 จุด, ประตูคลังสินค้า 2 จุด') }}">{{ old('special_points', $survey->special_points) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('เลือกอุปกรณ์จากคลังสินค้า (ดึงไปใบเบิกอุปกรณ์อัตโนมัติ)') }}</label>
                                <div class="table-responsive mb-2">
                                    <table class="table table-bordered table-sm align-middle mb-0" id="patrolEquipTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th>อุปกรณ์ในคลัง</th>
                                                <th style="width:100px;" class="text-center">จำนวน</th>
                                                <th style="width:90px;" class="text-center">หน่วย</th>
                                                <th style="width:42px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $savedEq = is_array($survey->equipment_items) && count($survey->equipment_items) > 0 ? $survey->equipment_items : [['stock_item_id' => '', 'quantity' => 1, 'unit' => 'ชิ้น']]; @endphp
                                            @foreach ($savedEq as $eIdx => $eRow)
                                                <tr>
                                                    <td>
                                                        <select name="equipment_items[{{ $eIdx }}][stock_item_id]" class="form-control form-control-sm basic-select">
                                                            <option value="">-- เลือกอุปกรณ์จากคลัง (ไม่บังคับ) --</option>
                                                            @foreach (($stockItems ?? []) as $si)
                                                                <option value="{{ $si->id }}" @selected((int)($eRow['stock_item_id'] ?? 0) === (int)$si->id)>
                                                                    {{ $si->equipment_code ? '[' . $si->equipment_code . '] ' : '' }}{{ $si->name }}{{ $si->size ? ' (' . $si->size . ')' : '' }} (คงเหลือ {{ (int)$si->quantity }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="number" name="equipment_items[{{ $eIdx }}][quantity]" min="1" class="form-control form-control-sm text-center" value="{{ $eRow['quantity'] ?? 1 }}"></td>
                                                    <td><input type="text" name="equipment_items[{{ $eIdx }}][unit]" class="form-control form-control-sm text-center" value="{{ $eRow['unit'] ?? 'ชิ้น' }}"></td>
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
                                @if (!$isPatrolSubmitted)
                                    <button type="button" id="patrolAddEqBtn" class="btn btn-xs btn-outline-primary mb-2"><i class="ti ti-plus"></i> เพิ่มอุปกรณ์จากคลัง</button>
                                @endif
                                <textarea name="equipment_notes" rows="2" class="form-control" placeholder="หรือระบุอุปกรณ์เพิ่มเติมเป็นข้อความ เช่น วิทยุสื่อสาร 4 เครื่อง, เสื้อจราจร 4 ตัว">{{ old('equipment_notes', $survey->equipment_notes) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">พิกัด Latitude</label>
                                <input type="text" name="latitude" class="form-control" value="{{ old('latitude', $survey->latitude) }}" placeholder="13.7563">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">พิกัด Longitude</label>
                                <input type="text" name="longitude" class="form-control" value="{{ old('longitude', $survey->longitude) }}" placeholder="100.5018">
                            </div>
                            <div class="col-12">
                                <label class="form-label">หมายเหตุ / สภาพแวดล้อมหน้างานเพิ่มเติม</label>
                                <textarea name="survey_result_notes" rows="3" class="form-control">{{ old('survey_result_notes', $survey->survey_result_notes) }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <a href="{{ route('marketing.workflow.patrol.inbox') }}" class="btn btn-light border">{{ __('กลับหน้ารายการ') }}</a>
                        @if ($isPatrolSubmitted)
                            <span class="badge bg-success py-2 px-3"><i class="ti ti-circle-check me-1"></i> {{ __('ส่งผลสำรวจแล้ว') }}</span>
                        @else
                            <button type="submit" class="btn btn-success">
                                <i class="ti ti-send me-1"></i> {{ __('ยืนยันผลสำรวจส่งให้ OP ตรวจ') }}
                            </button>
                        @endif
                    </div>
                </div>
                </fieldset>
            </form>
        </div>
    </div>
    </div>
@endsection
@push('script-page')
<script>
    (function () {
        let eqIdx = $('#patrolEquipTable tbody tr').length;
        const firstOptions = $('#patrolEquipTable tbody tr:first select').html();
        $('#patrolAddEqBtn').on('click', function () {
            const $row = $(`<tr>
                <td><select name="equipment_items[${eqIdx}][stock_item_id]" class="form-control form-control-sm basic-select">${firstOptions}</select></td>
                <td><input type="number" name="equipment_items[${eqIdx}][quantity]" min="1" class="form-control form-control-sm text-center" value="1"></td>
                <td><input type="text" name="equipment_items[${eqIdx}][unit]" class="form-control form-control-sm text-center" value="ชิ้น"></td>
                <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger patrol-del-eq"><i class="ti ti-trash"></i></button></td>
            </tr>`);
            $('#patrolEquipTable tbody').append($row);
            const $sel = $row.find('select').val('');
            if (typeof refreshBasicSelectElement === 'function') {
                refreshBasicSelectElement($sel[0]);
            }
            eqIdx++;
        });
        $(document).on('click', '.patrol-del-eq', function () {
            if ($('#patrolEquipTable tbody tr').length > 1) $(this).closest('tr').remove();
        });
    })();
</script>
@endpush
