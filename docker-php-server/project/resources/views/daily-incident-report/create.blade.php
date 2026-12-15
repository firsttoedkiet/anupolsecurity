@extends('layouts.app')
@section('page-title')
    {{ __('สร้างรายงานเหตุการณ์ประจำวัน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('daily-incident-report.index') }}">{{ __('รายงานเหตุการณ์ประจำวัน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'daily-incident-report.store', 'method' => 'POST', 'id' => 'daily-incident-report-form']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('รายงานเหตุการณ์ประจำวัน ประจำหน่วยงาน') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        @if (in_array(auth()->user()->type ?? '', ['security guard', 'security_guard']))
                        <div class="form-group col-md-4">
                            {{ Form::label('guard_id', __('รปภ.'), ['class' => 'form-label']) }}
                            {{ Form::text('guard_name_display', auth()->user()->name ?? '-', ['class' => 'form-control bg-light', 'readonly' => 'readonly']) }}
                            {{ Form::hidden('guard_id', auth()->id()) }}
                        </div>
                        @elseif (Gate::check('manage daily incident report'))
                        <div class="form-group col-md-4">
                            {{ Form::label('guard_id', __('รปภ.'), ['class' => 'form-label']) }}
                            {!! Form::select('guard_id', $guards->pluck('name', 'id')->prepend(__('Select Guard'), ''), old('guard_id', auth()->id()), ['class' => 'form-control basic-select hidesearch']) !!}
                        </div>
                        @endif
                        <div class="form-group col-md-4">
                            {{ Form::label('report_date', __('วันที่รายงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('report_date', old('report_date', date('Y-m-d')), ['class' => 'form-control', 'id' => 'report_date', 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('unit_name', __('หน่วยงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('unit_name', old('unit_name', $guardInfo['unit_name'] ?? ''), ['class' => 'form-control', 'placeholder' => __('Enter unit name'), 'required' => 'required', 'id' => 'unit_name']) }}
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="form-group col-md-4">
                            {{ Form::label('recipient', __('เรียน'), ['class' => 'form-label']) }}
                            {{ Form::text('recipient', old('recipient'), ['class' => 'form-control', 'placeholder' => __('Enter recipient')]) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('reporter_name', __('กระผม'), ['class' => 'form-label']) }}
                            {{ Form::text('reporter_name', old('reporter_name', auth()->user()->name ?? ''), ['class' => 'form-control', 'placeholder' => __('Enter reporter name'), 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('reporter_position', __('ตำแหน่ง'), ['class' => 'form-label']) }}
                            {{ Form::text('reporter_position', old('reporter_position', $guardInfo['position'] ?? ''), ['class' => 'form-control', 'placeholder' => __('Enter position'), 'id' => 'reporter_position']) }}
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="form-group col-md-4">
                            {{ Form::label('duty_start_time', __('ปฏิบัติหน้าที่ตั้งแต่เวลา'), ['class' => 'form-label']) }}
                            {{ Form::text('duty_start_time', old('duty_start_time'), ['class' => 'form-control', 'id' => 'duty_start_time', 'placeholder' => __('เช่น 08:00'), 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('duty_end_time', __('ถึงเวลา'), ['class' => 'form-label']) }}
                            {{ Form::text('duty_end_time', old('duty_end_time'), ['class' => 'form-control', 'id' => 'duty_end_time', 'placeholder' => __('เช่น 20:00'), 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ขอรายงานเหตุการณ์ประจำวันดังมีรายละเอียดดังนี้') }}</h6>
                    <div class="table-responsive mb-4" id="entries-table-wrapper">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th style="width: 140px;">{{ __('วัน เดือน ปี') }}</th>
                                    <th style="width: 100px;">{{ __('เวลา') }}</th>
                                    <th>{{ __('รายงานเหตุการณ์') }}</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody class="entries-tbody">
                                @php
                                    $entries = old('entries', $incidentEntries ?? []);
                                    if (empty($entries)) { $entries = [['incident_date'=>'','incident_time'=>'','description'=>'']]; }
                                @endphp
                                @foreach ($entries as $idx => $row)
                                <tr class="entry-row">
                                    <td class="text-center align-middle entry-no">{{ $idx + 1 }}</td>
                                    <td><input type="text" name="entries[{{ $idx }}][incident_date]" value="{{ $row['incident_date'] ?? '' }}" class="form-control form-control-sm entry-date" placeholder="{{ __('วันที่') }}" readonly></td>
                                    <td><input type="text" name="entries[{{ $idx }}][incident_time]" value="{{ $row['incident_time'] ?? '' }}" class="form-control form-control-sm entry-time" placeholder="{{ __('เวลา') }}" readonly></td>
                                    <td><textarea name="entries[{{ $idx }}][description]" class="form-control form-control-sm" rows="2">{{ $row['description'] ?? '' }}</textarea></td>
                                    <td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm entry-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm entry-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
                    </div>

                    <h6 class="mb-2">{{ __('รายชื่อพนักงานปฏิบัติหน้าที่') }}</h6>
                    <div class="staff-names-wrapper mb-3">
                        <div class="staff-names-list">
                            @php $staffNames = old('staff_names', ['']); if (empty($staffNames)) { $staffNames = ['']; } @endphp
                            @foreach ($staffNames as $idx => $val)
                            <div class="row staff-name-row mb-2 align-items-center">
                                <div class="form-group col-md-11">
                                    <div class="input-group">
                                        <span class="input-group-text staff-name-no">{{ $idx + 1 }}.</span>
                                        <input type="text" name="staff_names[]" value="{{ is_string($val) ? $val : '' }}" class="form-control" placeholder="{{ __('ชื่อพนักงาน') }}">
                                    </div>
                                </div>
                                <div class="form-group col-md-1">
                                    <button type="button" class="btn btn-outline-danger btn-sm staff-name-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm staff-name-add">
                            <i class="ti ti-plus me-1"></i> {{ __('Add') }}
                        </button>
                    </div>

                    <h6 class="mt-4 mb-2">{{ __('ลายเซ็นในเอกสาร') }}</h6>
                    <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องที่เกี่ยวข้อง (แสดงในหน้าพิมพ์) สามารถแก้ไขภายหลังได้') }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('หัวหน้าชุด/ฝ่ายปฏิบัติการ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'team_leader', 'existingPath' => null])
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ผู้จัดการ/ผู้มีอำนาจผู้ว่าจ้าง') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'employer_manager', 'existingPath' => null])
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ผู้ส่งหน้าที่') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'duty_sender', 'existingPath' => null])
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ผู้รับหน้าที่') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'duty_receiver', 'existingPath' => null])
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('daily-incident-report.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
<script>
$(function() {
    flatpickr('#report_date', { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
    flatpickr('#duty_start_time', { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
    flatpickr('#duty_end_time', { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });

    function updateEntryNumbers() {
        $('.entry-row').each(function(i) {
            $(this).find('.entry-no').text(i + 1);
            $(this).find('input, textarea').each(function() {
                var name = $(this).attr('name');
                if (name && name.match(/entries\[\d+\]/)) {
                    $(this).attr('name', name.replace(/entries\[\d+\]/, 'entries[' + i + ']'));
                }
            });
        });
    }

    function addEntryRow() {
        var idx = $('.entry-row').length;
        var $row = $('<tr class="entry-row">' +
            '<td class="text-center align-middle entry-no">' + (idx + 1) + '</td>' +
            '<td><input type="text" name="entries[' + idx + '][incident_date]" class="form-control form-control-sm entry-date" placeholder="{{ __("วันที่") }}" readonly></td>' +
            '<td><input type="text" name="entries[' + idx + '][incident_time]" class="form-control form-control-sm entry-time" placeholder="{{ __("เวลา") }}" readonly></td>' +
            '<td><textarea name="entries[' + idx + '][description]" class="form-control form-control-sm" rows="2"></textarea></td>' +
            '<td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm entry-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button></td></tr>');
        $('.entries-tbody').append($row);
        $row.find('.entry-date').flatpickr({ dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
        $row.find('.entry-time').flatpickr({ enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
        updateEntryNumbers();
    }

    $('.entry-add').on('click', addEntryRow);
    $('#entries-table-wrapper').on('click', '.entry-remove', function() {
        if ($('.entry-row').length > 1) {
            $(this).closest('.entry-row').remove();
            updateEntryNumbers();
        }
    });

    $('.entries-tbody .entry-date').each(function() {
        if (!$(this).data('flatpickr')) {
            flatpickr(this, { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
        }
    });
    $('.entries-tbody .entry-time').each(function() {
        if (!$(this).data('flatpickr')) {
            flatpickr(this, { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
        }
    });

    function updateStaffNameNumbers() {
        $('.staff-name-row').each(function(i) {
            $(this).find('.staff-name-no').text((i + 1) + '.');
        });
    }
    $('.staff-name-add').on('click', function() {
        var $row = $('<div class="row staff-name-row mb-2 align-items-center">' +
            '<div class="form-group col-md-11"><div class="input-group">' +
            '<span class="input-group-text staff-name-no">1.</span>' +
            '<input type="text" name="staff_names[]" class="form-control" placeholder="{{ __("ชื่อพนักงาน") }}">' +
            '</div></div>' +
            '<div class="form-group col-md-1">' +
            '<button type="button" class="btn btn-outline-danger btn-sm staff-name-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button>' +
            '</div></div>');
        $('.staff-names-list').append($row);
        updateStaffNameNumbers();
    });
    $('.staff-names-wrapper').on('click', '.staff-name-remove', function() {
        if ($('.staff-name-row').length > 1) {
            $(this).closest('.staff-name-row').remove();
            updateStaffNameNumbers();
        }
    });

    var guardDetailsUrl = '{{ route("daily-incident-report.guard-details", ["guardId" => "__ID__"]) }}';
    var incidentEntriesUrl = '{{ route("daily-incident-report.incident-entries") }}';

    function refreshGuardDetails(guardId) {
        if (!guardId || !guardDetailsUrl) return;
        $.get(guardDetailsUrl.replace('__ID__', guardId)).done(function(data) {
            if (data.error) return;
            $('#unit_name').val(data.unit_name || '');
            $('#reporter_position').val(data.position || '');
        });
    }

    function refreshIncidentEntries() {
        var guardId = $('select[name="guard_id"]').val() || $('input[name="guard_id"]').val();
        var reportDate = $('#report_date').val();
        if (!guardId || !reportDate) return;
        $.get(incidentEntriesUrl, { guard_id: guardId, report_date: reportDate }).done(function(data) {
            if (data.error || !data.entries || data.entries.length === 0) {
                if (!data.entries || data.entries.length === 0) {
                    $('.entries-tbody').html('<tr class="entry-row"><td class="text-center align-middle entry-no">1</td><td><input type="text" name="entries[0][incident_date]" class="form-control form-control-sm entry-date" placeholder="{{ __("วันที่") }}" readonly></td><td><input type="text" name="entries[0][incident_time]" class="form-control form-control-sm entry-time" placeholder="{{ __("เวลา") }}" readonly></td><td><textarea name="entries[0][description]" class="form-control form-control-sm" rows="2"></textarea></td><td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm entry-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button></td></tr>');
                    $('.entries-tbody .entry-date').flatpickr({ dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
                    $('.entries-tbody .entry-time').flatpickr({ enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
                }
                return;
            }
            var html = '';
            data.entries.forEach(function(row, i) {
                html += '<tr class="entry-row"><td class="text-center align-middle entry-no">' + (i + 1) + '</td><td><input type="text" name="entries[' + i + '][incident_date]" value="' + (row.incident_date || '') + '" class="form-control form-control-sm entry-date" placeholder="{{ __("วันที่") }}" readonly></td><td><input type="text" name="entries[' + i + '][incident_time]" value="' + (row.incident_time || '') + '" class="form-control form-control-sm entry-time" placeholder="{{ __("เวลา") }}" readonly></td><td><textarea name="entries[' + i + '][description]" class="form-control form-control-sm" rows="2">' + (row.description || '').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</textarea></td><td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm entry-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button></td></tr>';
            });
            $('.entries-tbody').html(html);
            $('.entries-tbody .entry-date').each(function() { if (!$(this).data('flatpickr')) flatpickr(this, { dateFormat: 'Y-m-d', locale: 'th', allowInput: false }); });
            $('.entries-tbody .entry-time').each(function() { if (!$(this).data('flatpickr')) flatpickr(this, { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false }); });
        });
    }

    $('select[name="guard_id"]').on('change', function() {
        refreshGuardDetails($(this).val());
        refreshIncidentEntries();
    });
    $('#report_date').on('change', function() { refreshIncidentEntries(); });
});
</script>
@endpush
