@extends('layouts.app')

@section('page-title')
    {{ __('employee performance form title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employee-performance-form.index') }}">{{ __('employee performance form title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@php
    use App\Models\EmployeePerformanceForm;
    $criteriaKeys = EmployeePerformanceForm::criteriaTranslationKeys();
    $er = $d['evaluation_result'] ?? [];
    $types = [
        'appoint_permanent' => __('epf_result_appoint_permanent'),
        'salary_increase' => __('epf_result_salary_increase'),
        'no_adjustment' => __('epf_result_no_adjustment'),
        'extend_probation' => __('epf_result_extend'),
        'terminate' => __('epf_result_terminate'),
        'other' => __('epf_result_other'),
    ];
@endphp
@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('employee performance form title') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('employee-performance-form.print', $form->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit employee performance form'))
                            <a href="{{ route('employee-performance-form.edit', $form->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <p class="small text-muted">{{ __('epf_scoring_key') }}</p>
                    <dl class="row mb-3">
                        <dt class="col-sm-3">{{ __('epf_field_full_name') }}</dt><dd class="col-sm-9">{{ $form->full_name ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_employee_code') }}</dt><dd class="col-sm-9">{{ $form->employee_code ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_education') }}</dt><dd class="col-sm-9">{{ $form->education ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_position') }}</dt><dd class="col-sm-9">{{ $form->position ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_department') }}</dt><dd class="col-sm-9">{{ $form->department ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_job_start_date') }}</dt><dd class="col-sm-9">{{ btDate($form->job_start_date, 'd/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_supervisor_name') }}</dt><dd class="col-sm-9">{{ $form->supervisor_name ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_probation_between') }}</dt><dd class="col-sm-9">{{ btDate($form->probation_from, 'd/m/Y') ?? '—' }} – {{ btDate($form->probation_to, 'd/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_probation_end') }}</dt><dd class="col-sm-9">{{ btDate($form->probation_end_date, 'd/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('epf_field_permanent_scheduled') }}</dt><dd class="col-sm-9">{{ btDate($form->permanent_appointment_scheduled_date, 'd/m/Y') ?? '—' }}</dd>
                    </dl>

                    <h6>{{ __('epf_attendance_title') }}</h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light"><tr><th></th><th>{{ __('epf_attendance_late') }}</th><th>{{ __('epf_attendance_sick') }}</th><th>{{ __('epf_attendance_personal') }}</th><th>{{ __('epf_attendance_absent') }}</th><th>{{ __('epf_attendance_other') }}</th></tr></thead>
                            <tbody>
                                <tr><th>{{ __('epf_attendance_times') }}</th>
                                    @foreach (['late_times', 'sick_times', 'personal_times', 'absent_times', 'other_times'] as $f)
                                        <td>{{ $d['attendance'][$f] ?? '' }}</td>
                                    @endforeach
                                </tr>
                                <tr><th>{{ __('epf_attendance_hours') }}</th>
                                    @foreach (['late_hours', 'sick_hours', 'personal_hours', 'absent_hours', 'other_hours'] as $f)
                                        <td>{{ $d['attendance'][$f] ?? '' }}</td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                        <div class="small">{{ __('epf_attendance_other') }}: {{ $d['attendance']['other_label'] ?? '—' }} — {{ __('epf_attendance_recorder') }}: {{ $d['attendance']['recorder_name'] ?? '—' }} / {{ $d['attendance']['recorder_date'] ?? '—' }}</div>
                    </div>

                    <h6>{{ __('epf_criteria_title') }}</h6>
                    <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-3">
                        @foreach ($criteriaKeys as $i => $key)
                            <tr><td width="40">{{ $i + 1 }}</td><td>{{ __($key) }}</td><td width="80">{{ $d['criteria'][$i] ?? '—' }}</td></tr>
                        @endforeach
                    </table>
                    </div>
                    <p><strong>{{ __('epf_total_score') }}:</strong> {{ $form->criteria_total_score === null ? '—' : ($form->evaluation_data['weighted_percent'] ?? $form->criteria_total_score * 2.5).' / 100' }} &nbsp; <strong>{{ __('epf_grade') }}:</strong> {{ $form->criteria_grade ?? '—' }}</p>

                    <h6>{{ __('epf_comments') }} / {{ __('epf_training') }}</h6>
                    <p class="mb-2">{{ $d['additional_comments'] ?: '—' }}</p>
                    <p class="mb-3">{{ $d['recommended_training'] ?: '—' }}</p>

                    <h6>{{ __('epf_salary_current') }}</h6>
                    <p class="mb-3">{{ $d['salary_current_note'] ?: '—' }} — {{ __('epf_salary_last_adj') }}: {{ $d['salary_last_adjustment_date'] ?: '—' }} — {{ __('epf_salary_from') }}: {{ $d['salary_previous_amount'] ?: '—' }} — {{ __('epf_salary_to') }}: {{ $d['salary_new_amount'] ?: '—' }}</p>

                    <h6>{{ __('epf_result_title') }}</h6>
                    <p>{{ $types[$er['type'] ?? ''] ?? ($er['type'] ?? '—') }}</p>
                    <ul class="small">
                        <li>{{ __('epf_result_appoint_permanent') }}: {{ $er['appoint_from_date'] ?? '—' }}</li>
                        <li>{{ __('Amount') }}: {{ $er['salary_amount'] ?? '—' }} — {{ __('epf_effective_short') }}: {{ $er['salary_effective_date'] ?? '—' }}</li>
                        <li>{{ __('epf_result_extend') }}: {{ $er['extend_value'] ?? '' }} {{ $er['extend_unit'] ?? '' }}</li>
                        <li>{{ __('epf_result_terminate') }}: {{ $er['terminate_reason'] ?? '—' }}</li>
                        <li>{{ __('epf_result_other') }}: {{ $er['other_specify'] ?? '—' }}</li>
                    </ul>

                    <h6>{{ __('epf_supervisor_sig') }}</h6>
                    <p>{{ $d['supervisor']['name'] ?? '—' }} — {{ $d['supervisor']['date'] ?? '—' }}</p>

                    @php $ap = $d['approvals'] ?? []; @endphp
                    <h6>{{ __('epf_approval_branch') }}</h6>
                    <p class="small">{{ $ap['branch_manager']['decision'] ?? '' }} — {{ $ap['branch_manager']['signature'] ?? '' }} — {{ $ap['branch_manager']['date'] ?? '' }}</p>
                    <h6>{{ __('epf_approval_hr') }}</h6>
                    <p class="small">{{ $ap['hr']['decision'] ?? '' }} — {{ $ap['hr']['salary_amount'] ?? '' }} — {{ $ap['hr']['signature'] ?? '' }} — {{ $ap['hr']['date'] ?? '' }}</p>
                    <h6>{{ __('epf_approval_employee') }}</h6>
                    <p class="small">{{ $ap['employee']['signature'] ?? '' }} — {{ $ap['employee']['date'] ?? '' }}</p>
                    <h6>{{ __('epf_approval_md') }}</h6>
                    <p class="small mb-0">{{ $ap['md']['decision'] ?? '' }} — {{ $ap['md']['signature'] ?? '' }} — {{ $ap['md']['date'] ?? '' }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
