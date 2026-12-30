@extends('layouts.app')

@section('page-title')
    {{ __('ใบลาออก') }} - {{ $form->form_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('resignation-form.index') }}">{{ __('ใบลาออก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <div class="anupol-doc row" id="document-print">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('resignation-form.show', encrypt($form->id)) }}" class="avtar avtar-s btn-link-secondary"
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

        <div class="col-sm-12">
            @include('partials.print-company-letterhead-settings', [
                'letterheadLogoMaxHeight' => '92px',
                'letterheadCertMaxHeight' => '52px',
            ])

            <style>
                @media print {
                    html, body {
                        width: 100%;
                        height: auto;
                        margin: 0 !important;
                        padding: 0 !important;
                        background: #fff !important;
                    }
                    .no-print,
                    .action { display: none !important; }
                    #document-print,
                    #document-print .row,
                    #document-print .col-sm-12 {
                        margin: 0 !important;
                        padding: 0 !important;
                        width: 100% !important;
                        max-width: 100% !important;
                    }
                    #document-print .resignation-print-sheet {
                        min-height: 0;
                        display: flex;
                        flex-direction: column;
                    }
                    #document-print .resignation-print-sheet > .card-body {
                        flex: 1 1 auto;
                        display: flex;
                        flex-direction: column;
                        padding: 0 !important;
                    }
                    #document-print .resignation-print-sheet .resignation-doc {
                        flex: 1 1 auto;
                        display: flex;
                        flex-direction: column;
                    }
                    .card {
                        border: none !important;
                        box-shadow: none !important;
                        margin: 0 !important;
                    }
                    .card-body {
                        padding: 0 !important;
                    }
                    #document-print .quotation-letterhead {
                        margin-bottom: 8px !important;
                        padding-bottom: 6px !important;
                    }
                    #document-print .quotation-letterhead .letterhead-logo-cell img {
                        max-height: 88px !important;
                    }
                    #document-print .quotation-letterhead .letterhead-cert-cell img {
                        max-height: 50px !important;
                    }
                    #document-print .quotation-letterhead .letterhead-name-th {
                        font-size: 19.5pt !important;
                        line-height: 1.1 !important;
                        margin-bottom: 0.05rem !important;
                    }
                    #document-print .quotation-letterhead .letterhead-name-en {
                        font-size: 15.5pt !important;
                        line-height: 1.1 !important;
                        margin-bottom: 0.25rem !important;
                    }
                    #document-print .quotation-letterhead .letterhead-address-th,
                    #document-print .quotation-letterhead .letterhead-contact-line,
                    #document-print .quotation-letterhead .letterhead-address-en {
                        font-size: 12pt !important;
                        line-height: 1.1 !important;
                    }
                    #document-print .paper-form {
                        font-size: 13pt !important;
                        line-height: 1.12 !important;
                    }
                    #document-print .resignation-doc {
                        padding: 0 10px !important;
                    }
                    #document-print .rd-title {
                        font-size: 15pt !important;
                        margin-bottom: 10px !important;
                    }
                    #document-print .rd-date-line {
                        margin-bottom: 10px !important;
                    }
                    #document-print .rd-line {
                        margin-bottom: 5px !important;
                    }
                    #document-print .rd-ol {
                        margin-bottom: 8px !important;
                        padding-left: 52px !important;
                    }
                    #document-print .rd-ol li {
                        margin-bottom: 1px !important;
                    }
                    #document-print .rd-close {
                        margin: 8px 0 6px !important;
                        padding-left: 52px !important;
                    }
                    #document-print .rd-sig-block {
                        margin: 8px 0 10px !important;
                    }
                    #document-print .rd-grid {
                        flex: 1 1 auto;
                        margin-top: 8px !important;
                        min-height: 96mm;
                        height: 100%;
                    }
                    #document-print .rd-grid tr {
                        height: 50%;
                    }
                    #document-print .rd-cell {
                        height: 48mm;
                        min-height: 48mm;
                        padding: 8px 10px !important;
                        font-size: 11pt !important;
                        line-height: 1.1 !important;
                        vertical-align: top !important;
                    }
                    #document-print .rd-cell-title {
                        margin-bottom: 4px !important;
                    }
                    #document-print .sig-img {
                        max-height: 32px !important;
                    }
                    #document-print .rd-cell div[style*="margin: 15px"] {
                        margin: 10px 0 8px 0 !important;
                    }
                    #document-print .rd-cell div[style*="margin-top: 25px"],
                    #document-print .rd-cell div[style*="margin-top: 20px"] {
                        margin-top: 14px !important;
                    }
                    #document-print .rd-cell div[style*="margin-bottom: 15px"] {
                        margin-bottom: 8px !important;
                    }
                    #document-print .rd-cell div[style*="margin-bottom: 30px"] {
                        margin-bottom: 12px !important;
                    }
                    #document-print .rd-cell div[style*="margin-bottom: 4px"] {
                        margin-bottom: 4px !important;
                    }
                    #document-print .rd-cell div[style*="visibility: hidden"] {
                        display: none !important;
                    }
                }
            </style>

            <div class="card bg-white resignation-print-sheet">
                <div class="card-body p-4 paper-form">
                    @include('resignation-form.partials.document-body')
                </div>
            </div>
        </div>
    </div>
@endsection
