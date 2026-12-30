@extends('layouts.app')

@section('page-title')
    {{ __('หนังสือยินยอมรับสภาพหนี้') }} - {{ $record->document_no ?? $record->id }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('accept-the-debt.index') }}">{{ __('รับสภาพหนี้') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <div id="document-print" class="anupol-doc" data-filename="{{ "accept-the-debt-" . ($record->document_no ?? $record->id) }}">
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('accept-the-debt.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead')

            <style>
                .paper-form {color: #000; line-height: 1.23; font-size: 15pt; }
                .report-table { font-size: 13pt; border-collapse: collapse; width: 100%; border: 1px solid #000; }
                .report-table th, .report-table td { vertical-align: middle !important; padding: 6px 8px !important; border: 1px solid #000 !important; }
                .report-table thead th { color: #000; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .print-fit { transform: scale(1.0); transform-origin: top left; width: 100%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    @include('accept-the-debt.partials.print-document-inner', ['pdfMode' => false])
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>
@endsection
