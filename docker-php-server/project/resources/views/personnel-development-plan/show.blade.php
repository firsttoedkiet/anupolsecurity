@php
    use App\Models\PersonnelDevelopmentPlan;
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('personnel development plan title') }} — {{ __('View') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-development-plan.index') }}">{{ __('personnel development plan title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('personnel development plan title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('personnel-development-plan.print', ['personnel_development_plan' => $plan->id]) }}" target="_blank" class="btn btn-sm btn-secondary" title="{{ __('Print') }}">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit personnel development plan'))
                            <a href="{{ route('personnel-development-plan.edit', $plan->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('personnel-development-plan.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-4"><strong>{{ __('pdp_field_year') }}:</strong> {{ $plan->plan_year ?: '—' }}</div>
                        <div class="col-md-4"><strong>{{ __('pdp_field_revision_no') }}:</strong> {{ $plan->revision_no ?: '—' }}</div>
                        <div class="col-md-4"><strong>{{ __('pdp_field_revision_date') }}:</strong> {{ $plan->revision_date?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2" class="text-center" style="width:2.5rem;">{{ __('pdp_col_no') }}</th>
                                    <th rowspan="2" style="min-width:7rem;">{{ __('pdp_col_topic') }}</th>
                                    <th rowspan="2" style="min-width:6rem;">{{ __('pdp_col_participants') }}</th>
                                    <th rowspan="2" style="min-width:4rem;">{{ __('pdp_col_budget') }}</th>
                                    <th rowspan="2" style="min-width:5rem;">{{ __('pdp_col_arrangement') }}</th>
                                    <th class="text-center" colspan="{{ PersonnelDevelopmentPlan::MONTH_COUNT }}">{{ __('pdp_col_schedule') }}</th>
                                    <th rowspan="2" style="min-width:6rem;">{{ __('pdp_col_remarks') }}</th>
                                </tr>
                                <tr>
                                    @for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++)
                                        <th class="text-center small" style="min-width:4rem;">{{ __('pdp_month_' . ($m + 1)) }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $i => $row)
                                    <tr>
                                        <td class="text-center">{{ $i + 1 }}</td>
                                        <td>{!! nl2br(e($row['activity_topic'] ?? '')) !!}</td>
                                        <td>{!! nl2br(e($row['participants'] ?? '')) !!}</td>
                                        <td>{{ $row['budget'] ?? '' }}</td>
                                        <td>{{ $row['arrangement_type'] ?? '' }}</td>
                                        @for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++)
                                            @php $slot = $row['months'][$m] ?? ['plan' => false, 'actual' => '']; @endphp
                                            <td class="small">
                                                <div>{{ !empty($slot['plan']) ? '☑ ' . __('pdp_month_plan') : '☐ ' . __('pdp_month_plan') }}</div>
                                                <div class="text-muted">{{ $slot['actual'] ?? '' }}</div>
                                            </td>
                                        @endfor
                                        <td>{!! nl2br(e($row['remarks'] ?? '')) !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="row g-2 mt-3 small">
                        <div class="col-12"><strong>{{ __('pdp_section_signatures') }}</strong></div>
                        <div class="col-md-6"><strong>{{ __('pdp_hr_section') }}</strong> — {{ $plan->hr_approver_name ?: '—' }} / {{ $plan->hr_approval_date?->format('d/m/Y') ?? '—' }}</div>
                        <div class="col-md-6"><strong>{{ __('pdp_md_section') }}</strong> — {{ $plan->md_approver_name ?: '—' }} / {{ $plan->md_approval_date?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
