@extends('layouts.app')
@section('page-title')
    {{ __('payroll.monthly_summary.slip_title') }}
@endsection
@php
use App\Services\PayrollMonthlySummaryService;
$summaryKind = $payrollKind ?? PayrollMonthlySummaryService::KIND_GUARD;
@endphp
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item">
            <a href="{{ route('payroll-monthly-summary.index', ['salary_month' => $salaryMonth, 'payroll_kind' => $summaryKind]) }}">
                {{ __('payroll.monthly_summary.title') }}
            </a>
        </li>
        <li class="breadcrumb-item active"><a href="#">{{ __('payroll.monthly_summary.slip_title') }}</a></li>
    </ul>
@endsection
@php
    $settings = settings();
@endphp
@section('content')
    <div class="row">
        <div id="po-print" class="col-12">
            <style>
                #po-print .payroll-slip-a4,
                #po-print .payroll-slip-a4 * {
                    font-family: 'Sarabun', 'TH Sarabun New', Tahoma, sans-serif !important;
                    letter-spacing: normal !important;
                }
                .payroll-slip-a4 {
                    max-width: 210mm;
                    margin-left: auto;
                    margin-right: auto;
                    font-family: 'Sarabun', sans-serif;
                    color: #000;
                }
                .slip-table {
                    border-collapse: collapse;
                    width: 100%;
                    margin-bottom: 0;
                    border: 1px solid #000;
                }
                .slip-table th, .slip-table td {
                    border: 1px solid #000;
                    padding: 3px 6px;
                    vertical-align: top;
                }
                .slip-table thead th {
                    background-color: #e9ecef !important;
                    text-align: center;
                    font-weight: bold;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                    vertical-align: middle;
                }
                .slip-table tbody td {
                    font-size: 12px;
                }
                .slip-header-info {
                    font-size: 13px;
                    line-height: 1.6;
                }
                .slip-header-info .fw-normal {
                    margin-left: 8px;
                }
                .slip-page-header table { border-collapse: collapse; width: 100%; table-layout: fixed; }
                .slip-page-header td { border: none !important; padding: 0; vertical-align: middle; }
                .slip-page-header .slip-doc-label {
                    width: 32%;
                    font-weight: 700;
                    font-size: 13px !important;
                    line-height: 1.35;
                    white-space: nowrap;
                    padding-right: 10px;
                    overflow: hidden;
                }
                .slip-page-header .slip-company-name {
                    width: 36%;
                    text-align: center;
                    font-weight: 700;
                    font-size: 15px !important;
                    line-height: 1.35;
                    word-break: break-word;
                    padding-left: 6px;
                    padding-right: 6px;
                }
                .slip-page-header .slip-spacer { width: 32%; }
                @media print {
                    @page {
                        size: A4 portrait;
                        margin: 10mm;
                    }
                    html, body {
                        background: #fff !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    #po-print, .payroll-slip-a4 {
                        max-width: none;
                        width: 100%;
                        margin: 0 auto;
                    }
                    .payroll-slip-a4 {
                        box-shadow: none !important;
                        border: none !important;
                    }
                    .card { border: none !important; box-shadow: none !important; }
                    .card-body { padding: 0 !important; }
                    .slip-page-header .slip-doc-label { font-size: 12px !important; }
                    .slip-page-header .slip-company-name { font-size: 14px !important; }
                }
            </style>
            <div class="d-print-none card mb-3">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="#" class="avtar avtar-s btn-link-secondary print" data-bs-toggle="tooltip"
                                data-bs-original-title="Download" title="Print/Download">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card p-0 p-md-3 payroll-slip-a4">
                <div class="card-body p-4">
                    @include('payroll.partials.slip-print-body', ['slip' => $slip, 'settings' => $settings])
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.print', function() {
            var printContents = document.getElementById('po-print').outerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            setTimeout(function() {
                window.location.reload();
            }, 500);
        });
    </script>
@endpush
