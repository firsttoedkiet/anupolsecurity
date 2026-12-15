@php
    /** @var list<array<string, mixed>> $scheduleRows */
    use App\Models\InternalAuditSchedule as Ias;
    $auditTypeOld = old('audit_type', isset($schedule) ? $schedule->audit_type : Ias::AUDIT_TYPE_ANNUAL_PLAN);
    $prepDateVal = old(
        'prepared_date',
        isset($schedule) && $schedule->prepared_date ? $schedule->prepared_date->format('Y-m-d') : '',
    );
    $apprDateVal = old(
        'approval_date',
        isset($schedule) && $schedule->approval_date ? $schedule->approval_date->format('Y-m-d') : '',
    );
@endphp

<div class="mb-4">
    <label class="form-label d-block fw-semibold">{{ __('internal audit schedule type label') }}</label>
    @error('audit_type')
        <div class="text-danger small mb-2">{{ $message }}</div>
    @enderror
    <div class="d-flex flex-wrap gap-4 mt-2">
        <div class="form-check">
            {{ Form::radio('audit_type', Ias::AUDIT_TYPE_ANNUAL_PLAN, $auditTypeOld === Ias::AUDIT_TYPE_ANNUAL_PLAN, ['class' => 'form-check-input' . ($errors->has('audit_type') ? ' is-invalid' : ''), 'id' => 'ias_type_annual']) }}
            {{ Form::label('ias_type_annual', __('internal audit schedule type annual'), ['class' => 'form-check-label']) }}
        </div>
        <div class="form-check">
            {{ Form::radio('audit_type', Ias::AUDIT_TYPE_SPECIAL, $auditTypeOld === Ias::AUDIT_TYPE_SPECIAL, ['class' => 'form-check-input' . ($errors->has('audit_type') ? ' is-invalid' : ''), 'id' => 'ias_type_special']) }}
            {{ Form::label('ias_type_special', __('internal audit schedule type special'), ['class' => 'form-check-label']) }}
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label">{{ __('internal auditor list prepared by') }}</label>
        {{ Form::text('prepared_by', old('prepared_by', isset($schedule) ? $schedule->prepared_by : ''), ['class' => 'form-control' . ($errors->has('prepared_by') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('prepared_by')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('internal audit schedule footer date prepared') }}</label>
        {{ Form::date('prepared_date', $prepDateVal, ['class' => 'form-control' . ($errors->has('prepared_date') ? ' is-invalid' : '')]) }}
        @error('prepared_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('internal auditor list approved by') }}</label>
        {{ Form::text('approved_by', old('approved_by', isset($schedule) ? $schedule->approved_by : ''), ['class' => 'form-control' . ($errors->has('approved_by') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('approved_by')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('internal audit schedule footer date approved') }}</label>
        {{ Form::date('approval_date', $apprDateVal, ['class' => 'form-control' . ($errors->has('approval_date') ? ' is-invalid' : '')]) }}
        @error('approval_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th class="text-center align-middle" style="min-width: 3rem;">{{ __('internal audit schedule col no') }}</th>
                <th style="min-width: 7rem;">{{ __('internal audit schedule col audit date') }}</th>
                <th style="min-width: 6rem;">{{ __('internal audit schedule col time') }}</th>
                <th style="min-width: 7rem;">{{ __('internal audit schedule col department') }}</th>
                <th style="min-width: 8rem;">{{ __('internal audit schedule col audit topics') }}</th>
                <th style="min-width: 7rem;">{{ __('internal audit schedule col related docs') }}</th>
                <th style="min-width: 8rem;">{{ __('internal audit schedule col auditee') }}</th>
                <th style="min-width: 8rem;">{{ __('internal audit schedule col auditor') }}</th>
                <th style="min-width: 6rem;">{{ __('internal audit schedule col remarks') }}</th>
            </tr>
        </thead>
        <tbody id="internal-audit-schedule-rows">
            @foreach ($scheduleRows as $i => $row)
                @php
                    $dVal = $row['audit_date'] ?? '';
                    if ($dVal !== '' && strlen((string) $dVal) === 10 && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dVal)) {
                        // ok
                    } elseif ($dVal !== '') {
                        try {
                            $dVal = \Carbon\Carbon::parse($dVal)->format('Y-m-d');
                        } catch (\Throwable $e) {
                            $dVal = '';
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ Form::date("schedule_rows[{$i}][audit_date]", $dVal, ['class' => 'form-control form-control-sm']) }}</td>
                    <td>{{ Form::text("schedule_rows[{$i}][time_range]", $row['time_range'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("schedule_rows[{$i}][department]", $row['department'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("schedule_rows[{$i}][audit_topics]", $row['audit_topics'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("schedule_rows[{$i}][related_documents]", $row['related_documents'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("schedule_rows[{$i}][auditee]", $row['auditee'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("schedule_rows[{$i}][auditor]", $row['auditor'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("schedule_rows[{$i}][remarks]", $row['remarks'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($errors->has('schedule_rows') || $errors->has('schedule_rows.*'))
    <div class="text-danger small mb-2">{{ $errors->first('schedule_rows') ?: $errors->first() }}</div>
@endif

<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="internal-audit-schedule-add-row">
        <i class="ti ti-plus"></i> {{ __('internal audit schedule add row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="internal-audit-schedule-remove-row">
        <i class="ti ti-minus"></i> {{ __('internal audit schedule remove last row') }}
    </button>
</div>

@push('script-page')
    <script>
        (function () {
            const tbody = document.getElementById('internal-audit-schedule-rows');
            const maxRows = {{ \App\Services\InternalAuditScheduleService::MAX_INPUT_ROWS }};
            const minRows = {{ \App\Services\InternalAuditScheduleService::MIN_PRINT_ROWS }};
            if (!tbody) {
                return;
            }

            function renameRowInputs(tr, idx) {
                tr.querySelectorAll('input:not([type=checkbox]):not([type=radio]):not([type=hidden]), textarea').forEach(function (inp) {
                    if (!inp.name) {
                        return;
                    }
                    inp.name = inp.name.replace(/^schedule_rows\[\d+]/, 'schedule_rows[' + idx + ']');
                });
            }

            function setRowNo(cell, num) {
                if (cell) {
                    cell.textContent = String(num);
                }
            }

            document.getElementById('internal-audit-schedule-add-row')?.addEventListener('click', function () {
                if (tbody.rows.length >= maxRows) {
                    return;
                }
                const n = tbody.rows.length;
                const last = tbody.rows[tbody.rows.length - 1];
                const tr = last.cloneNode(true);
                renameRowInputs(tr, n);
                tr.querySelectorAll('input[type=text], input[type=date]').forEach(function (inp) {
                    inp.value = '';
                });
                tr.querySelectorAll('textarea').forEach(function (ta) {
                    ta.value = '';
                });
                tbody.appendChild(tr);
                tbody.querySelectorAll('tr').forEach(function (r, i) {
                    setRowNo(r.cells[0], i + 1);
                });
            });

            document.getElementById('internal-audit-schedule-remove-row')?.addEventListener('click', function () {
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
