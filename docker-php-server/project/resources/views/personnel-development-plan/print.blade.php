@extends('layouts.app')

@php
    use App\Models\PersonnelDevelopmentPlan;
@endphp

@section('page-title')
    {{ __('personnel development plan title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-development-plan.index') }}">{{ __('personnel development plan title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-development-plan.show', $plan->id) }}">{{ __('View') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.pdp-print-btn', function () {
            $('.pdp-print-action').addClass('d-none');
            var printContents = document.getElementById('pdp-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.pdp-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 pdp-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('personnel-development-plan.show', $plan->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary pdp-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="pdp-print-root" class="col-sm-12">
                <style>
                    .pdp-doc { font-family: "Sarabun", "TH Sarabun New", "Tahoma", sans-serif; font-size: 10pt; color: #000; }
                    .pdp-doc .pdp-title { text-align: center; font-weight: 700; font-size: 15pt; margin: 8px 0 10px; }
                    .pdp-doc table { width: 100%; border-collapse: collapse; table-layout: fixed; }
                    .pdp-doc th, .pdp-doc td { border: 1px solid #000; padding: 3px 4px; vertical-align: top; word-wrap: break-word; }
                    .pdp-doc th { background: #f0f0f0; font-weight: 600; }
                    .pdp-doc .pdp-meta { width: 100%; margin-bottom: 8px; border-collapse: collapse; }
                    .pdp-doc .pdp-meta td { border: none; padding: 2px 6px 2px 0; vertical-align: baseline; }
                    .pdp-doc .pdp-month-sub { font-size: 7.5pt; font-weight: 400; color: #222; }
                    .pdp-doc .pdp-legend { font-size: 8.5pt; margin: 6px 0 8px; }
                    .pdp-doc .pdp-sig { margin-top: 14px; }
                    .pdp-doc .pdp-sig table { table-layout: auto; }
                    .pdp-doc .pdp-sig td { border: 1px solid #000; padding: 6px 8px; }
                    @media print { .pdp-doc { font-size: 9pt; } }
                </style>
                @include('partials.print-company-letterhead-settings', [
                    'letterheadLogoMaxHeight' => '115px',
                    'letterheadCertMaxHeight' => '58px',
                ])
                <div class="pdp-doc">
                    <div class="pdp-title">{{ __('personnel development plan title') }}</div>

                    <table class="pdp-meta">
                        <tbody>
                            <tr>
                                <td>{{ __('pdp_field_year') }}</td>
                                <td>{{ $plan->plan_year ?: '……………………' }}</td>
                                <td>{{ __('pdp_field_revision_no') }}</td>
                                <td>{{ $plan->revision_no ?: '……' }}</td>
                                <td>{{ __('pdp_field_revision_date') }}</td>
                                <td>{{ $plan->revision_date?->format('d/m/Y') ?: '…………' }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="pdp-legend">{{ __('pdp_legend') }}</p>

                    <table>
                        <thead>
                            <tr>
                                <th rowspan="2" style="width:2.2rem;" class="text-center">{{ __('pdp_col_no') }}</th>
                                <th rowspan="2" style="width:7%;">{{ __('pdp_col_topic') }}</th>
                                <th rowspan="2" style="width:7%;">{{ __('pdp_col_participants') }}</th>
                                <th rowspan="2" style="width:4%;">{{ __('pdp_col_budget') }}</th>
                                <th rowspan="2" style="width:5%;">{{ __('pdp_col_arrangement') }}</th>
                                <th colspan="{{ PersonnelDevelopmentPlan::MONTH_COUNT }}" class="text-center">{{ __('pdp_col_schedule') }}</th>
                                <th rowspan="2" style="width:7%;">{{ __('pdp_col_remarks') }}</th>
                            </tr>
                            <tr>
                                @for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++)
                                    <th class="text-center" style="width:3.2%;">
                                        <div>{{ __('pdp_month_' . ($m + 1)) }}</div>
                                        <div class="pdp-month-sub">{{ __('pdp_month_plan') }} / {{ __('pdp_month_actual') }}</div>
                                    </th>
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
                                        <td class="text-center" style="line-height:1.2;">
                                            <div>{{ !empty($slot['plan']) ? '☑' : '☐' }}</div>
                                            <div style="border-top: 1px dotted #666; margin-top: 2px; padding-top: 2px; min-height: 1.1em;">
                                                {{ $slot['actual'] ?? '' }}
                                            </div>
                                        </td>
                                    @endfor
                                    <td>{!! nl2br(e($row['remarks'] ?? '')) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="pdp-sig">
                        <table style="width:100%; max-width:520px;">
                            <tbody>
                                <tr>
                                    <td style="width:50%;"><strong>{{ __('pdp_hr_section') }}</strong></td>
                                    <td style="width:50%;"><strong>{{ __('pdp_md_section') }}</strong></td>
                                </tr>
                                <tr>
                                    <td>
                                        {{ __('Name') }}: {{ $plan->hr_approver_name ?: '……………………………' }}<br>
                                        {{ __('Date') }}: {{ $plan->hr_approval_date?->format('d/m/Y') ?: '………………' }}
                                    </td>
                                    <td>
                                        {{ __('Name') }}: {{ $plan->md_approver_name ?: '……………………………' }}<br>
                                        {{ __('Date') }}: {{ $plan->md_approval_date?->format('d/m/Y') ?: '………………' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
