@php
    /** @var list<array<string, mixed>> $auditors */
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('internal auditor list prepared by') }}</label>
        {{ Form::text('prepared_by', old('prepared_by', isset($internalAuditorList) ? $internalAuditorList->prepared_by : ''), ['class' => 'form-control' . ($errors->has('prepared_by') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('prepared_by')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('internal auditor list approved by') }}</label>
        {{ Form::text('approved_by', old('approved_by', isset($internalAuditorList) ? $internalAuditorList->approved_by : ''), ['class' => 'form-control' . ($errors->has('approved_by') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('approved_by')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('internal auditor list document date') }}</label>
        @php
            $docDateVal = old(
                'document_date',
                isset($internalAuditorList) && $internalAuditorList->document_date
                    ? $internalAuditorList->document_date->format('Y-m-d')
                    : ''
            );
        @endphp
        {{ Form::date('document_date', $docDateVal, ['class' => 'form-control' . ($errors->has('document_date') ? ' is-invalid' : '')]) }}
        @error('document_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th class="text-center align-middle" style="min-width: 3rem;">{{ __('internal auditor list col no') }}</th>
                <th style="min-width: 9rem;">{{ __('internal auditor list col full name') }}</th>
                <th style="min-width: 7rem;">{{ __('internal auditor list col department') }}</th>
                <th style="min-width: 12rem;">{{ __('internal auditor list col qualification') }}</th>
                <th style="min-width: 8rem;">{{ __('internal auditor list col certification date') }}</th>
                <th style="min-width: 8rem;">{{ __('internal auditor list col remarks') }}</th>
            </tr>
        </thead>
        <tbody id="internal-auditor-list-rows">
            @foreach ($auditors as $i => $row)
                @php
                    $certVal = $row['certification_date'] ?? '';
                    if ($certVal !== '' && strlen((string) $certVal) === 10 && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $certVal)) {
                        // already Y-m-d
                    } elseif ($certVal !== '') {
                        try {
                            $certVal = \Carbon\Carbon::parse($certVal)->format('Y-m-d');
                        } catch (\Throwable $e) {
                            $certVal = '';
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ Form::text("auditors[{$i}][full_name]", $row['full_name'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("auditors[{$i}][department]", $row['department'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("auditors[{$i}][qualification_details]", $row['qualification_details'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::date("auditors[{$i}][certification_date]", $certVal, ['class' => 'form-control form-control-sm']) }}</td>
                    <td>{{ Form::textarea("auditors[{$i}][remarks]", $row['remarks'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($errors->has('auditors') || $errors->has('auditors.*'))
    <div class="text-danger small mb-2">{{ $errors->first('auditors') ?: $errors->first() }}</div>
@endif

<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="internal-auditor-list-add-row">
        <i class="ti ti-plus"></i> {{ __('internal auditor list add row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="internal-auditor-list-remove-row">
        <i class="ti ti-minus"></i> {{ __('internal auditor list remove last row') }}
    </button>
</div>

@push('script-page')
    <script>
        (function () {
            const tbody = document.getElementById('internal-auditor-list-rows');
            const maxRows = {{ \App\Services\InternalAuditorListService::MAX_INPUT_ROWS }};
            const minRows = {{ \App\Services\InternalAuditorListService::MIN_PRINT_ROWS }};
            if (!tbody) {
                return;
            }

            function renameRowInputs(tr, idx) {
                tr.querySelectorAll('input:not([type=checkbox]):not([type=hidden]), textarea').forEach(function (inp) {
                    if (!inp.name) {
                        return;
                    }
                    inp.name = inp.name.replace(/^auditors\[\d+]/, 'auditors[' + idx + ']');
                });
            }

            function setRowNo(cell, num) {
                if (cell) {
                    cell.textContent = String(num);
                }
            }

            document.getElementById('internal-auditor-list-add-row')?.addEventListener('click', function () {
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

            document.getElementById('internal-auditor-list-remove-row')?.addEventListener('click', function () {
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
