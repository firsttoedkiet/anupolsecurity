@php
    /** @var list<array<string, mixed>> $rows */
    $preparedVal = old(
        'prepared_reviewed_date',
        isset($riskAssessmentRegister) && $riskAssessmentRegister->prepared_reviewed_date
            ? $riskAssessmentRegister->prepared_reviewed_date->format('Y-m-d')
            : '',
    );
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">{{ __('risk assessment register org unit') }}</label>
        {{ Form::text('organization_unit', old('organization_unit', isset($riskAssessmentRegister) ? $riskAssessmentRegister->organization_unit : ''), ['class' => 'form-control' . ($errors->has('organization_unit') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('organization_unit')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('risk assessment register approver') }}</label>
        {{ Form::text('approver_name', old('approver_name', isset($riskAssessmentRegister) ? $riskAssessmentRegister->approver_name : ''), ['class' => 'form-control' . ($errors->has('approver_name') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('approver_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('risk assessment register prepared date') }}</label>
        {{ Form::date('prepared_reviewed_date', $preparedVal, ['class' => 'form-control' . ($errors->has('prepared_reviewed_date') ? ' is-invalid' : '')]) }}
        @error('prepared_reviewed_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('risk assessment register revision no') }}</label>
        {{ Form::text('revision_no', old('revision_no', isset($riskAssessmentRegister) ? $riskAssessmentRegister->revision_no : ''), ['class' => 'form-control' . ($errors->has('revision_no') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('revision_no')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('risk assessment register year be') }}</label>
        {{ Form::text('year_be', old('year_be', isset($riskAssessmentRegister) ? $riskAssessmentRegister->year_be : ''), ['class' => 'form-control' . ($errors->has('year_be') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('year_be')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<p class="small text-muted mb-2">{{ __('risk assessment register significance note') }}</p>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th style="min-width: 2.5rem;" rowspan="2">{{ __('knowledge register col no') }}</th>
                <th style="min-width: 6rem;" rowspan="2">{{ __('risk assessment register col department') }}</th>
                <th style="min-width: 6rem;" rowspan="2">{{ __('risk assessment register col process') }}</th>
                <th style="min-width: 8rem;" rowspan="2">{{ __('risk assessment register col risk issue') }}</th>
                <th style="min-width: 6rem;" rowspan="2">{{ __('risk assessment register col impact') }}</th>
                <th class="text-center small" colspan="3">{{ __('risk assessment register col likelihood') }}</th>
                <th class="text-center small" rowspan="2" style="min-width: 3rem;">{{ __('risk assessment register col total l') }}</th>
                <th class="text-center small" colspan="4">{{ __('risk assessment register col severity') }}</th>
                <th class="text-center small" rowspan="2" style="min-width: 3rem;">{{ __('risk assessment register col total c') }}</th>
                <th class="text-center small" rowspan="2" style="min-width: 3rem;">{{ __('risk assessment register col total score') }}</th>
                <th class="text-center small" rowspan="2" style="min-width: 3rem;">{{ __('risk assessment register col significance') }}</th>
                <th style="min-width: 7rem;" rowspan="2">{{ __('risk assessment register col treatment') }}</th>
            </tr>
            <tr>
                <th class="small text-center">L1</th>
                <th class="small text-center">L2</th>
                <th class="small text-center">L3</th>
                <th class="small text-center">C1</th>
                <th class="small text-center">C2</th>
                <th class="small text-center">C3</th>
                <th class="small text-center">C4</th>
            </tr>
        </thead>
        <tbody id="risk-assessment-register-rows">
            @foreach ($rows as $i => $row)
                <tr class="rar-row">
                    <td class="text-center rar-no">{{ $loop->iteration }}</td>
                    <td>{{ Form::text("rows[{$i}][department]", $row['department'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][process]", $row['process'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("rows[{$i}][risk_issue]", $row['risk_issue'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("rows[{$i}][impact]", $row['impact'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::number("rows[{$i}][l1]", $row['l1'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td>{{ Form::number("rows[{$i}][l2]", $row['l2'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td>{{ Form::number("rows[{$i}][l3]", $row['l3'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td><input type="text" class="form-control form-control-sm bg-light js-rar-tl" readonly tabindex="-1"></td>
                    <td>{{ Form::number("rows[{$i}][c1]", $row['c1'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td>{{ Form::number("rows[{$i}][c2]", $row['c2'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td>{{ Form::number("rows[{$i}][c3]", $row['c3'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td>{{ Form::number("rows[{$i}][c4]", $row['c4'] ?? '', ['class' => 'form-control form-control-sm js-rar-score', 'min' => 0, 'max' => 99, 'step' => 1]) }}</td>
                    <td><input type="text" class="form-control form-control-sm bg-light js-rar-tc" readonly tabindex="-1"></td>
                    <td><input type="text" class="form-control form-control-sm bg-light js-rar-prod" readonly tabindex="-1"></td>
                    <td><input type="text" class="form-control form-control-sm bg-light js-rar-sig" readonly tabindex="-1"></td>
                    <td>{{ Form::textarea("rows[{$i}][risk_treatment]", $row['risk_treatment'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($errors->has('rows') || $errors->has('rows.*'))
    <div class="text-danger small mb-2">{{ $errors->first('rows') ?: $errors->first() }}</div>
@endif

<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="risk-assessment-register-add-row">
        <i class="ti ti-plus"></i> {{ __('risk assessment register add row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="risk-assessment-register-remove-row">
        <i class="ti ti-minus"></i> {{ __('risk assessment register remove last row') }}
    </button>
</div>

@push('script-page')
    <script>
        (function () {
            function parseScore(v) {
                if (v === '' || v === null || v === undefined) {
                    return 0;
                }
                const n = parseInt(String(v), 10);
                return Number.isFinite(n) ? Math.max(0, n) : 0;
            }

            function parseEl(el) {
                return el ? parseScore(el.value) : 0;
            }

            function significance(prod) {
                if (prod <= 0) {
                    return '';
                }
                if (prod <= 30) {
                    return 'L';
                }
                if (prod <= 100) {
                    return 'M';
                }
                if (prod <= 200) {
                    return 'H';
                }
                return 'VH';
            }

            function recalcRow(tr) {
                if (!tr) {
                    return;
                }
                const tl = parseEl(tr.querySelector('input[name$="[l1]"]'))
                    + parseEl(tr.querySelector('input[name$="[l2]"]'))
                    + parseEl(tr.querySelector('input[name$="[l3]"]'));
                const tc = parseEl(tr.querySelector('input[name$="[c1]"]'))
                    + parseEl(tr.querySelector('input[name$="[c2]"]'))
                    + parseEl(tr.querySelector('input[name$="[c3]"]'))
                    + parseEl(tr.querySelector('input[name$="[c4]"]'));
                let prod = 0;
                if (tl > 0 && tc > 0) {
                    prod = tl * tc;
                }
                const tlEl = tr.querySelector('.js-rar-tl');
                const tcEl = tr.querySelector('.js-rar-tc');
                const prEl = tr.querySelector('.js-rar-prod');
                const sgEl = tr.querySelector('.js-rar-sig');
                if (tlEl) {
                    tlEl.value = String(tl);
                }
                if (tcEl) {
                    tcEl.value = String(tc);
                }
                if (prEl) {
                    prEl.value = prod > 0 ? String(prod) : '';
                }
                if (sgEl) {
                    sgEl.value = significance(prod);
                }
            }

            function renameRowInputs(tr, idx) {
                tr.querySelectorAll('input[name^="rows["], textarea[name^="rows["]').forEach(function (inp) {
                    if (!inp.name) {
                        return;
                    }
                    inp.name = inp.name.replace(/^rows\[\d+]/, 'rows[' + idx + ']');
                });
            }

            function setRowNo(cell, num) {
                if (cell) {
                    cell.textContent = String(num);
                }
            }

            const tbody = document.getElementById('risk-assessment-register-rows');
            const maxRows = {{ \App\Services\RiskAssessmentRegisterService::MAX_INPUT_ROWS }};
            const minRows = {{ \App\Services\RiskAssessmentRegisterService::MIN_INPUT_ROWS }};
            if (!tbody) {
                return;
            }

            tbody.addEventListener('input', function (e) {
                const t = e.target;
                if (t && t.classList && t.classList.contains('js-rar-score')) {
                    recalcRow(t.closest('tr'));
                }
            });
            tbody.addEventListener('change', function (e) {
                const t = e.target;
                if (t && t.classList && t.classList.contains('js-rar-score')) {
                    recalcRow(t.closest('tr'));
                }
            });

            tbody.querySelectorAll('tr.rar-row').forEach(function (tr) {
                recalcRow(tr);
            });

            document.getElementById('risk-assessment-register-add-row')?.addEventListener('click', function () {
                if (tbody.rows.length >= maxRows) {
                    return;
                }
                const n = tbody.rows.length;
                const last = tbody.rows[tbody.rows.length - 1];
                const tr = last.cloneNode(true);
                renameRowInputs(tr, n);
                tr.querySelectorAll('input:not([readonly]), textarea').forEach(function (inp) {
                    if (inp.type === 'hidden') {
                        return;
                    }
                    inp.value = '';
                });
                tr.querySelectorAll('input[readonly].js-rar-tl, input[readonly].js-rar-tc, input[readonly].js-rar-prod, input[readonly].js-rar-sig').forEach(function (inp) {
                    inp.value = '';
                });
                tbody.appendChild(tr);
                tbody.querySelectorAll('tr.rar-row').forEach(function (r, i) {
                    renameRowInputs(r, i);
                    setRowNo(r.querySelector('.rar-no'), i + 1);
                    recalcRow(r);
                });
            });

            document.getElementById('risk-assessment-register-remove-row')?.addEventListener('click', function () {
                if (tbody.rows.length <= minRows) {
                    return;
                }
                tbody.deleteRow(tbody.rows.length - 1);
                tbody.querySelectorAll('tr.rar-row').forEach(function (r, i) {
                    renameRowInputs(r, i);
                    setRowNo(r.querySelector('.rar-no'), i + 1);
                    recalcRow(r);
                });
            });
        })();
    </script>
@endpush
