@php
    use App\Models\EmployeePerformanceForm;
    use Collective\Html\FormFacade as Form;
    /** @var array<string, mixed> $d */
    $formModel = $form ?? null;
    $criteriaKeys = EmployeePerformanceForm::criteriaTranslationKeys();
    $scoreOptions = ['' => '—', 4 => 'A (4)', 3 => 'B (3)', 2 => 'C (2)', 1 => 'D (1)'];
    $resultTypes = [
        '' => '—',
        'appoint_permanent' => __('epf_result_appoint_permanent'),
        'salary_increase' => __('epf_result_salary_increase'),
        'no_adjustment' => __('epf_result_no_adjustment'),
        'extend_probation' => __('epf_result_extend'),
        'terminate' => __('epf_result_terminate'),
        'other' => __('epf_result_other'),
    ];
@endphp

<p class="small text-muted">{{ __('epf_scoring_key') }}</p>
<p class="small text-muted mb-3">{{ __('epf_criteria_hint') }}</p>

<h6 class="mb-3 border-bottom pb-2">{{ __('epf_section_employee') }}</h6>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_full_name') }}</label>
        {{ Form::text('full_name', old('full_name', $formModel?->full_name), ['class' => 'form-control' . ($errors->has('full_name') ? ' is-invalid' : '')]) }}
        @error('full_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_employee_code') }}</label>
        {{ Form::text('employee_code', old('employee_code', $formModel?->employee_code), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_education') }}</label>
        {{ Form::text('education', old('education', $formModel?->education), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_position') }}</label>
        {{ Form::text('position', old('position', $formModel?->position), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_department') }}</label>
        {{ Form::text('department', old('department', $formModel?->department), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_job_start_date') }}</label>
        {{ Form::date('job_start_date', old('job_start_date', $formModel?->job_start_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_supervisor_name') }}</label>
        {{ Form::text('supervisor_name', old('supervisor_name', $formModel?->supervisor_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('epf_field_probation_between') }} ({{ __('epf_from_short') }})</label>
        {{ Form::date('probation_from', old('probation_from', $formModel?->probation_from?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('epf_to_short') }}</label>
        {{ Form::date('probation_to', old('probation_to', $formModel?->probation_to?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_probation_end') }}</label>
        {{ Form::date('probation_end_date', old('probation_end_date', $formModel?->probation_end_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_field_permanent_scheduled') }}</label>
        {{ Form::date('permanent_appointment_scheduled_date', old('permanent_appointment_scheduled_date', $formModel?->permanent_appointment_scheduled_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="mb-2">{{ __('epf_attendance_title') }}</h6>
<div class="table-responsive mb-4">
    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th></th>
                <th class="text-center">{{ __('epf_attendance_late') }}</th>
                <th class="text-center">{{ __('epf_attendance_sick') }}</th>
                <th class="text-center">{{ __('epf_attendance_personal') }}</th>
                <th class="text-center">{{ __('epf_attendance_absent') }}</th>
                <th class="text-center">{{ __('epf_attendance_other') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>{{ __('epf_attendance_times') }}</th>
                @foreach (['late_times', 'sick_times', 'personal_times', 'absent_times', 'other_times'] as $fld)
                    <td>{{ Form::text("attendance[{$fld}]", old("attendance.{$fld}", $d['attendance'][$fld] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                @endforeach
            </tr>
            <tr>
                <th>{{ __('epf_attendance_hours') }}</th>
                @foreach (['late_hours', 'sick_hours', 'personal_hours', 'absent_hours', 'other_hours'] as $fld)
                    <td>{{ Form::text("attendance[{$fld}]", old("attendance.{$fld}", $d['attendance'][$fld] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>
    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label small">{{ __('epf_attendance_other') }} ({{ __('Name') }})</label>
            {{ Form::text('attendance[other_label]', old('attendance.other_label', $d['attendance']['other_label'] ?? ''), ['class' => 'form-control form-control-sm']) }}
        </div>
        <div class="col-md-4">
            <label class="form-label small">{{ __('epf_attendance_recorder') }}</label>
            {{ Form::text('attendance[recorder_name]', old('attendance.recorder_name', $d['attendance']['recorder_name'] ?? ''), ['class' => 'form-control form-control-sm']) }}
        </div>
        <div class="col-md-4">
            <label class="form-label small">{{ __('Date') }}</label>
            {{ Form::text('attendance[recorder_date]', old('attendance.recorder_date', $d['attendance']['recorder_date'] ?? ''), ['class' => 'form-control form-control-sm']) }}
        </div>
    </div>
</div>

<h6 class="mb-2">{{ __('epf_criteria_title') }}</h6>
<div class="table-responsive mb-3">
    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th style="width:3rem;">#</th>
                <th>{{ __('epf_criteria_title') }}</th>
                <th>น้ำหนัก (%)</th><th style="width:12rem;">{{ __('epf_criteria_score') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($criteriaKeys as $idx => $key)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ __($key) }}</td>
                    <td><input type="number" required min="0" max="100" name="weights[{{ $idx }}]" class="epf-weight form-control form-control-sm" value="{{ old("weights.$idx", $d['weights'][$idx] ?? 10) }}"></td>
                    <td>
                        {{ Form::select(
                            "criteria[{$idx}]",
                            $scoreOptions,
                            old("criteria.{$idx}", $d['criteria'][$idx] ?? ''),
                            ['class' => 'form-select form-select-sm epf-criterion']
                        ) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="row g-2 mb-4">
    <div class="col-auto">
        <label class="form-label mb-0">{{ __('epf_total_score') }}</label>
        <input type="text" class="form-control form-control-sm bg-light" id="epf-total-preview" readonly value="{{ $formModel && $formModel->criteria_total_score !== null ? $formModel->criteria_total_score : '—' }}">
    </div>
    <div class="col-auto">
        <label class="form-label mb-0">{{ __('epf_grade') }}</label>
        <input type="text" class="form-control form-control-sm bg-light" id="epf-grade-preview" readonly value="{{ $formModel && $formModel->criteria_grade ? $formModel->criteria_grade : '—' }}">
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label">{{ __('epf_comments') }}</label>
        {{ Form::textarea('additional_comments', old('additional_comments', $d['additional_comments'] ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('epf_training') }}</label>
        {{ Form::text('recommended_training', old('recommended_training', $d['recommended_training'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_salary_current') }}</label>
        {{ Form::text('salary_current_note', old('salary_current_note', $d['salary_current_note'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_salary_last_adj') }}</label>
        {{ Form::date('salary_last_adjustment_date', old('salary_last_adjustment_date', $d['salary_last_adjustment_date'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_salary_from') }}</label>
        {{ Form::text('salary_previous_amount', old('salary_previous_amount', $d['salary_previous_amount'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_salary_to') }}</label>
        {{ Form::text('salary_new_amount', old('salary_new_amount', $d['salary_new_amount'] ?? ''), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="mb-2">{{ __('epf_result_title') }}</h6>
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">{{ __('epf_result_title') }}</label>
        {{ Form::select('evaluation_result[type]', $resultTypes, old('evaluation_result.type', $d['evaluation_result']['type'] ?? ''), ['class' => 'form-select']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ str_replace(':', '', __('epf_result_appoint_permanent')) }}</label>
        {{ Form::date('evaluation_result[appoint_from_date]', old('evaluation_result.appoint_from_date', $d['evaluation_result']['appoint_from_date'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('Amount') }} / {{ __('epf_decision_salary_increase') }}</label>
        {{ Form::text('evaluation_result[salary_amount]', old('evaluation_result.salary_amount', $d['evaluation_result']['salary_amount'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('epf_effective_short') }}</label>
        {{ Form::date('evaluation_result[salary_effective_date]', old('evaluation_result.salary_effective_date', $d['evaluation_result']['salary_effective_date'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-2">
        <label class="form-label">{{ __('epf_result_extend') }}</label>
        {{ Form::text('evaluation_result[extend_value]', old('evaluation_result.extend_value', $d['evaluation_result']['extend_value'] ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-2">
        <label class="form-label">{{ __('epf_unit_short') }}</label>
        {{ Form::select('evaluation_result[extend_unit]', ['days' => __('epf_days'), 'months' => __('epf_months')], old('evaluation_result.extend_unit', $d['evaluation_result']['extend_unit'] ?? 'days'), ['class' => 'form-select']) }}
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('epf_result_terminate') }}</label>
        {{ Form::textarea('evaluation_result[terminate_reason]', old('evaluation_result.terminate_reason', $d['evaluation_result']['terminate_reason'] ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('epf_result_other') }}</label>
        {{ Form::text('evaluation_result[other_specify]', old('evaluation_result.other_specify', $d['evaluation_result']['other_specify'] ?? ''), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="mb-2">{{ __('epf_supervisor_sig') }}</h6>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        {{ Form::text('supervisor[name]', old('supervisor.name', $d['supervisor']['name'] ?? ''), ['class' => 'form-control', 'placeholder' => __('Name')]) }}
    </div>
    <div class="col-md-6">
        {{ Form::text('supervisor[date]', old('supervisor.date', $d['supervisor']['date'] ?? ''), ['class' => 'form-control', 'placeholder' => __('Date')]) }}
    </div>
</div>

<h6 class="mb-2">{{ __('epf_approval_branch') }}</h6>
<div class="row g-2 mb-3">
    <div class="col-12">
        <div class="form-check form-check-inline">
            {{ Form::radio('approvals[branch_manager][decision]', 'approve', old('approvals.branch_manager.decision', $d['approvals']['branch_manager']['decision'] ?? '') === 'approve', ['class' => 'form-check-input', 'id' => 'bm_ap']) }}
            <label class="form-check-label" for="bm_ap">{{ __('epf_decision_approve') }}</label>
        </div>
        <div class="form-check form-check-inline">
            {{ Form::radio('approvals[branch_manager][decision]', 'not_approve', old('approvals.branch_manager.decision', $d['approvals']['branch_manager']['decision'] ?? '') === 'not_approve', ['class' => 'form-check-input', 'id' => 'bm_na']) }}
            <label class="form-check-label" for="bm_na">{{ __('epf_decision_not_approve') }}</label>
        </div>
    </div>
    <div class="col-md-6">{{ Form::text('approvals[branch_manager][signature]', old('approvals.branch_manager.signature', $d['approvals']['branch_manager']['signature'] ?? ''), ['class' => 'form-control form-control-sm', 'placeholder' => __('Name') . ' / ' . __('ลายมือชื่อ')]) }}</div>
    <div class="col-md-6">{{ Form::text('approvals[branch_manager][date]', old('approvals.branch_manager.date', $d['approvals']['branch_manager']['date'] ?? ''), ['class' => 'form-control form-control-sm', 'placeholder' => __('Date')]) }}</div>
</div>

<h6 class="mb-2">{{ __('epf_approval_hr') }}</h6>
<div class="row g-2 mb-3">
    <div class="col-12">
        <div class="form-check form-check-inline">
            {{ Form::radio('approvals[hr][decision]', 'permanent', old('approvals.hr.decision', $d['approvals']['hr']['decision'] ?? '') === 'permanent', ['class' => 'form-check-input', 'id' => 'hr_perm']) }}
            <label class="form-check-label" for="hr_perm">{{ __('epf_decision_permanent') }}</label>
        </div>
        <div class="form-check form-check-inline">
            {{ Form::radio('approvals[hr][decision]', 'not_approve', old('approvals.hr.decision', $d['approvals']['hr']['decision'] ?? '') === 'not_approve', ['class' => 'form-check-input', 'id' => 'hr_na']) }}
            <label class="form-check-label" for="hr_na">{{ __('epf_decision_not_approve') }}</label>
        </div>
        <div class="form-check form-check-inline">
            {{ Form::radio('approvals[hr][decision]', 'salary_increase', old('approvals.hr.decision', $d['approvals']['hr']['decision'] ?? '') === 'salary_increase', ['class' => 'form-check-input', 'id' => 'hr_si']) }}
            <label class="form-check-label" for="hr_si">{{ __('epf_decision_salary_increase') }}</label>
        </div>
    </div>
    <div class="col-md-4">{{ Form::text('approvals[hr][salary_amount]', old('approvals.hr.salary_amount', $d['approvals']['hr']['salary_amount'] ?? ''), ['class' => 'form-control form-control-sm', 'placeholder' => __('Amount')]) }}</div>
    <div class="col-md-4">{{ Form::text('approvals[hr][signature]', old('approvals.hr.signature', $d['approvals']['hr']['signature'] ?? ''), ['class' => 'form-control form-control-sm']) }}</div>
    <div class="col-md-4">{{ Form::text('approvals[hr][date]', old('approvals.hr.date', $d['approvals']['hr']['date'] ?? ''), ['class' => 'form-control form-control-sm']) }}</div>
</div>

<h6 class="mb-2">{{ __('epf_approval_employee') }}</h6>
<div class="row g-2 mb-3">
    <div class="col-md-6">{{ Form::text('approvals[employee][signature]', old('approvals.employee.signature', $d['approvals']['employee']['signature'] ?? ''), ['class' => 'form-control form-control-sm']) }}</div>
    <div class="col-md-6">{{ Form::text('approvals[employee][date]', old('approvals.employee.date', $d['approvals']['employee']['date'] ?? ''), ['class' => 'form-control form-control-sm']) }}</div>
</div>

<h6 class="mb-2">{{ __('epf_approval_md') }}</h6>
<div class="row g-2 mb-2">
    <div class="col-12">
        <div class="form-check">
            {{ Form::radio('approvals[md][decision]', 'approve_permanent', old('approvals.md.decision', $d['approvals']['md']['decision'] ?? '') === 'approve_permanent', ['class' => 'form-check-input', 'id' => 'md_perm']) }}
            <label class="form-check-label" for="md_perm">{{ __('epf_decision_approve_permanent_md') }}</label>
        </div>
    </div>
    <div class="col-md-6">{{ Form::text('approvals[md][signature]', old('approvals.md.signature', $d['approvals']['md']['signature'] ?? ''), ['class' => 'form-control form-control-sm']) }}</div>
    <div class="col-md-6">{{ Form::text('approvals[md][date]', old('approvals.md.date', $d['approvals']['md']['date'] ?? ''), ['class' => 'form-control form-control-sm']) }}</div>
</div>

@push('script-page')
<script>
(function () {
    function gradeFromTotal(t) {
        if (t >= 31) return 'A';
        if (t >= 21) return 'B';
        if (t >= 11) return 'C';
        return 'D';
    }
    function recalc() {
        var total = 0, weightSum = 0;
        var full = true;
        document.querySelectorAll('select.epf-criterion').forEach(function (sel) {
            var v = sel.value;
            var weight = Number(sel.closest('tr').querySelector('.epf-weight').value);
            weightSum += weight;
            if (v === '' || v === null) {
                full = false;
            } else {
                total += Number(v) * weight / 4;
            }
        });
        var te = document.getElementById('epf-total-preview');
        var ge = document.getElementById('epf-grade-preview');
        if (!te || !ge) return;
        if (!full || weightSum !== 100) {
            te.value = weightSum === 100 ? '—' : 'น้ำหนักรวมต้องเป็น 100%';
            ge.value = '—';
            return;
        }
        te.value = String(total) + ' / 100';
        ge.value = gradeFromTotal(total * 0.4);
    }
    document.querySelectorAll('select.epf-criterion').forEach(function (sel) {
        sel.addEventListener('change', recalc);
        sel.addEventListener('input', recalc);
    });
    document.querySelectorAll('.epf-weight').forEach(el => el.addEventListener('input', recalc));
    recalc();
})();
</script>
@endpush
