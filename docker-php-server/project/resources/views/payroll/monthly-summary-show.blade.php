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
        <div id="document-print" class="col-12 anupol-doc">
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
@include('partials.document-print-script')
@endpush
