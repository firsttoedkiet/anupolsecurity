@php
    /** @var list<array<string, mixed>> $rows */
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('knowledge register review no') }}</label>
        {{ Form::text('review_number', old('review_number', isset($knowledgeRegister) ? $knowledgeRegister->review_number : ''), ['class' => 'form-control' . ($errors->has('review_number') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('review_number')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('knowledge register year') }}</label>
        {{ Form::text('year', old('year', isset($knowledgeRegister) ? $knowledgeRegister->year : ''), ['class' => 'form-control' . ($errors->has('year') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('year')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th style="min-width: 3rem;">{{ __('knowledge register col no') }}</th>
                <th style="min-width: 10rem;">{{ __('knowledge register col topic') }}</th>
                <th style="min-width: 6rem;">{{ __('knowledge register col format') }}</th>
                <th style="min-width: 7rem;">{{ __('knowledge register col learner') }}</th>
                <th class="text-center small" style="min-width: 4rem;">{{ __('knowledge register instructor internal') }}</th>
                <th class="text-center small" style="min-width: 4rem;">{{ __('knowledge register instructor external') }}</th>
                <th style="min-width: 9rem;">{{ __('knowledge register col action date') }}</th>
                <th style="min-width: 8rem;">{{ __('knowledge register col remarks') }}</th>
            </tr>
        </thead>
        <tbody id="knowledge-register-rows">
            @foreach ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ Form::text("rows[{$i}][topic]", $row['topic'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][format]", $row['format'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][learner]", $row['learner'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td class="text-center align-middle">
                        {{ Form::hidden("rows[{$i}][instructor_internal]", 0) }}
                        {{ Form::checkbox("rows[{$i}][instructor_internal]", 1, ! empty($row['instructor_internal']), ['class' => 'form-check-input']) }}
                    </td>
                    <td class="text-center align-middle">
                        {{ Form::hidden("rows[{$i}][instructor_external]", 0) }}
                        {{ Form::checkbox("rows[{$i}][instructor_external]", 1, ! empty($row['instructor_external']), ['class' => 'form-check-input']) }}
                    </td>
                    <td>{{ Form::text("rows[{$i}][action_date]", $row['action_date'] ?? '', ['class' => 'form-control form-control-sm js-knowledge-register-date', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("rows[{$i}][remarks]", $row['remarks'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($errors->has('rows') || $errors->has('rows.*'))
    <div class="text-danger small mb-2">{{ $errors->first('rows') ?: $errors->first() }}</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <h6 class="mb-3">{{ __('knowledge register prepared by') }}</h6>
        <label class="form-label">{{ __('Name') }}</label>
        {{ Form::text('prepared_by_name', old('prepared_by_name', isset($knowledgeRegister) ? $knowledgeRegister->prepared_by_name : ''), ['class' => 'form-control']) }}
        @error('prepared_by_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <label class="form-label mt-2">{{ __('knowledge register position label') }}</label>
        {{ Form::text('prepared_by_position', old('prepared_by_position', isset($knowledgeRegister) ? $knowledgeRegister->prepared_by_position : ''), ['class' => 'form-control']) }}
        @error('prepared_by_position')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <label class="form-label mt-2">{{ __('ลายมือชื่อ') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'kr_prepared', 'existingPath' => isset($knowledgeRegister) ? $knowledgeRegister->prepared_by_signature : null])
    </div>
    <div class="col-md-6">
        <h6 class="mb-3">{{ __('knowledge register approved by') }}</h6>
        <label class="form-label">{{ __('Name') }}</label>
        {{ Form::text('approved_by_name', old('approved_by_name', isset($knowledgeRegister) ? $knowledgeRegister->approved_by_name : ''), ['class' => 'form-control']) }}
        @error('approved_by_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <label class="form-label mt-2">{{ __('knowledge register position label') }}</label>
        {{ Form::text('approved_by_position', old('approved_by_position', isset($knowledgeRegister) ? $knowledgeRegister->approved_by_position : ''), ['class' => 'form-control']) }}
        @error('approved_by_position')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <label class="form-label mt-2">{{ __('ลายมือชื่อ') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'kr_approved', 'existingPath' => isset($knowledgeRegister) ? $knowledgeRegister->approved_by_signature : null])
    </div>
</div>

@error('signature')
    <div class="text-danger small mb-2">{{ $message }}</div>
@enderror

<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="knowledge-register-add-row">
        <i class="ti ti-plus"></i> {{ __('knowledge register add row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="knowledge-register-remove-row">
        <i class="ti ti-minus"></i> {{ __('knowledge register remove last row') }}
    </button>
</div>

@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush

@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
    <script>
        (function () {
            function krDatePickrOpts() {
                return { dateFormat: 'Y-m-d', locale: 'th', allowInput: true };
            }

            function initKrDates(root) {
                if (typeof flatpickr === 'undefined') {
                    return;
                }
                (root || document).querySelectorAll('.js-knowledge-register-date').forEach(function (el) {
                    if (!el._flatpickr) {
                        flatpickr(el, krDatePickrOpts());
                    }
                });
            }

            const tbody = document.getElementById('knowledge-register-rows');
            const maxRows = {{ \App\Services\KnowledgeRegisterService::MAX_INPUT_ROWS }};
            const minRows = {{ \App\Services\KnowledgeRegisterService::MIN_PRINT_ROWS }};
            if (!tbody) {
                return;
            }

            initKrDates(tbody);

            function renameRowInputs(tr, idx) {
                tr.querySelectorAll('input:not([type=checkbox]):not([type=hidden]), textarea').forEach(function (inp) {
                    if (!inp.name) {
                        return;
                    }
                    inp.name = inp.name.replace(/^rows\[\d+]/, 'rows[' + idx + ']');
                });
                const hiddens = tr.querySelectorAll('input[type=hidden][name^="rows["]');
                hiddens.forEach(function (h) {
                    h.name = h.name.replace(/^rows\[\d+]/, 'rows[' + idx + ']');
                });
                const checks = tr.querySelectorAll('input[type=checkbox][name^="rows["]');
                checks.forEach(function (c) {
                    c.name = c.name.replace(/^rows\[\d+]/, 'rows[' + idx + ']');
                });
            }

            function setRowNo(cell, num) {
                if (cell) {
                    cell.textContent = String(num);
                }
            }

            document.getElementById('knowledge-register-add-row')?.addEventListener('click', function () {
                if (tbody.rows.length >= maxRows) {
                    return;
                }
                const n = tbody.rows.length;
                const last = tbody.rows[tbody.rows.length - 1];
                const tr = last.cloneNode(true);
                tr.querySelectorAll('.js-knowledge-register-date').forEach(function (inp) {
                    if (inp._flatpickr) {
                        inp._flatpickr.destroy();
                    }
                });
                renameRowInputs(tr, n);
                tr.querySelectorAll('input[type=text], textarea').forEach(function (inp) {
                    inp.value = '';
                });
                tr.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
                    cb.checked = false;
                });
                tbody.appendChild(tr);
                initKrDates(tr);
                tbody.querySelectorAll('tr').forEach(function (r, i) {
                    setRowNo(r.cells[0], i + 1);
                });
            });

            document.getElementById('knowledge-register-remove-row')?.addEventListener('click', function () {
                if (tbody.rows.length <= minRows) {
                    return;
                }
                const tr = tbody.rows[tbody.rows.length - 1];
                tr.querySelectorAll('.js-knowledge-register-date').forEach(function (inp) {
                    if (inp._flatpickr) {
                        inp._flatpickr.destroy();
                    }
                });
                tbody.deleteRow(tbody.rows.length - 1);
                tbody.querySelectorAll('tr').forEach(function (r, i) {
                    renameRowInputs(r, i);
                    setRowNo(r.cells[0], i + 1);
                });
            });
        })();
    </script>
@endpush
