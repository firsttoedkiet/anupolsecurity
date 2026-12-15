@php
    use App\Services\ManagementPlanService;
    use Collective\Html\FormFacade as Form;

    $r = $record ?? null;

    /** @var array<int, array<string, mixed>> $taskRows */
    $tasksOld = old('tasks');
    if (! is_array($tasksOld)) {
        if ($r !== null && $r->tasks->isNotEmpty()) {
            $taskRows = [];
            foreach ($r->tasks->values()->all() as $i => $t) {
                $taskRows[$i] = [
                    'action_methods' => $t->action_methods ?? '',
                    'responsible_person' => $t->responsible_person ?? '',
                    'budget' => $t->budget ?? '',
                    'timeline' => ManagementPlanService::ensureTimelineStructure($t->timeline),
                ];
            }
        } else {
            $taskRows = [];
            foreach (range(0, 5) as $i) {
                $taskRows[$i] = [
                    'action_methods' => '',
                    'responsible_person' => '',
                    'budget' => '',
                    'timeline' => ManagementPlanService::blankTimeline(),
                ];
            }
        }
    } else {
        ksort($tasksOld, SORT_NATURAL);
        $taskRows = [];
        foreach ($tasksOld as $k => $row) {
            if (! is_numeric($k)) {
                continue;
            }
            $idx = (int) $k;
            if (! is_array($row)) {
                continue;
            }
            $taskRows[$idx] = [
                'action_methods' => isset($row['action_methods']) ? (string) $row['action_methods'] : '',
                'responsible_person' => isset($row['responsible_person']) ? (string) $row['responsible_person'] : '',
                'budget' => isset($row['budget']) ? (string) $row['budget'] : '',
                'timeline' => ManagementPlanService::extractTimelineForTask(request(), (string) $k),
            ];
        }
        if ($taskRows === []) {
            $taskRows[0] = [
                'action_methods' => '',
                'responsible_person' => '',
                'budget' => '',
                'timeline' => ManagementPlanService::blankTimeline(),
            ];
        }
    }

    ksort($taskRows, SORT_NUMERIC);
    $nextJsTaskIndex = $taskRows === [] ? 0 : (max(array_keys($taskRows)) + 1);

    foreach ($taskRows as $k => &$tr) {
        $tr['timeline'] = ManagementPlanService::ensureTimelineStructure($tr['timeline'] ?? null);
    }
    unset($tr);

    $monthUi = [
        'jul' => __('mp_m_jul'),
        'aug' => __('mp_m_aug'),
        'sep' => __('mp_m_sep'),
        'oct' => __('mp_m_oct'),
        'nov' => __('mp_m_nov'),
        'dec' => __('mp_m_dec'),
    ];
@endphp

<h6 class="text-primary">{{ __('mp_section_categories') }}</h6>
<div class="row mb-3">
    <div class="col-md-12">
        <div class="form-check form-check-inline">
            {{ Form::checkbox('cat_quality_policy', '1', old('cat_quality_policy', (bool) ($r?->cat_quality_policy)), ['class' => 'form-check-input', 'id' => 'mp_cat_qp']) }}
            <label class="form-check-label" for="mp_cat_qp">{{ __('mp_cat_quality_policy') }}</label>
        </div>
        <div class="form-check form-check-inline">
            {{ Form::checkbox('cat_risk_management', '1', old('cat_risk_management', (bool) ($r?->cat_risk_management)), ['class' => 'form-check-input', 'id' => 'mp_cat_risk']) }}
            <label class="form-check-label" for="mp_cat_risk">{{ __('mp_cat_risk_management') }}</label>
        </div>
        <div class="form-check form-check-inline">
            {{ Form::checkbox('cat_change_support', '1', old('cat_change_support', (bool) ($r?->cat_change_support)), ['class' => 'form-check-input', 'id' => 'mp_cat_ch']) }}
            <label class="form-check-label" for="mp_cat_ch">{{ __('mp_cat_change_support') }}</label>
        </div>
    </div>
</div>

<h6 class="text-primary">{{ __('mp_section_meta') }}</h6>
<div class="row mb-2">
    <div class="col-md-6 mb-2">
        <label class="form-label">{{ __('mp_field_objective') }}</label>
        {{ Form::text('objective', old('objective', $r?->objective), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">{{ __('mp_field_department') }}</label>
        {{ Form::text('department_unit', old('department_unit', $r?->department_unit), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">{{ __('mp_field_indicator') }} — 1</label>
        {{ Form::text('indicator_1', old('indicator_1', $r?->indicator_1), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">{{ __('mp_field_indicator') }} — 2</label>
        {{ Form::text('indicator_2', old('indicator_2', $r?->indicator_2), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">{{ __('mp_field_goal') }} — 1</label>
        {{ Form::text('goal_1', old('goal_1', $r?->goal_1), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">{{ __('mp_field_goal') }} — 2</label>
        {{ Form::text('goal_2', old('goal_2', $r?->goal_2), ['class' => 'form-control']) }}
    </div>
</div>

<hr class="my-3">

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <h6 class="text-primary mb-0">{{ __('mp_section_tasks') }}</h6>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="mp-add-task-row"><i class="ti ti-plus"></i> {{ __('mp_add_task_row') }}</button>
</div>

<div class="alert alert-secondary small mb-3">{{ __('mp_task_table_hint') }}</div>

<div class="table-responsive" style="max-width: 100%; overflow-x: auto;">
    <table class="table table-bordered table-sm align-middle text-center mb-0" id="mp-tasks-matrix" data-mp-next-task-index="{{ $nextJsTaskIndex }}">
        <thead class="table-light">
            <tr>
                <th rowspan="3" style="width:44px">{{ __('mp_col_no') }}</th>
                <th rowspan="3" style="min-width:220px" class="text-start">{{ __('mp_col_action') }}</th>
                <th rowspan="3" style="min-width:110px">{{ __('mp_col_responsible') }}</th>
                <th rowspan="3" style="min-width:90px">{{ __('mp_col_budget') }}</th>
                @foreach (ManagementPlanService::MONTH_KEYS as $mk)
                    <th colspan="4">{{ $monthUi[$mk] }}</th>
                @endforeach
                <th rowspan="3" style="width:44px" class="small">{{ __('mp_col_delete_abbr') }}</th>
            </tr>
            <tr>
                @foreach (ManagementPlanService::MONTH_KEYS as $_)
                    <th colspan="2">{{ __('mp_timeline_plan') }}</th>
                    <th colspan="2">{{ __('mp_timeline_actual') }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach (ManagementPlanService::MONTH_KEYS as $_)
                    <th class="small">1</th>
                    <th class="small">2</th>
                    <th class="small">1</th>
                    <th class="small">2</th>
                @endforeach
            </tr>
        </thead>
        @foreach ($taskRows as $idx => $t)
            @php $tl = $t['timeline']; @endphp
            <tbody class="mp-task-group">
                <tr>
                    <td rowspan="2" class="align-middle mp-task-no">{{ $loop->iteration }}</td>
                    <td rowspan="2" class="text-start"><textarea name="tasks[{{ $idx }}][action_methods]" class="form-control form-control-sm" rows="2">{{ $t['action_methods'] }}</textarea></td>
                    <td rowspan="2"><input type="text" name="tasks[{{ $idx }}][responsible_person]" class="form-control form-control-sm" value="{{ $t['responsible_person'] ?? '' }}"></td>
                    <td rowspan="2"><input type="text" name="tasks[{{ $idx }}][budget]" class="form-control form-control-sm" value="{{ $t['budget'] ?? '' }}"></td>
                    @foreach (ManagementPlanService::MONTH_KEYS as $m)
                        @foreach ([0, 1] as $h)
                            <td class="p-1 align-middle mp-plan-edit-cell">
                                <input type="checkbox" name="tasks[{{ $idx }}][timeline][{{ $m }}][p][{{ $h }}]" value="1" class="form-check-input m-0" @checked($tl[$m]['p'][$h]))>
                            </td>
                        @endforeach
                        <td class="mp-exec-edit-spacer p-1">&nbsp;</td>
                        <td class="mp-exec-edit-spacer p-1">&nbsp;</td>
                    @endforeach
                    <td rowspan="2" class="align-middle p-1">
                        <button type="button" class="btn btn-sm btn-link text-danger mp-remove-task" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
                    </td>
                </tr>
                <tr class="mp-task-exec-row">
                    @foreach (ManagementPlanService::MONTH_KEYS as $m)
                        <td class="mp-plan-edit-cell p-1">&nbsp;</td>
                        <td class="mp-plan-edit-cell p-1">&nbsp;</td>
                        @foreach ([0, 1] as $h)
                            <td class="p-1 align-middle">
                                <input type="checkbox" name="tasks[{{ $idx }}][timeline][{{ $m }}][e][{{ $h }}]" value="1" class="form-check-input m-0" @checked($tl[$m]['e'][$h]))>
                            </td>
                        @endforeach
                    @endforeach
                </tr>
            </tbody>
        @endforeach
    </table>
</div>

<style>
    #mp-tasks-matrix .mp-plan-edit-cell {
        background: #fff59d;
    }
    #mp-tasks-matrix .mp-exec-edit-spacer {
        background: #fff;
    }
</style>

<template id="mp-task-template"><tbody class="mp-task-group"><tr>
<td rowspan="2" class="align-middle mp-task-no">__MP_ITER__</td>
<td rowspan="2" class="text-start"><textarea name="tasks[__MP_IDX__][action_methods]" class="form-control form-control-sm" rows="2"></textarea></td>
<td rowspan="2"><input type="text" name="tasks[__MP_IDX__][responsible_person]" class="form-control form-control-sm" value=""></td>
<td rowspan="2"><input type="text" name="tasks[__MP_IDX__][budget]" class="form-control form-control-sm" value=""></td>
@foreach (\App\Services\ManagementPlanService::MONTH_KEYS as $m)
@foreach ([0, 1] as $h)
<td class="p-1 align-middle mp-plan-edit-cell"><input type="checkbox" name="tasks[__MP_IDX__][timeline][{{ $m }}][p][{{ $h }}]" value="1" class="form-check-input m-0"></td>
@endforeach
<td class="mp-exec-edit-spacer p-1">&nbsp;</td>
<td class="mp-exec-edit-spacer p-1">&nbsp;</td>
@endforeach
<td rowspan="2" class="align-middle p-1"><button type="button" class="btn btn-sm btn-link text-danger mp-remove-task" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button></td>
</tr><tr class="mp-task-exec-row">
@foreach (\App\Services\ManagementPlanService::MONTH_KEYS as $m)
<td class="mp-plan-edit-cell p-1">&nbsp;</td>
<td class="mp-plan-edit-cell p-1">&nbsp;</td>
@foreach ([0, 1] as $h)
<td class="p-1 align-middle"><input type="checkbox" name="tasks[__MP_IDX__][timeline][{{ $m }}][e][{{ $h }}]" value="1" class="form-check-input m-0"></td>
@endforeach
@endforeach
</tr></tbody></template>

@push('script-page')
    <script>
        (function () {
            function renumberMpTasks() {
                document.querySelectorAll('#mp-tasks-matrix tbody.mp-task-group').forEach(function (tbody, idx) {
                    var td = tbody.querySelector('td.mp-task-no');
                    if (td) td.textContent = String(idx + 1);
                });
            }

            document.getElementById('mp-add-task-row')?.addEventListener('click', function () {
                var tbl = document.getElementById('mp-tasks-matrix');
                var tpl = document.getElementById('mp-task-template');
                if (!tbl || !tpl) return;

                var next = parseInt(tbl.getAttribute('data-mp-next-task-index'), 10);
                if (isNaN(next)) next = document.querySelectorAll('#mp-tasks-matrix tbody.mp-task-group').length;

                var iter = document.querySelectorAll('#mp-tasks-matrix tbody.mp-task-group').length + 1;
                var html = tpl.innerHTML.replace(/__MP_IDX__/g, String(next)).replace(/__MP_ITER__/g, String(iter)).trim();
                tbl.insertAdjacentHTML('beforeend', html);

                tbl.setAttribute('data-mp-next-task-index', String(next + 1));
                renumberMpTasks();
            });

            document.getElementById('mp-tasks-matrix')?.addEventListener('click', function (e) {
                var btn = e.target.closest('.mp-remove-task');
                if (!btn) return;
                var grp = btn.closest('.mp-task-group');
                if (!grp || document.querySelectorAll('#mp-tasks-matrix tbody.mp-task-group').length <= 1) return;
                grp.remove();
                renumberMpTasks();
            });

            document.addEventListener('DOMContentLoaded', renumberMpTasks);
        })();
    </script>
@endpush
