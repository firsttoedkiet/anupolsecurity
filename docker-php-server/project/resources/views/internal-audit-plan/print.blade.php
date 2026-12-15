@extends('layouts.app')

@section('page-title')
    {{ __('internal audit plan title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('internal-audit-plan.index') }}">{{ __('internal audit plan title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.iap-print-btn', function () {
            $('.iap-print-action').addClass('d-none');
            var printContents = document.getElementById('iap-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.iap-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 iap-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('internal-audit-plan.show', $record->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary iap-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="iap-print-root">
                <style>
                    .iap-doc {
                        font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
                        font-size: 11px;
                        color: #000;
                    }
                    .iap-head-row {
                        display: flex;
                        align-items: flex-start;
                        gap: 8px;
                        margin-bottom: 10px;
                    }
                    .iap-head-row .iap-spacer {
                        flex: 0 0 26%;
                    }
                    .iap-head-row .iap-title {
                        flex: 1 1 auto;
                        text-align: center;
                        font-weight: bold;
                        font-size: 14px;
                        padding-top: 4px;
                    }
                    .iap-head-row .iap-sign-wrap {
                        flex: 0 0 26%;
                        display: flex;
                        gap: 6px;
                        justify-content: flex-end;
                    }
                    .iap-sign-box {
                        border: 1px solid #000;
                        padding: 6px;
                        font-size: 10px;
                        min-width: 120px;
                        min-height: 72px;
                    }
                    .iap-sign-box .lbl {
                        font-weight: 600;
                        margin-bottom: 4px;
                    }
                    .iap-sign-box .line {
                        border-bottom: 1px dotted #000;
                        min-height: 1.2em;
                        margin-top: 6px;
                    }
                    table.iap-matrix {
                        border-collapse: collapse;
                        width: 100%;
                        margin-top: 8px;
                    }
                    table.iap-matrix th,
                    table.iap-matrix td {
                        border: 1px solid #000;
                        padding: 3px 4px;
                        vertical-align: middle;
                        font-size: 10px;
                    }
                    table.iap-matrix th {
                        text-align: center;
                        font-weight: 600;
                    }
                    table.iap-matrix tbody.iap-group-body tr.iap-inner-split td {
                        border-bottom: 1px dotted #000 !important;
                    }
                    .iap-matrix td.mp-left {
                        text-align: left !important;
                    }
                    @media print {
                        @page {
                            size: A4 landscape;
                            margin: 10mm;
                        }
                        body {
                            background: #fff !important;
                        }
                    }
                </style>

                <div class="iap-wrapper mx-auto" style="max-width: 297mm;">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '90px',
                        'letterheadCertMaxHeight' => '54px',
                    ])

                    <div class="iap-doc">
                        <div class="iap-head-row">
                            <div class="iap-spacer"></div>
                            <div class="iap-title">{{ __('internal audit plan doc title') }} {{ $record->fiscal_year_be ?: '.........' }}</div>
                            <div class="iap-sign-wrap">
                                <div class="iap-sign-box">
                                    <div class="lbl">{{ __('iap_sign_prepared_by') }}</div>
                                    <div class="line"></div>
                                    <div class="mt-2">{{ __('iap_sign_date') }} {{ $record->prepared_date_display ?: '…../……../………' }}</div>
                                </div>
                                <div class="iap-sign-box">
                                    <div class="lbl">{{ __('iap_sign_approved_by') }}</div>
                                    <div class="line"></div>
                                    <div class="mt-2">{{ __('iap_sign_date') }} {{ $record->approved_date_display ?: '…../……../………' }}</div>
                                </div>
                            </div>
                        </div>

                        <table class="iap-matrix">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="width:40px">{{ __('iap_col_no') }}</th>
                                    <th rowspan="2" style="width:22%">{{ __('iap_col_department') }}</th>
                                    <th rowspan="2" style="width:44px"></th>
                                    <th colspan="12">{{ __('iap_col_duration_months') }}</th>
                                    <th rowspan="2" style="width:14%">{{ __('iap_col_remarks') }}</th>
                                </tr>
                                <tr>
                                    @for ($m = 1; $m <= 12; $m++)
                                        <th style="width:32px">{{ $m }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            @include('internal-audit-plan.partials.matrix-rows', [
                                'record' => $record,
                                'splitRowClass' => 'iap-inner-split',
                                'deptCellClass' => 'mp-left',
                                'remarkCellClass' => 'mp-left',
                            ])
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
