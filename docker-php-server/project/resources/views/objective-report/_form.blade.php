@php
    $chartSel = (int) old('chart_source_sort_order', $report->chart_source_sort_order ?? 0);
@endphp

<h6 class="text-primary mb-3">{{ __('obj_report section_header') }}</h6>

<div class="row">
    <div class="col-md-12 mb-3">
        {{ Form::label('quality_objective', __('obj_report quality_objective'), ['class' => 'form-label']) }}
        {{ Form::textarea('quality_objective', old('quality_objective', $report->quality_objective ?? ''), ['class' => 'form-control' . ($errors->has('quality_objective') ? ' is-invalid' : ''), 'rows' => 3, 'required' => true]) }}
        @error('quality_objective')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        {{ Form::label('department', __('obj_report department'), ['class' => 'form-label']) }}
        {{ Form::text('department', old('department', $report->department ?? ''), ['class' => 'form-control' . ($errors->has('department') ? ' is-invalid' : ''), 'required' => true]) }}
        @error('department')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        {{ Form::label('chart_source_sort_order', __('obj_report chart_series_label'), ['class' => 'form-label']) }}
        <select name="chart_source_sort_order" id="chart_source_sort_order"
            class="form-select @error('chart_source_sort_order') is-invalid @enderror">
            @foreach ($performanceRows as $idx => $pr)
                @php
                    $lab = isset($pr['item_label']) ? trim((string) $pr['item_label']) : '';
                    $optLabel = $lab !== '' ? \Illuminate\Support\Str::limit($lab, 72) : __('obj_report row_item').' '.($idx + 1);
                @endphp
                <option value="{{ $idx }}" @selected($chartSel === $idx)>{{ $idx + 1 }}. {{ $optLabel }}</option>
            @endforeach
        </select>
        <small class="text-muted d-block mt-1">{{ __('obj_report chart_series_hint') }}</small>
        @error('chart_source_sort_order')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    @foreach ([1 => ['indicator_1', 'target_1'], 2 => ['indicator_2', 'target_2']] as $pairIdx => $fields)
        <div class="col-md-6 mb-3">
            {{ Form::label($fields[0], __('obj_report indicator').' ('.$pairIdx.')', ['class' => 'form-label']) }}
            {{ Form::text($fields[0], old($fields[0], $report->{$fields[0]} ?? ''), ['class' => 'form-control']) }}
            {{ Form::label($fields[1], __('obj_report target').' ('.$pairIdx.')', ['class' => 'form-label mt-2']) }}
            {{ Form::text($fields[1], old($fields[1], $report->{$fields[1]} ?? ''), ['class' => 'form-control']) }}
        </div>
    @endforeach
</div>

<hr class="my-3">

<h6 class="text-primary">{{ __('obj_report section_performance') }}</h6>
<p class="small text-muted">{{ __('obj_report performance_rows_hint') }}</p>

<div class="table-responsive mb-2">
    <table class="table table-bordered align-middle" id="obj-perf-table">
        <thead class="table-light">
            <tr>
                <th style="min-width: 160px;">{{ __('obj_report row_item') }}</th>
                @for ($m = 1; $m <= 12; $m++)
                    <th class="text-center" style="width: 76px;">{{ __('obj_report month_short_'.$m) }}</th>
                @endfor
                <th class="text-center" style="width: 72px;">{{ __('obj_report average') }}</th>
                <th style="width: 44px;"></th>
            </tr>
        </thead>
        <tbody id="obj-perf-body">
            @foreach ($performanceRows as $idx => $row)
                <tr class="obj-perf-row">
                    <td>
                        <input type="text" name="performance_rows[{{ $idx }}][item_label]"
                            value="{{ $row['item_label'] ?? '' }}"
                            class="form-control form-control-sm @error('performance_rows.'.$idx.'.item_label') is-invalid @enderror"
                            required>
                        @error('performance_rows.'.$idx.'.item_label')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </td>
                    @for ($m = 1; $m <= 12; $m++)
                        @php $mk = sprintf('month_%02d', $m); @endphp
                        <td>
                            <input type="number" step="any" lang="en"
                                name="performance_rows[{{ $idx }}][{{ $mk }}]"
                                value="{{ old('performance_rows.'.$idx.'.'.$mk, $row[$mk] ?? '') }}"
                                class="form-control form-control-sm text-center obj-month-input">
                        </td>
                    @endfor
                    <td class="text-center obj-perf-avg small text-muted">—</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-link text-danger obj-perf-remove p-0"
                            title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" class="btn btn-sm btn-outline-secondary mb-4" id="obj-add-perf">
    <i class="ti ti-plus"></i> {{ __('obj_report row_item') }}
</button>

<template id="obj-perf-template">
    <tr class="obj-perf-row">
        <td>
            <input type="text" name="performance_rows[__OBJ_P_IDX__][item_label]" value=""
                class="form-control form-control-sm" required>
        </td>
        @for ($m = 1; $m <= 12; $m++)
            @php $mk = sprintf('month_%02d', $m); @endphp
            <td>
                <input type="number" step="any" lang="en" name="performance_rows[__OBJ_P_IDX__][{{ $mk }}]"
                    value="" class="form-control form-control-sm text-center obj-month-input">
            </td>
        @endfor
        <td class="text-center obj-perf-avg small text-muted">—</td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger obj-perf-remove p-0"
                title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
        </td>
    </tr>
</template>

<template id="obj-analysis-template">
    <tr class="obj-analysis-row">
        <td class="text-center obj-analysis-no">0</td>
        <td>
            <textarea name="analysis_rows[__OBJ_A_IDX__][root_cause_analysis]" rows="2"
                class="form-control form-control-sm"></textarea>
        </td>
        <td>
            <textarea name="analysis_rows[__OBJ_A_IDX__][corrective_action]" rows="2"
                class="form-control form-control-sm"></textarea>
        </td>
        <td>
            <input type="text" name="analysis_rows[__OBJ_A_IDX__][responsible_person]" value=""
                class="form-control form-control-sm">
        </td>
        <td>
            <input type="date" name="analysis_rows[__OBJ_A_IDX__][target_completion_date]" value=""
                class="form-control form-control-sm">
        </td>
        <td>
            <input type="date" name="analysis_rows[__OBJ_A_IDX__][actual_completion_date]" value=""
                class="form-control form-control-sm">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger obj-analysis-remove p-0"
                title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
        </td>
    </tr>
</template>

<hr class="my-3">

<h6 class="text-primary">{{ __('obj_report section_analysis') }}</h6>
<p class="small text-muted">{{ __('obj_report analysis_rows_hint') }}</p>

<div class="table-responsive mb-2">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th style="width: 46px;">{{ __('No.') }}</th>
                <th style="min-width: 160px;">{{ __('obj_report col_root_cause') }}</th>
                <th style="min-width: 160px;">{{ __('obj_report col_corrective') }}</th>
                <th style="min-width: 100px;">{{ __('obj_report col_responsible') }}</th>
                <th style="width: 140px;">{{ __('obj_report col_target_date') }}</th>
                <th style="width: 140px;">{{ __('obj_report col_actual_date') }}</th>
                <th style="width: 44px;"></th>
            </tr>
        </thead>
        <tbody id="obj-analysis-body">
            @foreach ($analysisRows as $idx => $ar)
                <tr class="obj-analysis-row">
                    <td class="text-center obj-analysis-no">{{ $idx + 1 }}</td>
                    <td>
                        <textarea name="analysis_rows[{{ $idx }}][root_cause_analysis]" rows="2"
                            class="form-control form-control-sm">{{ $ar['root_cause_analysis'] ?? '' }}</textarea>
                    </td>
                    <td>
                        <textarea name="analysis_rows[{{ $idx }}][corrective_action]" rows="2"
                            class="form-control form-control-sm">{{ $ar['corrective_action'] ?? '' }}</textarea>
                    </td>
                    <td>
                        <input type="text" name="analysis_rows[{{ $idx }}][responsible_person]"
                            value="{{ $ar['responsible_person'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                    <td>
                        <input type="date" name="analysis_rows[{{ $idx }}][target_completion_date]"
                            value="{{ $ar['target_completion_date'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                    <td>
                        <input type="date" name="analysis_rows[{{ $idx }}][actual_completion_date]"
                            value="{{ $ar['actual_completion_date'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-link text-danger obj-analysis-remove p-0"
                            title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" class="btn btn-sm btn-outline-secondary" id="obj-add-analysis">
    <i class="ti ti-plus"></i> {{ __('obj_report section_analysis') }}
</button>

@push('script-page')
    <script>
        (function () {
            var perfBody = document.getElementById('obj-perf-body');
            var perfTpl = document.getElementById('obj-perf-template');
            var analysisBody = document.getElementById('obj-analysis-body');
            var analysisTpl = document.getElementById('obj-analysis-template');

            function parseTpl(html, idx) {
                return html.replace(/__OBJ_P_IDX__/g, String(idx)).replace(/__OBJ_A_IDX__/g, String(idx));
            }

            function updateAvg(tr) {
                if (!tr) return;
                var vals = [];
                tr.querySelectorAll('.obj-month-input').forEach(function (inp) {
                    var v = parseFloat(inp.value);
                    if (!isNaN(v)) vals.push(v);
                });
                var cell = tr.querySelector('.obj-perf-avg');
                if (!cell) return;
                cell.textContent = vals.length ? (vals.reduce(function (a, b) {
                    return a + b;
                }, 0) / vals.length).toFixed(2) : '—';
            }

            function rebuildChartSelect() {
                var sel = document.getElementById('chart_source_sort_order');
                if (!sel || !perfBody) return;
                var rows = perfBody.querySelectorAll('.obj-perf-row');
                var cur = sel.value;
                sel.innerHTML = '';
                Array.prototype.forEach.call(rows, function (tr, i) {
                    var inp = tr.querySelector('input[name*="[item_label]"]');
                    var lab = inp && inp.value.trim() ? inp.value.trim().substring(0, 72) :
                        '{{ __('obj_report row_item') }} ' + (i + 1);
                    var opt = document.createElement('option');
                    opt.value = String(i);
                    opt.textContent = (i + 1) + '. ' + lab;
                    sel.appendChild(opt);
                });
                var n = rows.length;
                if (!n) return;
                var want = parseInt(cur, 10);
                if (isNaN(want) || want >= n) want = Math.max(0, n - 1);
                sel.value = String(want);
            }

            function reindexPerfRows() {
                if (!perfBody) return;
                var rows = perfBody.querySelectorAll('.obj-perf-row');
                Array.prototype.forEach.call(rows, function (tr, i) {
                    tr.querySelectorAll('[name]').forEach(function (el) {
                        el.name = el.name.replace(/performance_rows\[\d+\]/, 'performance_rows[' + i + ']');
                    });
                });
                rebuildChartSelect();
            }

            function reindexAnalysisRows() {
                if (!analysisBody) return;
                var rows = analysisBody.querySelectorAll('.obj-analysis-row');
                Array.prototype.forEach.call(rows, function (tr, i) {
                    tr.querySelectorAll('[name]').forEach(function (el) {
                        el.name = el.name.replace(/analysis_rows\[\d+\]/, 'analysis_rows[' + i + ']');
                    });
                    var noCell = tr.querySelector('.obj-analysis-no');
                    if (noCell) noCell.textContent = String(i + 1);
                });
            }

            function refreshAllAvg() {
                if (!perfBody) return;
                perfBody.querySelectorAll('.obj-perf-row').forEach(updateAvg);
            }

            if (perfBody && perfTpl) {
                perfBody.addEventListener('input', function (e) {
                    var tr = e.target.closest('.obj-perf-row');
                    if (tr && (e.target.classList.contains('obj-month-input') || e.target.name &&
                            e.target.name.indexOf('[item_label]') !== -1)) {
                        updateAvg(tr);
                        if (e.target.name && e.target.name.indexOf('[item_label]') !== -1) {
                            rebuildChartSelect();
                        }
                    }
                });

                document.getElementById('obj-add-perf')?.addEventListener('click', function () {
                    var next = perfBody.querySelectorAll('.obj-perf-row').length;
                    var html = parseTpl(perfTpl.innerHTML.trim(), next);
                    var wrap = document.createElement('tbody');
                    wrap.innerHTML = html;
                    var tr = wrap.querySelector('tr');
                    if (tr) {
                        perfBody.appendChild(tr);
                        reindexPerfRows();
                        updateAvg(tr);
                    }
                });

                perfBody.addEventListener('click', function (e) {
                    var btn = e.target.closest('.obj-perf-remove');
                    if (!btn) return;
                    var tr = btn.closest('.obj-perf-row');
                    if (tr && perfBody.querySelectorAll('.obj-perf-row').length > 1) {
                        tr.remove();
                        reindexPerfRows();
                        refreshAllAvg();
                    }
                });

                refreshAllAvg();
                rebuildChartSelect();
            }

            if (analysisBody && analysisTpl) {
                document.getElementById('obj-add-analysis')?.addEventListener('click', function () {
                    var next = analysisBody.querySelectorAll('.obj-analysis-row').length;
                    var html = parseTpl(analysisTpl.innerHTML.trim(), next);
                    var wrap = document.createElement('tbody');
                    wrap.innerHTML = html;
                    var tr = wrap.querySelector('tr');
                    if (tr) {
                        analysisBody.appendChild(tr);
                        reindexAnalysisRows();
                    }
                });

                analysisBody.addEventListener('click', function (e) {
                    var btn = e.target.closest('.obj-analysis-remove');
                    if (!btn) return;
                    var tr = btn.closest('.obj-analysis-row');
                    if (tr && analysisBody.querySelectorAll('.obj-analysis-row').length > 1) {
                        tr.remove();
                        reindexAnalysisRows();
                    }
                });
            }
        })();
    </script>
@endpush
