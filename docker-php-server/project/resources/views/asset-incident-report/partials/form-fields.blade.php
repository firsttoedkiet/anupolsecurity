@php
use Collective\Html\FormFacade as Form;
@endphp
@php
    $defaultRelated = [
        ['name' => '', 'phone' => '', 'involvement' => ''],
        ['name' => '', 'phone' => '', 'involvement' => ''],
        ['name' => '', 'phone' => '', 'involvement' => ''],
    ];
    $related = old('related_persons', isset($report) ? $report->normalizedRelatedPersons() : $defaultRelated);
    while (count($related) < 3) {
        $related[] = ['name' => '', 'phone' => '', 'involvement' => ''];
    }
    $related = array_slice($related, 0, 3);

    $normalizeTimeForPicker = static function (?string $v): string {
        if ($v === null || $v === '') {
            return '';
        }
        $v = trim($v);
        if (preg_match('/^(\d{1,2}):(\d{2})/', $v, $m)) {
            return sprintf('%02d:%02d', min(23, max(0, (int) $m[1])), min(59, max(0, (int) $m[2])));
        }

        return '';
    };
    $incidentTimeForPicker = $normalizeTimeForPicker(old('incident_time', isset($report) ? $report->incident_time : null));
    $notificationTimeForPicker = $normalizeTimeForPicker(old('notification_received_time', isset($report) ? $report->notification_received_time : null));

    $airTotalAmountRaw = old('total_amount', isset($report) && $report->total_amount !== null ? number_format((float) $report->total_amount, 2, '.', '') : '');
    $airAmountNum = null;
    if ($airTotalAmountRaw !== '') {
        $normAmt = preg_replace('/[^\d.]/', '', (string) $airTotalAmountRaw);
        if ($normAmt !== '' && is_numeric($normAmt)) {
            $airAmountNum = (float) $normAmt;
        }
    }
    $airThaiWordsDisplay = $airAmountNum !== null ? bahtText($airAmountNum, true) : '';
@endphp

<div class="row mb-3">
    <div class="form-group col-md-4">
        {{ Form::label('report_date', __('วันที่รายงาน'), ['class' => 'form-label']) }}
        {{ Form::date('report_date', old('report_date', isset($report) && $report->report_date ? $report->report_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control' . ($errors->has('report_date') ? ' is-invalid' : ''), 'required' => true]) }}
        @error('report_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>

<h6 class="mb-2">{{ __('รายละเอียดเหตุการณ์') }}</h6>
<div class="row mb-3">
    <div class="form-group col-md-12">
        <label class="form-label" for="asset_incident_client_id">{{ __('สถานที่เกิดเหตุ') }} <span class="text-danger">*</span></label>
        {!! Form::select(
            'client_id',
            ['' => __('เลือก')] + $clientOptions->toArray(),
            old('client_id', isset($report) ? $report->client_id : ''),
            [
                'class' => 'form-control form-select' . ($errors->has('client_id') ? ' is-invalid' : ''),
                'id' => 'asset_incident_client_id',
                'required' => true,
            ]
        ) !!}
        @error('client_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="form-group col-md-4">
        {{ Form::label('incident_date', __('วันที่เกิดเหตุ'), ['class' => 'form-label']) }}
        {{ Form::date('incident_date', old('incident_date', isset($report) && $report->incident_date ? $report->incident_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
    </div>
    <div class="form-group col-md-4">
        {{ Form::label('incident_time', __('เวลาเกิดเหตุ'), ['class' => 'form-label']) }}
        {{ Form::text('incident_time', $incidentTimeForPicker, ['class' => 'form-control', 'id' => 'incident_time', 'readonly' => true, 'autocomplete' => 'off', 'placeholder' => __('เลือกเวลา')]) }}
    </div>
    <div class="form-group col-md-4">
        {{ Form::label('notification_received_date', __('วันที่รับแจ้งเหตุ'), ['class' => 'form-label']) }}
        {{ Form::date('notification_received_date', old('notification_received_date', isset($report) && $report->notification_received_date ? $report->notification_received_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
    </div>
    <div class="form-group col-md-4">
        {{ Form::label('notification_received_time', __('เวลารับแจ้งเหตุ'), ['class' => 'form-label']) }}
        {{ Form::text('notification_received_time', $notificationTimeForPicker, ['class' => 'form-control', 'id' => 'notification_received_time', 'readonly' => true, 'autocomplete' => 'off', 'placeholder' => __('เลือกเวลา')]) }}
    </div>
</div>

<h6 class="mb-2">{{ __('ทรัพย์สินที่สูญหายหรือเสียหาย') }}</h6>
<div class="row mb-3">
    <div class="form-group col-md-3">
        {{ Form::label('lost_items_count', __('จำนวนรายการ'), ['class' => 'form-label']) }}
        {{ Form::number('lost_items_count', old('lost_items_count', isset($report) ? $report->lost_items_count : ''), ['class' => 'form-control', 'min' => 0]) }}
    </div>
    <div class="form-group col-md-12">
        {{ Form::label('assets_description', __('รายละเอียดทรัพย์สิน'), ['class' => 'form-label']) }}
        {{ Form::textarea('assets_description', old('assets_description', isset($report) ? $report->assets_description : ''), ['class' => 'form-control', 'rows' => 5]) }}
    </div>
    <div class="form-group col-md-4">
        {{ Form::label('total_amount', __('รวมมูลค่า (บาท)'), ['class' => 'form-label']) }}
        {{ Form::text('total_amount', $airTotalAmountRaw, ['class' => 'form-control', 'id' => 'air_total_amount', 'placeholder' => '0.00', 'autocomplete' => 'off']) }}
    </div>
    <div class="form-group col-md-8">
        <label class="form-label" for="air_total_amount_thai">{{ __('จำนวนเงินเป็นตัวอักษร') }} <span class="text-muted small">({{ __('คำนวณอัตโนมัติจากยอดรวม') }})</span></label>
        <input type="text" class="form-control bg-light" id="air_total_amount_thai" value="{{ $airThaiWordsDisplay }}" readonly tabindex="-1">
    </div>
</div>

<h6 class="mb-2">{{ __('รายงานการสืบสวนเบื้องต้น') }}</h6>
<div class="row mb-3">
    <div class="form-group col-md-6">
        {{ Form::label('victim_name', __('ผู้เสียหาย (ชื่อ)'), ['class' => 'form-label']) }}
        {{ Form::text('victim_name', old('victim_name', isset($report) ? $report->victim_name : ''), ['class' => 'form-control']) }}
    </div>
    <div class="form-group col-md-6">
        {{ Form::label('victim_phone', __('เบอร์โทร'), ['class' => 'form-label']) }}
        {{ Form::text('victim_phone', old('victim_phone', isset($report) ? $report->victim_phone : ''), ['class' => 'form-control']) }}
    </div>
    <div class="form-group col-md-6">
        {{ Form::label('case_officer_name', __('ร้อยเวรคดี (ชื่อ)'), ['class' => 'form-label']) }}
        {{ Form::text('case_officer_name', old('case_officer_name', isset($report) ? $report->case_officer_name : ''), ['class' => 'form-control']) }}
    </div>
    <div class="form-group col-md-6">
        {{ Form::label('case_officer_phone', __('เบอร์โทร'), ['class' => 'form-label']) }}
        {{ Form::text('case_officer_phone', old('case_officer_phone', isset($report) ? $report->case_officer_phone : ''), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="mb-2">{{ __('ผู้เกี่ยวข้องในเหตุการณ์') }}</h6>
<div class="table-responsive mb-3">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th width="33%">{{ __('ชื่อ') }}</th>
                <th width="33%">{{ __('เบอร์โทร') }}</th>
                <th width="34%">{{ __('เกี่ยวข้อง') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($related as $i => $rp)
            <tr>
                <td><input type="text" name="related_persons[{{ $i }}][name]" value="{{ $rp['name'] ?? '' }}" class="form-control form-control-sm"></td>
                <td><input type="text" name="related_persons[{{ $i }}][phone]" value="{{ $rp['phone'] ?? '' }}" class="form-control form-control-sm"></td>
                <td><input type="text" name="related_persons[{{ $i }}][involvement]" value="{{ $rp['involvement'] ?? '' }}" class="form-control form-control-sm"></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<h6 class="mb-2">{{ __('การแสวงหาพยานหลักฐาน') }}</h6>
<div class="row mb-2">
    @php
        $evChecks = [
            'evidence_daily_report' => __('รายงานประจำวัน'),
            'evidence_special_report' => __('รายงานพิเศษ'),
            'evidence_patrol_report' => __('รายงานการตรวจตรา'),
            'evidence_entry_exit_log' => __('บันทึกการผ่านเข้า-ออก'),
            'evidence_incident_map' => __('แผนที่เกิดเหตุ'),
            'evidence_photos' => __('ภาพถ่าย'),
            'evidence_cctv' => __('ภาพจาก CCTV'),
        ];
    @endphp
    @foreach ($evChecks as $field => $label)
    <div class="form-group col-md-6">
        <div class="form-check">
            {{ Form::checkbox($field, '1', old($field, isset($report) ? (bool) $report->{$field} : false), ['class' => 'form-check-input', 'id' => $field]) }}
            {{ Form::label($field, $label, ['class' => 'form-check-label']) }}
        </div>
    </div>
    @endforeach
    @php
        $evidenceOtherChecked = (bool) old('evidence_other', isset($report) ? $report->evidence_other : false);
        $showEvidenceOtherDetail = $evidenceOtherChecked || $errors->has('evidence_other_detail');
    @endphp
    <div class="form-group col-md-6">
        <div class="form-check">
            {{ Form::checkbox('evidence_other', '1', $evidenceOtherChecked, ['class' => 'form-check-input', 'id' => 'evidence_other']) }}
            {{ Form::label('evidence_other', __('อื่นๆ'), ['class' => 'form-check-label']) }}
        </div>
    </div>
    <div id="evidence_other_detail_wrap" class="form-group col-md-12 @unless($showEvidenceOtherDetail) d-none @endunless">
        {{ Form::label('evidence_other_detail', __('รายละเอียดอื่นๆ'), ['class' => 'form-label']) }}
        {{ Form::text('evidence_other_detail', old('evidence_other_detail', isset($report) ? $report->evidence_other_detail : ''), ['class' => 'form-control' . ($errors->has('evidence_other_detail') ? ' is-invalid' : '')]) }}
        @error('evidence_other_detail')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="form-group mb-3">
    {{ Form::label('preliminary_summary', __('สรุปผลการดำเนินงานเบื้องต้น'), ['class' => 'form-label']) }}
    {{ Form::textarea('preliminary_summary', old('preliminary_summary', isset($report) ? $report->preliminary_summary : ''), ['class' => 'form-control', 'rows' => 4]) }}
</div>

<h6 class="mb-2">{{ __('ผู้บันทึกรายงาน') }}</h6>
<div class="row mb-2">
    <div class="form-group col-md-8">
        <label class="form-label" for="asset_incident_reporter_user_id">{{ __('ชื่อตัวบรรจง') }}</label>
        <select name="reporter_user_id" id="asset_incident_reporter_user_id" class="form-control form-select{{ $errors->has('reporter_user_id') ? ' is-invalid' : '' }}">
            <option value="">{{ __('เลือก') }}</option>
            <optgroup label="{{ __('ผู้ใช้งาน (User)') }}">
                @foreach ($reporterStaff as $u)
                    <option value="{{ $u->id }}" @selected((string) old('reporter_user_id', isset($report) ? $report->reporter_user_id : '') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </optgroup>
            <optgroup label="{{ __('รปภ.') }}">
                @foreach ($reporterGuards as $u)
                    <option value="{{ $u->id }}" @selected((string) old('reporter_user_id', isset($report) ? $report->reporter_user_id : '') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </optgroup>
        </select>
        @error('reporter_user_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="form-group col-md-12">
        <label class="form-label">{{ __('ลายเซ็นผู้บันทึกรายงาน') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'reporter',
            'existingPath' => isset($report) ? $report->reporter_signature_path : null,
        ])
    </div>
</div>

@once
@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@endonce

@once
@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
$(function() {
    var $clientSel = $('#asset_incident_client_id');
    if ($.fn.select2 && $clientSel.length) {
        if ($clientSel.hasClass('select2-hidden-accessible')) {
            $clientSel.select2('destroy');
        }
        $clientSel.select2({
            width: '100%',
            placeholder: @json(__('เลือก')),
            allowClear: true,
            dropdownParent: $clientSel.closest('form'),
        });
    }

    var $reporterSel = $('#asset_incident_reporter_user_id');
    if ($.fn.select2 && $reporterSel.length) {
        if ($reporterSel.hasClass('select2-hidden-accessible')) {
            $reporterSel.select2('destroy');
        }
        $reporterSel.select2({
            width: '100%',
            placeholder: @json(__('เลือก')),
            allowClear: true,
            dropdownParent: $reporterSel.closest('form'),
        });
    }

    var timeOpts = {
        enableTime: true,
        noCalendar: true,
        dateFormat: 'H:i',
        time_24hr: true,
        allowInput: false
    };
    if ($('#incident_time').length) {
        flatpickr('#incident_time', timeOpts);
    }
    if ($('#notification_received_time').length) {
        flatpickr('#notification_received_time', timeOpts);
    }

    var $evidenceOther = $('#evidence_other');
    var $evidenceOtherDetailWrap = $('#evidence_other_detail_wrap');
    if ($evidenceOther.length && $evidenceOtherDetailWrap.length) {
        $evidenceOther.on('change', function() {
            $evidenceOtherDetailWrap.toggleClass('d-none', !this.checked);
        });
    }

    function airParseAmount(str) {
        if (!str || typeof str !== 'string') {
            return null;
        }
        var n = parseFloat(String(str).replace(/[^\d.]/g, ''));
        return isNaN(n) ? null : n;
    }

    function airBahtText(number) {
        if (number === null || isNaN(number)) {
            return '';
        }
        number = AnupolMoney.parse(AnupolMoney.format(number));
        var baht = Math.floor(number);
        var satang = Math.round((number - baht) * 100);
        var thaiNum = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        var thaiUnit = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

        function convertSection(n) {
            if (n === 0) {
                return '';
            }
            var s = '';
            var str = ('000000' + n).slice(-6);
            for (var i = 0; i < 6; i++) {
                var d = parseInt(str[i], 10);
                if (d === 0) {
                    continue;
                }
                var u = thaiUnit[5 - i];
                if (d === 1 && u === 'สิบ') {
                    s += 'สิบ';
                } else if (d === 2 && u === 'สิบ') {
                    s += 'ยี่สิบ';
                } else if (d === 1 && i === 5 && parseInt(str.substring(0, 5), 10) > 0) {
                    s += 'เอ็ด';
                } else {
                    s += thaiNum[d] + u;
                }
            }
            return s;
        }

        var result = '';
        if (baht >= 1000000) {
            var m = Math.floor(baht / 1000000);
            result += convertSection(m) + 'ล้าน';
            baht = baht % 1000000;
        }
        result += convertSection(baht);
        if (result === '') {
            result = 'ศูนย์';
        }
        result += 'บาท';
        if (satang > 0) {
            result += convertSection(satang) + 'สตางค์';
        } else {
            result += 'ถ้วน';
        }
        return result;
    }

    function airSyncThaiWords() {
        var $ta = $('#air_total_amount');
        var $out = $('#air_total_amount_thai');
        if (!$ta.length || !$out.length) {
            return;
        }
        var num = airParseAmount($ta.val());
        $out.val(num !== null ? airBahtText(num) : '');
    }

    $('#air_total_amount').on('input change blur', airSyncThaiWords);
    airSyncThaiWords();
});
</script>
@endpush
@endonce
