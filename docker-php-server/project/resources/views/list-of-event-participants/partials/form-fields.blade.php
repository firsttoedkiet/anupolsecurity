@php
    /** @var list<array<string, mixed>> $participants */
@endphp

<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label">{{ __('event participant list course name') }} <span class="text-danger">*</span></label>
        {{ Form::text('course_name', old('course_name', isset($eventParticipantList) ? $eventParticipantList->course_name : ''), ['class' => 'form-control' . ($errors->has('course_name') ? ' is-invalid' : ''), 'autocomplete' => 'off', 'required' => true]) }}
        @error('course_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('event participant list event date') }} <span class="text-danger">*</span></label>
        {{ Form::date('event_date', old('event_date', isset($eventParticipantList) && $eventParticipantList->event_date ? $eventParticipantList->event_date->format('Y-m-d') : ''), ['class' => 'form-control' . ($errors->has('event_date') ? ' is-invalid' : ''), 'required' => true]) }}
        @error('event_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('event participant list event time') }}</label>
        {{ Form::text('event_time', old('event_time', isset($eventParticipantList) ? $eventParticipantList->event_time : ''), ['class' => 'form-control' . ($errors->has('event_time') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('event_time')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('event participant list location') }}</label>
        {{ Form::text('location', old('location', isset($eventParticipantList) ? $eventParticipantList->location : ''), ['class' => 'form-control' . ($errors->has('location') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('location')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('event participant list instructor') }}</label>
        {{ Form::text('instructor_name', old('instructor_name', isset($eventParticipantList) ? $eventParticipantList->instructor_name : ''), ['class' => 'form-control' . ($errors->has('instructor_name') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('instructor_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th rowspan="2" class="text-center align-middle" style="min-width: 3rem;">{{ __('event participant list col no') }}</th>
                <th rowspan="2" style="min-width: 10rem;">{{ __('event participant list col name') }}</th>
                <th rowspan="2" style="min-width: 8rem;">{{ __('event participant list col position') }}</th>
                <th colspan="2" class="text-center">{{ __('event participant list col signature') }}</th>
                <th rowspan="2" style="min-width: 9rem;">{{ __('event participant list col evaluation') }}</th>
            </tr>
            <tr>
                <th class="text-center small" style="min-width: 4rem;">{{ __('event participant list morning') }}</th>
                <th class="text-center small" style="min-width: 4rem;">{{ __('event participant list afternoon') }}</th>
            </tr>
        </thead>
        <tbody id="event-participant-list-rows">
            @foreach ($participants as $i => $row)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ Form::text("participants[{$i}][full_name]", $row['full_name'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("participants[{$i}][position]", $row['position'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td class="text-center align-middle">
                        {{ Form::hidden("participants[{$i}][attendance_morning]", 0) }}
                        {{ Form::checkbox("participants[{$i}][attendance_morning]", 1, ! empty($row['attendance_morning']), ['class' => 'form-check-input']) }}
                    </td>
                    <td class="text-center align-middle">
                        {{ Form::hidden("participants[{$i}][attendance_afternoon]", 0) }}
                        {{ Form::checkbox("participants[{$i}][attendance_afternoon]", 1, ! empty($row['attendance_afternoon']), ['class' => 'form-check-input']) }}
                    </td>
                    <td>{{ Form::text("participants[{$i}][evaluation_result]", $row['evaluation_result'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($errors->has('participants') || $errors->has('participants.*'))
    <div class="text-danger small mb-2">{{ $errors->first('participants') ?: $errors->first() }}</div>
@endif

<div class="border rounded p-3 mb-4">
    <div class="fw-semibold mb-2">{{ __('event participant list eval note title') }}</div>
    <div class="row g-2 align-items-center mb-2">
        <div class="col-auto">
            {{ Form::hidden('eval_method_exam', 0) }}
            {{ Form::checkbox('eval_method_exam', 1, old('eval_method_exam', isset($eventParticipantList) ? $eventParticipantList->eval_method_exam : false), ['class' => 'form-check-input', 'id' => 'eval_method_exam']) }}
            {{ Form::label('eval_method_exam', __('event participant list eval exam'), ['class' => 'form-check-label']) }}
        </div>
        <div class="col-auto">
            {{ Form::hidden('eval_method_practical', 0) }}
            {{ Form::checkbox('eval_method_practical', 1, old('eval_method_practical', isset($eventParticipantList) ? $eventParticipantList->eval_method_practical : false), ['class' => 'form-check-input', 'id' => 'eval_method_practical']) }}
            {{ Form::label('eval_method_practical', __('event participant list eval practical'), ['class' => 'form-check-label']) }}
        </div>
        <div class="col-auto">
            {{ Form::hidden('eval_method_activity', 0) }}
            {{ Form::checkbox('eval_method_activity', 1, old('eval_method_activity', isset($eventParticipantList) ? $eventParticipantList->eval_method_activity : false), ['class' => 'form-check-input', 'id' => 'eval_method_activity']) }}
            {{ Form::label('eval_method_activity', __('event participant list eval activity'), ['class' => 'form-check-label']) }}
        </div>
    </div>
    <label class="form-label">{{ __('event participant list eval other') }}</label>
    {{ Form::textarea('eval_method_other_detail', old('eval_method_other_detail', isset($eventParticipantList) ? $eventParticipantList->eval_method_other_detail : ''), ['class' => 'form-control' . ($errors->has('eval_method_other_detail') ? ' is-invalid' : ''), 'rows' => 2, 'autocomplete' => 'off']) }}
    @error('eval_method_other_detail')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="event-participant-list-add-row">
        <i class="ti ti-plus"></i> {{ __('event participant list add row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="event-participant-list-remove-row">
        <i class="ti ti-minus"></i> {{ __('event participant list remove last row') }}
    </button>
</div>

@push('script-page')
    <script>
        (function () {
            const tbody = document.getElementById('event-participant-list-rows');
            const maxRows = {{ \App\Services\EventParticipantListService::MAX_INPUT_ROWS }};
            const minRows = {{ \App\Services\EventParticipantListService::MIN_PRINT_ROWS }};
            if (!tbody) {
                return;
            }

            function renameRowInputs(tr, idx) {
                tr.querySelectorAll('input:not([type=checkbox]):not([type=hidden]), textarea').forEach(function (inp) {
                    if (!inp.name) {
                        return;
                    }
                    inp.name = inp.name.replace(/^participants\[\d+]/, 'participants[' + idx + ']');
                });
                tr.querySelectorAll('input[type=hidden][name^="participants["]').forEach(function (h) {
                    h.name = h.name.replace(/^participants\[\d+]/, 'participants[' + idx + ']');
                });
                tr.querySelectorAll('input[type=checkbox][name^="participants["]').forEach(function (c) {
                    c.name = c.name.replace(/^participants\[\d+]/, 'participants[' + idx + ']');
                });
            }

            function setRowNo(cell, num) {
                if (cell) {
                    cell.textContent = String(num);
                }
            }

            document.getElementById('event-participant-list-add-row')?.addEventListener('click', function () {
                if (tbody.rows.length >= maxRows) {
                    return;
                }
                const n = tbody.rows.length;
                const last = tbody.rows[tbody.rows.length - 1];
                const tr = last.cloneNode(true);
                renameRowInputs(tr, n);
                tr.querySelectorAll('input[type=text]').forEach(function (inp) {
                    inp.value = '';
                });
                tr.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
                    cb.checked = false;
                });
                tbody.appendChild(tr);
                tbody.querySelectorAll('tr').forEach(function (r, i) {
                    setRowNo(r.cells[0], i + 1);
                });
            });

            document.getElementById('event-participant-list-remove-row')?.addEventListener('click', function () {
                if (tbody.rows.length <= minRows) {
                    return;
                }
                tbody.deleteRow(tbody.rows.length - 1);
                tbody.querySelectorAll('tr').forEach(function (r, i) {
                    renameRowInputs(r, i);
                    setRowNo(r.cells[0], i + 1);
                });
            });
        })();
    </script>
@endpush
