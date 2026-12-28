@extends('layouts.app')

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
    $scoreLbl = [4 => 'A', 3 => 'B', 2 => 'C', 1 => 'D'];
@endphp

@section('page-title')
    {{ __('employee performance form title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employee-performance-form.index') }}">{{ __('employee performance form title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employee-performance-form.show', $form->id) }}">{{ __('View') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.epf-print-btn', function () {
            $('.epf-print-action').addClass('d-none');
            var printContents = document.getElementById('epf-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.epf-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 epf-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('employee-performance-form.show', $form->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary epf-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="epf-print-root" class="col-sm-12">
                <style>
                    .epf-doc { font-family: "Sarabun", "TH Sarabun New", "Tahoma", sans-serif; font-size: 11pt; color: #000; }
                    .epf-doc .epf-title { text-align: center; font-weight: 700; font-size: 15pt; margin: 8px 0 12px; }
                    .epf-doc table { width: 100%; border-collapse: collapse; }
                    .epf-doc th, .epf-doc td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
                    .epf-doc th { background: #f0f0f0; }
                    .epf-doc .epf-meta td { border: none; padding: 2px 4px; }
                    .epf-doc .epf-meta { margin-bottom: 10px; }
                    @media print { .epf-doc { font-size: 10pt; } }
                </style>
                @include('partials.print-company-letterhead-settings', [
                    'letterheadLogoMaxHeight' => '115px',
                    'letterheadCertMaxHeight' => '58px',
                ])
                <div class="epf-doc">
                    <div class="epf-title">{{ __('employee performance form title') }}</div>
                    <p class="small mb-2" style="text-align:center;">{{ __('epf_scoring_key') }}</p>

                    <table class="epf-meta"><tbody>
                        <tr><td><strong>{{ __('epf_field_full_name') }}</strong></td><td colspan="3">{{ $form->full_name ?: '…………………………' }}</td></tr>
                        <tr><td><strong>{{ __('epf_field_employee_code') }}</strong></td><td>{{ $form->employee_code ?: '……' }}</td><td><strong>{{ __('epf_field_education') }}</strong></td><td>{{ $form->education ?: '…………' }}</td></tr>
                        <tr><td><strong>{{ __('epf_field_position') }}</strong></td><td>{{ $form->position ?: '…………' }}</td><td><strong>{{ __('epf_field_department') }}</strong></td><td>{{ $form->department ?: '…………' }}</td></tr>
                        <tr><td><strong>{{ __('epf_field_job_start_date') }}</strong></td><td>{{ $form->job_start_date?->format('d/m/Y') ?: '……' }}</td><td><strong>{{ __('epf_field_supervisor_name') }}</strong></td><td>{{ $form->supervisor_name ?: '…………' }}</td></tr>
                        <tr><td colspan="2"><strong>{{ __('epf_field_probation_between') }}</strong> {{ __('epf_from_short') }} {{ $form->probation_from?->format('d/m/Y') ?: '……' }} {{ __('epf_to_short') }} {{ $form->probation_to?->format('d/m/Y') ?: '……' }}</td>
                            <td><strong>{{ __('epf_field_probation_end') }}</strong></td><td>{{ $form->probation_end_date?->format('d/m/Y') ?: '……' }}</td></tr>
                        <tr><td colspan="2"><strong>{{ __('epf_field_permanent_scheduled') }}</strong></td><td colspan="2">{{ $form->permanent_appointment_scheduled_date?->format('d/m/Y') ?: '……' }}</td></tr>
                    </tbody></table>

                    <p class="fw-bold mb-1">{{ __('epf_attendance_title') }}</p>
                    <table class="mb-3">
                        <thead><tr><th></th><th>{{ __('epf_attendance_late') }}</th><th>{{ __('epf_attendance_sick') }}</th><th>{{ __('epf_attendance_personal') }}</th><th>{{ __('epf_attendance_absent') }}</th><th>{{ __('epf_attendance_other') }}</th></tr></thead>
                        <tbody>
                            <tr><th>{{ __('epf_attendance_times') }}</th>
                                @foreach (['late_times', 'sick_times', 'personal_times', 'absent_times', 'other_times'] as $f)
                                    <td class="text-center">{{ $d['attendance'][$f] ?? '' }}</td>
                                @endforeach
                            </tr>
                            <tr><th>{{ __('epf_attendance_hours') }}</th>
                                @foreach (['late_hours', 'sick_hours', 'personal_hours', 'absent_hours', 'other_hours'] as $f)
                                    <td class="text-center">{{ $d['attendance'][$f] ?? '' }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                    <p class="small mb-3">{{ __('epf_attendance_other') }}: {{ $d['attendance']['other_label'] ?? '' }} &nbsp;|&nbsp; {{ __('epf_attendance_recorder') }}: {{ $d['attendance']['recorder_name'] ?? '' }} {{ $d['attendance']['recorder_date'] ?? '' }}</p>

                    <p class="fw-bold mb-1">{{ __('epf_criteria_title') }}</p>
                    <table class="mb-2">
                        <thead><tr><th style="width:2rem;">#</th><th>{{ __('epf_criteria_title') }}</th><th style="width:4rem;">{{ __('epf_criteria_score') }}</th></tr></thead>
                        <tbody>
                            @foreach ($criteriaKeys as $i => $key)
                                @php $sc = $d['criteria'][$i] ?? null; @endphp
                                <tr>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>{{ __($key) }}</td>
                                    <td class="text-center">{{ $sc ? ($sc . ' (' . ($scoreLbl[$sc] ?? '') . ')') : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="mb-3"><strong>{{ __('epf_total_score') }}:</strong> {{ $form->criteria_total_score === null ? '—' : ($form->evaluation_data['weighted_percent'] ?? $form->criteria_total_score * 2.5).' / 100' }} &nbsp; <strong>{{ __('epf_grade') }}:</strong> {{ $form->criteria_grade ?? '—' }}</p>

                    <p class="fw-bold">{{ __('epf_comments') }}</p>
                    <p class="mb-2" style="min-height:2rem;">{{ $d['additional_comments'] ?? '' }}</p>
                    <p class="fw-bold">{{ __('epf_training') }}</p>
                    <p class="mb-3">{{ $d['recommended_training'] ?? '' }}</p>

                    <p class="fw-bold">{{ __('epf_salary_current') }}</p>
                    <p class="mb-2">{{ $d['salary_current_note'] ?? '' }}</p>
                    <p class="small mb-3">{{ __('epf_salary_last_adj') }}: {{ $d['salary_last_adjustment_date'] ?? '' }} &nbsp; {{ __('epf_salary_from') }}: {{ $d['salary_previous_amount'] ?? '' }} &nbsp; {{ __('epf_salary_to') }}: {{ $d['salary_new_amount'] ?? '' }}</p>

                    <p class="fw-bold">{{ __('epf_result_title') }}</p>
                    <p class="mb-2">{{ $types[$er['type'] ?? ''] ?? ($er['type'] ?: '…………') }}</p>
                    <ul class="small mb-3">
                        <li>{{ __('epf_result_appoint_permanent') }}: {{ $er['appoint_from_date'] ?? '' }}</li>
                        <li>{{ __('Amount') }} / {{ __('epf_effective_short') }}: {{ $er['salary_amount'] ?? '' }} / {{ $er['salary_effective_date'] ?? '' }}</li>
                        <li>{{ __('epf_result_extend') }}: {{ $er['extend_value'] ?? '' }} {{ ($er['extend_unit'] ?? '') === 'months' ? __('epf_months') : __('epf_days') }}</li>
                        <li>{{ __('epf_result_terminate') }}: {{ $er['terminate_reason'] ?? '' }}</li>
                        <li>{{ __('epf_result_other') }}: {{ $er['other_specify'] ?? '' }}</li>
                    </ul>

                    <p class="fw-bold">{{ __('epf_supervisor_sig') }}</p>
                    <p class="mb-3">{{ __('Name') }}: {{ $d['supervisor']['name'] ?? '' }} &nbsp; {{ __('Date') }}: {{ $d['supervisor']['date'] ?? '' }}</p>

                    @php $ap = $d['approvals'] ?? []; @endphp
                    <table class="mb-2"><tbody>
                        <tr><td colspan="2" class="fw-bold">{{ __('epf_approval_branch') }}</td></tr>
                        <tr><td colspan="2">{{ __('epf_decision_approve') }} / {{ __('epf_decision_not_approve') }}: {{ $ap['branch_manager']['decision'] ?? '' }}</td></tr>
                        <tr><td>{{ __('ลายมือชื่อ') }}: {{ $ap['branch_manager']['signature'] ?? '' }}</td><td>{{ __('Date') }}: {{ $ap['branch_manager']['date'] ?? '' }}</td></tr>
                        <tr><td colspan="2" class="fw-bold pt-2">{{ __('epf_approval_hr') }}</td></tr>
                        <tr><td colspan="2">{{ $ap['hr']['decision'] ?? '' }} @if(!empty($ap['hr']['salary_amount'])) — {{ __('Amount') }}: {{ $ap['hr']['salary_amount'] }} @endif</td></tr>
                        <tr><td>{{ __('ลายมือชื่อ') }}: {{ $ap['hr']['signature'] ?? '' }}</td><td>{{ __('Date') }}: {{ $ap['hr']['date'] ?? '' }}</td></tr>
                        <tr><td colspan="2" class="fw-bold pt-2">{{ __('epf_approval_employee') }}</td></tr>
                        <tr><td>{{ __('ลายมือชื่อ') }}: {{ $ap['employee']['signature'] ?? '' }}</td><td>{{ __('Date') }}: {{ $ap['employee']['date'] ?? '' }}</td></tr>
                        <tr><td colspan="2" class="fw-bold pt-2">{{ __('epf_approval_md') }}</td></tr>
                        <tr><td colspan="2">{{ __('epf_decision_approve_permanent_md') }}: {{ $ap['md']['decision'] ?? '' }}</td></tr>
                        <tr><td>{{ __('ลายมือชื่อ') }}: {{ $ap['md']['signature'] ?? '' }}</td><td>{{ __('Date') }}: {{ $ap['md']['date'] ?? '' }}</td></tr>
                    </tbody></table>
                </div>
            </div>
        </div>
    </div>
@endsection
