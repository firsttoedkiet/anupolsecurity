@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขรายงานการพบผู้ว่าจ้าง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employer-meeting-report.index') }}">{{ __('รายงานการพบผู้ว่าจ้าง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($report, ['route' => ['employer-meeting-report.update', encrypt($report->id)], 'method' => 'PUT', 'id' => 'employer-meeting-report-form']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('รายงานการพบผู้ว่าจ้าง') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="form-group col-md-4">
                            {{ Form::label('department', __('หน่วยงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('department', null, ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('meeting_date', __('วันที่'), ['class' => 'form-label']) }}
                            {{ Form::text('meeting_date', $report->meeting_date?->format('Y-m-d'), ['class' => 'form-control', 'id' => 'meeting_date', 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('meeting_time', __('เวลา'), ['class' => 'form-label']) }}
                            @php $mt = preg_replace('/\s*น\.?\s*$/u', '', $report->meeting_time ?? ''); @endphp
                            {{ Form::text('meeting_time', old('meeting_time', $mt), ['class' => 'form-control', 'id' => 'meeting_time', 'placeholder' => __('เช่น 09:00 น.'), 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ผู้เข้าร่วมประชุมฝ่ายผู้ว่าจ้าง') }}</h6>
                    <div class="employer-attendees-wrapper mb-3">
                        <div class="employer-attendees-list">
                            @php $empAttendees = old('employer_attendees', $report->employer_attendees ?? ['']); @endphp
                            @if (empty($empAttendees)) @php $empAttendees = ['']; @endphp @endif
                            @foreach ($empAttendees as $idx => $val)
                            <div class="row employer-attendee-row mb-2 align-items-center">
                                <div class="form-group col-md-11">
                                    <div class="input-group">
                                        <span class="input-group-text employer-attendee-no">{{ $idx + 1 }}.</span>
                                        <input type="text" name="employer_attendees[]" value="{{ is_string($val) ? $val : '' }}" class="form-control" placeholder="{{ __('ชื่อผู้เข้าร่วม') }}">
                                    </div>
                                </div>
                                <div class="form-group col-md-1">
                                    <button type="button" class="btn btn-outline-danger btn-sm employer-attendee-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm employer-attendee-add">
                            <i class="ti ti-plus me-1"></i> {{ __('Add') }}
                        </button>
                    </div>

                    <h6 class="mb-2">{{ __('ผู้เข้าร่วมประชุมฝ่ายผู้รับจ้าง/บริษัท รปภ.') }}</h6>
                    <div class="contractor-attendees-wrapper mb-4">
                        <div class="contractor-attendees-list">
                            @php $conAttendees = old('contractor_attendees', $report->contractor_attendees ?? ['']); if (empty($conAttendees)) { $conAttendees = ['']; } @endphp
                            @foreach ($conAttendees as $idx => $val)
                            <div class="row contractor-attendee-row mb-2 align-items-center">
                                <div class="form-group col-md-11">
                                    <div class="input-group">
                                        <span class="input-group-text contractor-attendee-no">{{ $idx + 1 }}.</span>
                                        <input type="text" name="contractor_attendees[]" value="{{ is_string($val) ? $val : '' }}" class="form-control" placeholder="{{ __('ชื่อผู้เข้าร่วม') }}">
                                    </div>
                                </div>
                                <div class="form-group col-md-1">
                                    <button type="button" class="btn btn-outline-danger btn-sm contractor-attendee-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm contractor-attendee-add">
                            <i class="ti ti-plus me-1"></i> {{ __('Add') }}
                        </button>
                    </div>

                    <h6 class="mb-2">{{ __('ปัญหา/ข้อบกพร่องและการติดตามการแก้ไข') }}</h6>
                    <div class="table-responsive mb-4" id="issues-table-wrapper">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('ปัญหา/ข้อบกพร่อง') }}</th>
                                    <th>{{ __('การติดตามแก้ไขข้อบกพร่อง') }}</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody class="issues-tbody">
                                @php $issueItems = old('items', $report->items->sortBy('sort_order')->values()->map(fn($i)=>['problem'=>$i->problem,'follow_up'=>$i->follow_up])->toArray()); @endphp
                                @if (empty($issueItems)) @php $issueItems = [['problem'=>'','follow_up'=>'']]; @endphp @endif
                                @foreach ($issueItems as $idx => $row)
                                <tr class="issue-row">
                                    <td class="text-center align-middle issue-no">{{ $idx + 1 }}</td>
                                    <td><textarea name="items[{{ $idx }}][problem]" class="form-control form-control-sm" rows="2">{{ $row['problem'] ?? '' }}</textarea></td>
                                    <td><textarea name="items[{{ $idx }}][follow_up]" class="form-control form-control-sm" rows="2">{{ $row['follow_up'] ?? '' }}</textarea></td>
                                    <td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm issue-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm issue-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
                    </div>

                    <h6 class="mb-2">{{ __('รายการที่ทางผู้รับจ้างขอความร่วมมือจากผู้ว่าจ้าง') }}</h6>
                    <div class="form-group col-md-12 mb-4">
                        {{ Form::textarea('contractor_requests', null, ['class' => 'form-control', 'rows' => 4, 'placeholder' => __('กรอกรายการได้หลายบรรทัด')]) }}
                    </div>

                    <h6 class="mb-2">{{ __('ติดตามการดำเนินการครั้งที่ผ่านมา') }}</h6>
                    <div class="row mb-3">
                        <div class="form-group col-md-4">
                            {{ Form::label('prev_followup_date', __('วันที่ / เดือน / พ.ศ.'), ['class' => 'form-label']) }}
                            <input type="text" class="form-control" id="prev_followup_date" placeholder="{{ __('เลือกวันที่') }}" readonly>
                            {{ Form::hidden('prev_followup_day', old('prev_followup_day', $report->prev_followup_day), ['id' => 'prev_followup_day']) }}
                            {{ Form::hidden('prev_followup_month', old('prev_followup_month', $report->prev_followup_month), ['id' => 'prev_followup_month']) }}
                            {{ Form::hidden('prev_followup_year', old('prev_followup_year', $report->prev_followup_year), ['id' => 'prev_followup_year']) }}
                        </div>
                    </div>
                    <div class="form-group col-md-12 mb-4">
                        {{ Form::textarea('prev_followup', null, ['class' => 'form-control', 'rows' => 4, 'placeholder' => __('กรอกรายการได้หลายบรรทัด')]) }}
                    </div>

                    <h6 class="mt-4 mb-2">{{ __('ลายเซ็นในเอกสาร') }}</h6>
                    <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องที่เกี่ยวข้อง (แสดงในหน้าพิมพ์)') }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ตัวแทน/ผู้ว่าจ้าง') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'employer', 'existingPath' => $report->employer_signature])
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ตัวแทน/ผู้รับจ้าง') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'contractor', 'existingPath' => $report->contractor_signature])
                        </div>
                    </div>

                </div>
                <div class="card-footer">
                    <a href="{{ route('employer-meeting-report.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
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
    flatpickr('#meeting_date', {
        dateFormat: 'Y-m-d',
        locale: 'th',
        allowInput: false
    });
    flatpickr('#meeting_time', {
        enableTime: true,
        noCalendar: true,
        dateFormat: 'H:i',
        time_24hr: true,
        allowInput: false
    });
    var prevDay = '{{ old("prev_followup_day", $report->prev_followup_day) }}';
    var prevMonth = '{{ old("prev_followup_month", $report->prev_followup_month) }}';
    var prevYear = '{{ old("prev_followup_year", $report->prev_followup_year) }}';
    var prevDateStr = '';
    if (prevDay && prevMonth && prevYear) {
        var y = parseInt(prevYear) - 543;
        prevDateStr = y + '-' + String(prevMonth).padStart(2, '0') + '-' + String(prevDay).padStart(2, '0');
    }
    flatpickr('#prev_followup_date', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd/m/Y',
        locale: 'th',
        allowInput: false,
        defaultDate: prevDateStr || null,
        onChange: function(selectedDates) {
            if (selectedDates[0]) {
                var d = selectedDates[0];
                $('#prev_followup_day').val(d.getDate());
                $('#prev_followup_month').val(d.getMonth() + 1);
                $('#prev_followup_year').val(d.getFullYear() + 543);
            } else {
                $('#prev_followup_day, #prev_followup_month, #prev_followup_year').val('');
            }
        }
    });

    function updateEmployerAttendeeNumbers() {
        $('.employer-attendee-row').each(function(i) {
            $(this).find('.employer-attendee-no').text((i + 1) + '.');
        });
    }
    $('.contractor-attendee-add').on('click', function() {
        var $row = $('<div class="row contractor-attendee-row mb-2 align-items-center">' +
            '<div class="form-group col-md-11"><div class="input-group">' +
            '<span class="input-group-text contractor-attendee-no">1.</span>' +
            '<input type="text" name="contractor_attendees[]" class="form-control" placeholder="{{ __("ชื่อผู้เข้าร่วม") }}">' +
            '</div></div>' +
            '<div class="form-group col-md-1">' +
            '<button type="button" class="btn btn-outline-danger btn-sm contractor-attendee-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button>' +
            '</div></div>');
        $('.contractor-attendees-list').append($row);
        updateContractorAttendeeNumbers();
    });
    $('.contractor-attendees-wrapper').on('click', '.contractor-attendee-remove', function() {
        if ($('.contractor-attendee-row').length > 1) {
            $(this).closest('.contractor-attendee-row').remove();
            updateContractorAttendeeNumbers();
        }
    });
    function updateContractorAttendeeNumbers() {
        $('.contractor-attendee-row').each(function(i) {
            $(this).find('.contractor-attendee-no').text((i + 1) + '.');
        });
    }
    $('.employer-attendee-add').on('click', function() {
        var $row = $('<div class="row employer-attendee-row mb-2 align-items-center">' +
            '<div class="form-group col-md-11"><div class="input-group">' +
            '<span class="input-group-text employer-attendee-no">1.</span>' +
            '<input type="text" name="employer_attendees[]" class="form-control" placeholder="{{ __("ชื่อผู้เข้าร่วม") }}">' +
            '</div></div>' +
            '<div class="form-group col-md-1">' +
            '<button type="button" class="btn btn-outline-danger btn-sm employer-attendee-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button>' +
            '</div></div>');
        $('.employer-attendees-list').append($row);
        updateEmployerAttendeeNumbers();
    });
    $('.employer-attendees-wrapper').on('click', '.employer-attendee-remove', function() {
        if ($('.employer-attendee-row').length > 1) {
            $(this).closest('.employer-attendee-row').remove();
            updateEmployerAttendeeNumbers();
        }
    });

    function updateIssueNumbers() {
        $('.issue-row').each(function(i) {
            $(this).find('.issue-no').text(i + 1);
            $(this).find('textarea').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    var m = name.match(/items\[\d+\]\[(problem|follow_up)\]/);
                    if (m) $(this).attr('name', 'items[' + i + '][' + m[1] + ']');
                }
            });
        });
    }
    $('.issue-add').on('click', function() {
        var idx = $('.issue-row').length;
        var $row = $('<tr class="issue-row"><td class="text-center align-middle issue-no">' + (idx + 1) + '</td>' +
            '<td><textarea name="items[' + idx + '][problem]" class="form-control form-control-sm" rows="2"></textarea></td>' +
            '<td><textarea name="items[' + idx + '][follow_up]" class="form-control form-control-sm" rows="2"></textarea></td>' +
            '<td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm issue-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button></td></tr>');
        $('.issues-tbody').append($row);
        updateIssueNumbers();
    });
    $('#issues-table-wrapper').on('click', '.issue-remove', function() {
        if ($('.issue-row').length > 1) {
            $(this).closest('.issue-row').remove();
            updateIssueNumbers();
        }
    });
});
</script>
@endpush
