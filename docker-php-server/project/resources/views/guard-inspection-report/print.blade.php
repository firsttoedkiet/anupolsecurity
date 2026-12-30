@extends('layouts.app')

@section('page-title')
    {{ __('ใบรายงานการตรวจ') }} - {{ btDate($report->inspection_date, 'd/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard-inspection-report.index') }}">{{ __('ใบรายงานการตรวจ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <style id="gir-print-styles">
        @include('guard-inspection-report.partials.print-document-styles', [
            'styleScope' => '',
            'wrapInStyleTag' => false,
        ])
    </style>

    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('guard-inspection-report.show', encrypt($report->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="anupol-doc col-sm-12" id="document-print" data-filename="{{ "inspection-report-" . ($report->inspection_date?->format("Y-m-d") ?? "doc") }}">
            <div class="gir-print-sheet" style="padding: 6mm 8mm 8mm; box-sizing: border-box;">
                @include('partials.print-company-letterhead', [
                    'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
                ])

                @include('guard-inspection-report.partials.document-body', ['report' => $report])
            </div>
        </div>
    </div>
@endsection
