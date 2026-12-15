@extends('layouts.app')

@section('page-title')
    {{ __('risk assessment register title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('risk-assessment-register.index') }}">{{ __('risk assessment register title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('risk assessment register title') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('risk-assessment-register.print', ['risk_assessment_register' => $riskAssessmentRegister->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit risk assessment register'))
                            <a href="{{ route('risk-assessment-register.edit', $riskAssessmentRegister->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-3">{{ __('risk assessment register org unit') }}</dt>
                        <dd class="col-sm-9">{{ $riskAssessmentRegister->organization_unit ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('risk assessment register prepared date') }}</dt>
                        <dd class="col-sm-9">{{ $riskAssessmentRegister->prepared_reviewed_date?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('risk assessment register revision no') }}</dt>
                        <dd class="col-sm-9">{{ $riskAssessmentRegister->revision_no ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('risk assessment register year be') }}</dt>
                        <dd class="col-sm-9">{{ $riskAssessmentRegister->year_be ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('risk assessment register approver') }}</dt>
                        <dd class="col-sm-9">{{ $riskAssessmentRegister->approver_name ?: '—' }}</dd>
                    </dl>

                    @if (count($rows) === 0)
                        <p class="text-muted">{{ __('ไม่พบข้อมูล') }}</p>
                    @else
                    @php
                        $line = 1;
                    @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2">{{ __('knowledge register col no') }}</th>
                                    <th rowspan="2">{{ __('risk assessment register col department') }}</th>
                                    <th rowspan="2">{{ __('risk assessment register col process') }}</th>
                                    <th rowspan="2">{{ __('risk assessment register col risk issue') }}</th>
                                    <th rowspan="2">{{ __('risk assessment register col impact') }}</th>
                                    <th class="text-center small" colspan="3">{{ __('risk assessment register col likelihood') }}</th>
                                    <th rowspan="2" class="small">{{ __('risk assessment register col total l') }}</th>
                                    <th class="text-center small" colspan="4">{{ __('risk assessment register col severity') }}</th>
                                    <th rowspan="2" class="small">{{ __('risk assessment register col total c') }}</th>
                                    <th rowspan="2" class="small">{{ __('risk assessment register col total score') }}</th>
                                    <th rowspan="2" class="small">{{ __('risk assessment register col significance') }}</th>
                                    <th rowspan="2">{{ __('risk assessment register col treatment') }}</th>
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
                            <tbody>
                                @foreach ($rows as $idx => $r)
                                    <tr>
                                        <td class="text-center">{{ $line++ }}</td>
                                        @if (! empty($rowSpanMeta[$idx]['show_dept']))
                                            <td rowspan="{{ $rowSpanMeta[$idx]['dept_rs'] }}">{{ $r['department'] ?? '' }}</td>
                                        @endif
                                        @if (! empty($rowSpanMeta[$idx]['show_proc']))
                                            <td rowspan="{{ $rowSpanMeta[$idx]['proc_rs'] }}">{{ $r['process'] ?? '' }}</td>
                                        @endif
                                        <td>{{ $r['risk_issue'] ?? '' }}</td>
                                        <td>{{ $r['impact'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['l1'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['l2'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['l3'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['total_l'] ?? 0 }}</td>
                                        <td class="text-center">{{ $r['c1'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['c2'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['c3'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['c4'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['total_c'] ?? 0 }}</td>
                                        <td class="text-center">{{ $r['total_score'] ?? '' }}</td>
                                        <td class="text-center">{{ $r['significance'] ?? '' }}</td>
                                        <td>{{ $r['risk_treatment'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
