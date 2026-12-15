@php
    /** @var list<array<string, string>> $rows */
    /** @var array<string, string> $departmentOptions */
@endphp
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">{{ __('calibration history department') }}</label>
        {!! Form::select(
            'department',
            $departmentOptions,
            old('department', $calibrationHistory?->department ?? ''),
            [
                'class' => 'form-control calibration-history-department-select',
                'id' => 'calibration_history_department',
                'autocomplete' => 'off',
            ],
        ) !!}
        @error('department')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('calibration history page no') }}</label>
        {{ Form::text('page_no', old('page_no', $calibrationHistory?->page_no ?? ''), ['class' => 'form-control' . ($errors->has('page_no') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('page_no')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('calibration history equipment type') }}</label>
        {{ Form::text('equipment_type', old('equipment_type', $calibrationHistory?->equipment_type ?? ''), ['class' => 'form-control' . ($errors->has('equipment_type') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('equipment_type')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('calibration history equipment name') }}</label>
        {{ Form::text('equipment_name', old('equipment_name', $calibrationHistory?->equipment_name ?? ''), ['class' => 'form-control' . ($errors->has('equipment_name') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('equipment_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th style="min-width: 7rem;">{{ __('calibration history col date') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col code') }}</th>
                <th style="min-width: 8rem;">{{ __('calibration history col brand') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col registration') }}</th>
                <th style="min-width: 5rem;">{{ __('calibration history col price') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col acquisition') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col stationed') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col payment') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col changes') }}</th>
                <th style="min-width: 6rem;">{{ __('calibration history col remarks') }}</th>
            </tr>
        </thead>
        <tbody id="calibration-history-rows">
            @foreach ($rows as $i => $row)
                <tr>
                    <td>{{ Form::text("rows[{$i}][date]", $row['date'] ?? '', ['class' => 'form-control form-control-sm js-calibration-history-date', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][code_no]", $row['code_no'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][brand_model]", $row['brand_model'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][registration_no]", $row['registration_no'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][unit_price_baht]", $row['unit_price_baht'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][acquisition_method]", $row['acquisition_method'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][stationed_at]", $row['stationed_at'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][payment_proof]", $row['payment_proof'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][changes]", $row['changes'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][remarks]", $row['remarks'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if ($errors->has('rows') || $errors->has('rows.*'))
    <div class="text-danger small mb-2">{{ $errors->first('rows') ?: $errors->first() }}</div>
@endif

<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="calibration-history-add-row">
        <i class="ti ti-plus"></i> {{ __('calibration history add row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="calibration-history-remove-row">
        <i class="ti ti-minus"></i> {{ __('calibration history remove last row') }}
    </button>
</div>

@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush

@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
    <script>
        $(function () {
            if ($.fn.select2 && $('#calibration_history_department').length) {
                $('#calibration_history_department').select2({
                    width: '100%',
                    placeholder: @json(__('calibration history department select placeholder')),
                    allowClear: true,
                    dropdownParent: $('#calibration_history_department').closest('form'),
                });
            }
        });
    </script>
    <script>
        (function () {
            function calibrationHistoryDatePickrOpts() {
                return { dateFormat: 'Y-m-d', locale: 'th', allowInput: true };
            }

            function initCalibrationHistoryDates(root) {
                if (typeof flatpickr === 'undefined') {
                    return;
                }
                (root || document).querySelectorAll('.js-calibration-history-date').forEach(function (el) {
                    if (!el._flatpickr) {
                        flatpickr(el, calibrationHistoryDatePickrOpts());
                    }
                });
            }

            const tbody = document.getElementById('calibration-history-rows');
            const maxRows = {{ \App\Services\CalibrationHistoryService::MAX_INPUT_ROWS }};
            const minRows = {{ \App\Services\CalibrationHistoryService::MIN_PRINT_ROWS }};
            if (!tbody) {
                return;
            }

            initCalibrationHistoryDates(tbody);

            document.getElementById('calibration-history-add-row')?.addEventListener('click', function () {
                if (tbody.rows.length >= maxRows) {
                    return;
                }
                const n = tbody.rows.length;
                const last = tbody.rows[tbody.rows.length - 1];
                const tr = last.cloneNode(true);
                tr.querySelectorAll('.js-calibration-history-date').forEach(function (inp) {
                    if (inp._flatpickr) {
                        inp._flatpickr.destroy();
                    }
                });
                tr.querySelectorAll('input').forEach(function (inp) {
                    inp.value = '';
                    if (inp.name) {
                        inp.name = inp.name.replace(/^rows\[\d+\]/, 'rows[' + n + ']');
                    }
                });
                tbody.appendChild(tr);
                initCalibrationHistoryDates(tr);
            });

            document.getElementById('calibration-history-remove-row')?.addEventListener('click', function () {
                if (tbody.rows.length <= minRows) {
                    return;
                }
                const tr = tbody.rows[tbody.rows.length - 1];
                tr.querySelectorAll('.js-calibration-history-date').forEach(function (inp) {
                    if (inp._flatpickr) {
                        inp._flatpickr.destroy();
                    }
                });
                tbody.deleteRow(tbody.rows.length - 1);
            });
        })();
    </script>
@endpush
