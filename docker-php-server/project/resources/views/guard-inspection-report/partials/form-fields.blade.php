@php
    $defaultRows = 15;
    if (null !== old('rows')) {
        $rowData = old('rows');
        if (!is_array($rowData)) {
            $rowData = [];
        }
    } elseif (isset($report) && $report->rows->isNotEmpty()) {
        $rowData = $report->rows->map(function ($r) {
            return [
                'unit_name' => $r->unit_name,
                'time_in' => $r->time_in,
                'time_out' => $r->time_out,
                'guard_names' => $r->guard_names,
                'guard_signature_paths' => $r->guard_signature_paths,
                'check_hair' => $r->check_hair,
                'check_uniform' => $r->check_uniform,
                'check_unit_equipment' => $r->check_unit_equipment,
                'check_duties' => $r->check_duties,
                'attachment_path' => $r->attachment_path,
            ];
        })->all();
    } else {
        $rowData = array_fill(0, $defaultRows, []);
    }
    while (count($rowData) < $defaultRows) {
        $rowData[] = [];
    }
@endphp

<div class="row mb-4">
    <div class="form-group col-md-4">
        <label class="form-label" for="operations_officer_user_id">{{ __('เจ้าหน้าที่ฝ่ายปฏิบัติการ') }} <span class="text-danger">*</span></label>
        <select name="operations_officer_user_id" id="operations_officer_user_id" class="form-control form-select{{ $errors->has('operations_officer_user_id') ? ' is-invalid' : '' }}" required>
            <option value="">{{ __('เลือก') }}</option>
            <optgroup label="{{ __('ผู้ใช้งาน (User)') }}">
                @foreach ($operationsOfficerStaff as $u)
                    <option value="{{ $u->id }}" @selected((string) old('operations_officer_user_id', isset($report) ? $report->operations_officer_user_id : '' ) === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </optgroup>
            <optgroup label="{{ __('รปภ.') }}">
                @foreach ($operationsOfficerGuards as $u)
                    <option value="{{ $u->id }}" @selected((string) old('operations_officer_user_id', isset($report) ? $report->operations_officer_user_id : '' ) === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </optgroup>
        </select>
        @error('operations_officer_user_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="form-group col-md-4">
        <label class="form-label" for="guard_inspection_client_id">{{ __('หน่วยงาน') }} <span class="text-danger">*</span></label>
        {!! Form::select(
            'client_id',
            ['' => __('เลือก')] + $clientOptions->toArray(),
            old('client_id', isset($report) ? $report->client_id : ''),
            [
                'class' => 'form-control form-select' . ($errors->has('client_id') ? ' is-invalid' : ''),
                'id' => 'guard_inspection_client_id',
                'required' => true,
            ]
        ) !!}
        @error('client_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="form-group col-md-4">
        {{ Form::label('inspection_date', __('วันที่'), ['class' => 'form-label']) }}
        {{ Form::text('inspection_date', old('inspection_date', isset($report) ? $report->inspection_date?->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'id' => 'inspection_date', 'required' => true, 'readonly' => true]) }}
        @error('inspection_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>

@error('rows')<div class="alert alert-danger">{{ $message }}</div>@enderror
@error('signature')<div class="alert alert-danger">{{ $message }}</div>@enderror

<h6 class="mb-2">{{ __('รายการตรวจ') }}</h6>
<div class="table-responsive mb-2" id="inspection-rows-wrapper">
    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th rowspan="2" style="min-width: 120px;">{{ __('หน่วยงาน') }}</th>
                <th colspan="2" class="text-center">{{ __('การปฏิบัติ') }}</th>
                <th rowspan="2" style="min-width: 140px;">{{ __('รายชื่อ รปภ') }}</th>
                <th colspan="4" class="text-center">{{ __('รายการตรวจ') }}</th>
                <th rowspan="2" style="min-width: 200px;">{{ __('ลงชื่อ รปภ') }}</th>
                <th rowspan="2" style="min-width: 160px;">{{ __('แนบไฟล์') }}</th>
                <th rowspan="2" style="width: 44px;"></th>
            </tr>
            <tr>
                <th style="min-width: 72px;">{{ __('เวลาเข้า') }}</th>
                <th style="min-width: 72px;">{{ __('เวลาออก') }}</th>
                <th style="min-width: 90px;">{{ __('ทรงผม/หนวด') }}</th>
                <th style="min-width: 90px;">{{ __('เครื่องแบบ/อุปกรณ์') }}</th>
                <th style="min-width: 90px;">{{ __('อุปกรณ์ประจำหน่วย') }}</th>
                <th style="min-width: 90px;">{{ __('หน้าที่ปฏิบัติงาน') }}</th>
            </tr>
        </thead>
        <tbody class="inspection-rows-tbody">
            @foreach ($rowData as $idx => $row)
                @php $r = is_array($row) ? $row : []; @endphp
                <tr class="inspection-row">
                    <td><input type="text" name="rows[{{ $idx }}][unit_name]" value="{{ $r['unit_name'] ?? '' }}" class="form-control form-control-sm"></td>
                    <td><input type="text" name="rows[{{ $idx }}][time_in]" value="{{ $r['time_in'] ?? '' }}" class="form-control form-control-sm" placeholder="--:--"></td>
                    <td><input type="text" name="rows[{{ $idx }}][time_out]" value="{{ $r['time_out'] ?? '' }}" class="form-control form-control-sm" placeholder="--:--"></td>
                    <td><input type="text" name="rows[{{ $idx }}][guard_names]" value="{{ $r['guard_names'] ?? '' }}" class="form-control form-control-sm js-guard-names-input" autocomplete="off"></td>
                    <td><input type="text" name="rows[{{ $idx }}][check_hair]" value="{{ $r['check_hair'] ?? '' }}" class="form-control form-control-sm"></td>
                    <td><input type="text" name="rows[{{ $idx }}][check_uniform]" value="{{ $r['check_uniform'] ?? '' }}" class="form-control form-control-sm"></td>
                    <td><input type="text" name="rows[{{ $idx }}][check_unit_equipment]" value="{{ $r['check_unit_equipment'] ?? '' }}" class="form-control form-control-sm"></td>
                    <td><input type="text" name="rows[{{ $idx }}][check_duties]" value="{{ $r['check_duties'] ?? '' }}" class="form-control form-control-sm"></td>
                    <td class="js-guard-sig-cell p-1 align-top" style="min-width: 200px;" data-row-index="{{ $idx }}">
                        <div class="js-guard-sig-pads">
                            @php
                                $namesSig = \App\Services\GuardInspectionReportSignatureService::splitGuardNames($r['guard_names'] ?? '');
                                $pathsSig = isset($r['guard_signature_paths']) && is_array($r['guard_signature_paths']) ? $r['guard_signature_paths'] : [];
                            @endphp
                            @foreach ($namesSig as $j => $gLabel)
                                <div class="mb-2 pb-2 border-bottom border-light">
                                    <div class="small text-muted mb-1">{{ $gLabel }}</div>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'gir'.$idx.'_'.$j, 'existingPath' => $pathsSig[$j] ?? null, 'sigIndex' => $j])
                                </div>
                            @endforeach
                        </div>
                    </td>
                    <td class="align-top small">
                        @php $existingAtt = $r['attachment_path'] ?? null; @endphp
                        @if (!empty($existingAtt) && is_string($existingAtt))
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($existingAtt) }}" target="_blank" rel="noopener" class="d-inline-block mb-1">{{ __('ดูไฟล์เดิม') }}</a>
                            <div class="form-check mb-1">
                                <input type="checkbox" name="rows[{{ $idx }}][remove_attachment]" value="1" class="form-check-input" id="gir_rm_att_{{ $idx }}">
                                <label class="form-check-label" for="gir_rm_att_{{ $idx }}">{{ __('ลบไฟล์เดิม') }}</label>
                            </div>
                        @endif
                        <input type="file" name="rows[{{ $idx }}][attachment]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,image/jpeg,image/png,application/pdf">
                        <span class="text-muted d-block mt-1" style="font-size: 0.72rem;">{{ __('JPG, PNG, PDF สูงสุด 5MB') }}</span>
                    </td>
                    <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm inspection-row-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <button type="button" class="btn btn-secondary btn-sm inspection-row-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
</div>

{{-- โหลดสคริปต์ลายเซ็นแม้ทุกแถวยังไม่มีชื่อรปภ. (ไม่มี pad ในเซลล์) --}}
<div class="d-none" aria-hidden="true">
    @include('partials.signature-pad-inline', ['roleKey' => 'gir_stub', 'existingPath' => null, 'sigIndex' => 0])
</div>

@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
<script>
$(function() {
    var prefillUrl = @json(route('guard-inspection-report.prefill-rows'));
    var prefillTimer;
    var minInspectionRows = 15;
    var lblClear = @json(__('ล้าง'));
    var lblAttachHint = @json(__('JPG, PNG, PDF สูงสุด 5MB'));
    var namesDebounce;

    function splitGuardNames(raw) {
        if (!raw || typeof raw !== 'string' || !String(raw).trim()) {
            return [];
        }
        return String(raw).split(/[\n\r,;]+/).map(function(s) { return s.trim(); }).filter(Boolean);
    }

    function escapeHtml(s) {
        return $('<div/>').text(s).html();
    }

    function buildSignaturePadHtml(roleKey, sigIndex) {
        return (
            '<div class="signature-pad-block mt-2" data-signature-pad data-role="' + roleKey + '" data-sig-index="' + sigIndex + '">' +
            '<canvas class="signature-pad-canvas border rounded bg-white d-block" width="300" height="120" style="max-width: 100%; touch-action: none;"></canvas>' +
            '<input type="hidden" name="signature_' + roleKey + '" value="" autocomplete="off" class="js-signature-data">' +
            '<input type="hidden" name="signature_clear_' + roleKey + '" value="0" class="js-signature-clear-input">' +
            '<div class="mt-1 d-flex flex-wrap gap-1">' +
            '<button type="button" class="btn btn-sm btn-outline-secondary js-signature-clear-canvas">' + lblClear + '</button>' +
            '</div></div>'
        );
    }

    function refreshGuardSigPadsForRow(rowIdx) {
        var $tr = $('.inspection-rows-tbody .inspection-row').eq(rowIdx);
        if (!$tr.length) {
            return;
        }
        var $cell = $tr.find('.js-guard-sig-cell');
        var $pads = $cell.find('.js-guard-sig-pads');
        var names = splitGuardNames($tr.find('input[name*="[guard_names]"]').val());
        $pads.empty();
        names.forEach(function(label, j) {
            var rk = 'gir' + rowIdx + '_' + j;
            $pads.append(
                '<div class="mb-2 pb-2 border-bottom border-light">' +
                '<div class="small text-muted mb-1">' + escapeHtml(label) + '</div>' +
                buildSignaturePadHtml(rk, j) +
                '</div>'
            );
        });
        $cell.attr('data-row-index', rowIdx);
        $cell.find('.signature-pad-block').each(function() {
            if (window.initSignaturePadBlock) {
                window.initSignaturePadBlock(this);
            }
        });
    }

    function refreshAllGuardSigPads() {
        $('.inspection-rows-tbody .inspection-row').each(function(i) {
            refreshGuardSigPadsForRow(i);
        });
    }

    function schedulePrefill() {
        clearTimeout(prefillTimer);
        prefillTimer = setTimeout(maybePrefillRows, 350);
    }

    function maybePrefillRows() {
        var cid = $('#guard_inspection_client_id').val();
        var d = $('#inspection_date').val();
        if (!cid || !d) {
            return;
        }
        $.getJSON(prefillUrl, { client_id: cid, date: d })
            .done(function(res) {
                var rows = res.rows || [];
                while (rows.length < minInspectionRows) {
                    rows.push({
                        unit_name: '',
                        time_in: '',
                        time_out: '',
                        guard_names: '',
                        check_hair: '',
                        check_uniform: '',
                        check_unit_equipment: '',
                        check_duties: ''
                    });
                }
                fillInspectionRows(rows);
            });
    }

    function fillInspectionRows(rows) {
        var $tb = $('.inspection-rows-tbody');
        $tb.empty();
        rows.forEach(function(r, idx) {
            r = r || {};
            $tb.append(inspectionRowTemplate(idx));
            var $tr = $tb.find('tr').last();
            $tr.find('input[name*="[unit_name]"]').val(r.unit_name || '');
            $tr.find('input[name*="[time_in]"]').val(r.time_in || '');
            $tr.find('input[name*="[time_out]"]').val(r.time_out || '');
            $tr.find('input[name*="[guard_names]"]').val(r.guard_names || '');
            $tr.find('input[name*="[check_hair]"]').val(r.check_hair || '');
            $tr.find('input[name*="[check_uniform]"]').val(r.check_uniform || '');
            $tr.find('input[name*="[check_unit_equipment]"]').val(r.check_unit_equipment || '');
            $tr.find('input[name*="[check_duties]"]').val(r.check_duties || '');
        });
        reindexInspectionRows();
        $('.inspection-rows-tbody .inspection-row').each(function(i) {
            refreshGuardSigPadsForRow(i);
        });
    }

    flatpickr('#inspection_date', {
        dateFormat: 'Y-m-d',
        locale: 'th',
        allowInput: false,
        onChange: function() {
            schedulePrefill();
        }
    });

    var $officer = $('#operations_officer_user_id');
    if ($.fn.select2 && $officer.length) {
        if ($officer.hasClass('select2-hidden-accessible')) {
            $officer.select2('destroy');
        }
        $officer.select2({
            width: '100%',
            placeholder: @json(__('เลือก')),
            allowClear: true,
            dropdownParent: $officer.closest('form'),
        });
    }

    var $clientSel = $('#guard_inspection_client_id');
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

    $('#guard_inspection_client_id').on('change', schedulePrefill);

    function inspectionRowTemplate(index) {
        return (
            '<tr class="inspection-row">' +
            '<td><input type="text" name="rows[' + index + '][unit_name]" class="form-control form-control-sm"></td>' +
            '<td><input type="text" name="rows[' + index + '][time_in]" class="form-control form-control-sm" placeholder="--:--"></td>' +
            '<td><input type="text" name="rows[' + index + '][time_out]" class="form-control form-control-sm" placeholder="--:--"></td>' +
            '<td><input type="text" name="rows[' + index + '][guard_names]" class="form-control form-control-sm js-guard-names-input" autocomplete="off"></td>' +
            '<td><input type="text" name="rows[' + index + '][check_hair]" class="form-control form-control-sm"></td>' +
            '<td><input type="text" name="rows[' + index + '][check_uniform]" class="form-control form-control-sm"></td>' +
            '<td><input type="text" name="rows[' + index + '][check_unit_equipment]" class="form-control form-control-sm"></td>' +
            '<td><input type="text" name="rows[' + index + '][check_duties]" class="form-control form-control-sm"></td>' +
            '<td class="js-guard-sig-cell p-1 align-top" style="min-width: 200px;" data-row-index="' + index + '"><div class="js-guard-sig-pads"></div></td>' +
            '<td class="align-top small">' +
            '<input type="file" name="rows[' + index + '][attachment]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,image/jpeg,image/png,application/pdf">' +
            '<span class="text-muted d-block mt-1" style="font-size: 0.72rem;">' + escapeHtml(lblAttachHint) + '</span></td>' +
            '<td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm inspection-row-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button></td>' +
            '</tr>'
        );
    }

    function reindexInspectionRows() {
        $('.inspection-rows-tbody .inspection-row').each(function(rowIdx) {
            $(this).find('input, textarea').each(function() {
                var n = $(this).attr('name');
                if (n && /^rows\[\d+\]/.test(n)) {
                    $(this).attr('name', n.replace(/rows\[\d+\]/, 'rows[' + rowIdx + ']'));
                }
            });
            $(this).find('.js-guard-sig-cell').attr('data-row-index', rowIdx);
            $(this).find('.signature-pad-block').each(function() {
                var $w = $(this);
                var j = $w.data('sig-index');
                if (j === undefined || j === null) {
                    return;
                }
                var rk = 'gir' + rowIdx + '_' + j;
                $w.attr('data-role', rk);
                $w.find('input.js-signature-data').attr('name', 'signature_' + rk);
                $w.find('input.js-signature-clear-input').attr('name', 'signature_clear_' + rk);
            });
        });
    }

    $(document).on('input', '.js-guard-names-input', function() {
        var $tr = $(this).closest('tr');
        var rowIdx = $tr.index();
        clearTimeout(namesDebounce);
        namesDebounce = setTimeout(function() {
            refreshGuardSigPadsForRow(rowIdx);
        }, 400);
    });

    $(document).on('click', '.inspection-row-add', function() {
        var next = $('.inspection-rows-tbody .inspection-row').length;
        $('.inspection-rows-tbody').append(inspectionRowTemplate(next));
        refreshGuardSigPadsForRow(next);
    });

    $(document).on('click', '.inspection-row-remove', function() {
        if ($('.inspection-rows-tbody .inspection-row').length <= 1) {
            return;
        }
        $(this).closest('tr').remove();
        reindexInspectionRows();
    });

    var gf = document.getElementById('guard-inspection-report-form');
    if (gf && window.bindSignatureSubmitToForm) {
        window.bindSignatureSubmitToForm(gf);
    }
});
</script>
@endpush
