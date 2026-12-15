@extends('layouts.app')

@section('page-title')
    {{ __('risk assessment register title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('risk-assessment-register.index') }}">{{ __('risk assessment register title') }}</a></li>
        @isset($riskAssessmentRegister)
            <li class="breadcrumb-item"><a href="{{ route('risk-assessment-register.show', $riskAssessmentRegister->id) }}">{{ __('View') }}</a></li>
        @endisset
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.risk-assessment-register-print-btn', function () {
            $('.risk-assessment-register-action').addClass('d-none');
            var printContents = document.getElementById('risk-assessment-register-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.risk-assessment-register-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 risk-assessment-register-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($riskAssessmentRegister) ? route('risk-assessment-register.show', $riskAssessmentRegister->id) : route('risk-assessment-register.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary risk-assessment-register-print-btn" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-12" id="risk-assessment-register-print-root">
                <style>
                    .rar-doc {
                        font-family: "Sarabun", "TH Sarabun New", "Tahoma", sans-serif;
                        font-size: 11pt;
                        color: #000;
                    }
                    .rar-doc .doc-title {
                        text-align: center;
                        font-weight: 700;
                        font-size: 16pt;
                        margin-bottom: 0.75rem;
                    }
                    .rar-doc .doc-meta {
                        margin-bottom: 0.75rem;
                    }
                    .rar-doc .doc-meta-line {
                        display: flex;
                        gap: 0.5rem;
                        margin-bottom: 0.2rem;
                        flex-wrap: wrap;
                    }
                    .rar-doc table {
                        width: 100%;
                        border-collapse: collapse;
                        table-layout: fixed;
                    }
                    .rar-doc th,
                    .rar-doc td {
                        border: 1px solid #000;
                        padding: 4px 5px;
                        vertical-align: top;
                        word-wrap: break-word;
                    }
                    .rar-doc th {
                        text-align: center;
                        background: #f2f2f2;
                        font-weight: 600;
                    }
                    @media print {
                        .rar-doc {
                            font-size: 10pt;
                        }
                    }
                </style>
                @include('partials.print-company-letterhead-settings', [
                    'letterheadLogoMaxHeight' => '115px',
                    'letterheadCertMaxHeight' => '58px',
                ])
                <div class="rar-doc">
                    <div class="doc-title">{{ __('risk assessment register title') }}</div>
                    <div class="doc-meta">
                        <div class="doc-meta justify-content-between">
                            <div class="doc-meta-line">
                                <span>{{ __('risk assessment register org unit') }}:</span>
                                <span>{{ $riskAssessmentRegister->organization_unit ?: '…………………………' }}</span>
                            </div>
                            <div class="doc-meta-line">
                                <span>{{ __('risk assessment register prepared date') }}:</span>
                                <span>{{ $riskAssessmentRegister->prepared_reviewed_date?->format('d/m/Y') ?: '………………' }}</span>
                                <span class="ms-2">{{ __('risk assessment register revision no') }}:</span>
                                <span>{{ $riskAssessmentRegister->revision_no ?: '……' }}</span>
                                <span class="ms-2">{{ __('risk assessment register year be') }}:</span>
                                <span>{{ $riskAssessmentRegister->year_be ?: '……' }}</span>
                            </div>
                            <div class="doc-meta-line">
                                <span>{{ __('risk assessment register approver') }}:</span>
                                <span>{{ $riskAssessmentRegister->approver_name ?: '…………………………' }}</span>
                            </div>
                        </div>
                    </div>

                    @php $line = 1; @endphp
                    <table>
                        <thead>
                            <tr>
                                <th rowspan="2" style="width:2rem;">{{ __('knowledge register col no') }}</th>
                                <th rowspan="2" style="width:6%;">{{ __('risk assessment register col department') }}</th>
                                <th rowspan="2" style="width:6%;">{{ __('risk assessment register col process') }}</th>
                                <th rowspan="2" style="width:12%;">{{ __('risk assessment register col risk issue') }}</th>
                                <th rowspan="2" style="width:8%;">{{ __('risk assessment register col impact') }}</th>
                                <th colspan="3" style="width:8%;">{{ __('risk assessment register col likelihood') }}</th>
                                <th rowspan="2" style="width:3%;">{{ __('risk assessment register col total l') }}</th>
                                <th colspan="4" style="width:10%;">{{ __('risk assessment register col severity') }}</th>
                                <th rowspan="2" style="width:3%;">{{ __('risk assessment register col total c') }}</th>
                                <th rowspan="2" style="width:3%;">{{ __('risk assessment register col total score') }}</th>
                                <th rowspan="2" style="width:3%;">{{ __('risk assessment register col significance') }}</th>
                                <th rowspan="2" style="width:12%;">{{ __('risk assessment register col treatment') }}</th>
                            </tr>
                            <tr>
                                <th>L1</th>
                                <th>L2</th>
                                <th>L3</th>
                                <th>C1</th>
                                <th>C2</th>
                                <th>C3</th>
                                <th>C4</th>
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
                                    <td class="text-center">{{ $r['total_l'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['c1'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['c2'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['c3'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['c4'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['total_c'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['total_score'] ?? '' }}</td>
                                    <td class="text-center">{{ $r['significance'] ?? '' }}</td>
                                    <td>{{ $r['risk_treatment'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
