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
<script>
    $(document).on('click', '.print', function() {
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div class="row" id="document-print">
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
                    @page {
                        size: A4 portrait;
                        margin: 8mm 10mm;
                    }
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
                        min-height: 277mm;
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
                        font-size: 1.15rem !important;
                        line-height: 1.25 !important;
                        margin-bottom: 0.05rem !important;
                    }
                    #document-print .quotation-letterhead .letterhead-name-en {
                        font-size: 0.92rem !important;
                        line-height: 1.2 !important;
                        margin-bottom: 0.25rem !important;
                    }
                    #document-print .quotation-letterhead .letterhead-address-th,
                    #document-print .quotation-letterhead .letterhead-contact-line,
                    #document-print .quotation-letterhead .letterhead-address-en {
                        font-size: 11px !important;
                        line-height: 1.32 !important;
                    }
                    #document-print .paper-form {
                        font-size: 12px !important;
                        line-height: 1.45 !important;
                    }
                    #document-print .resignation-doc {
                        padding: 0 10px !important;
                    }
                    #document-print .rd-title {
                        font-size: 14px !important;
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
                        min-height: 108mm;
                        height: 100%;
                    }
                    #document-print .rd-grid tr {
                        height: 50%;
                    }
                    #document-print .rd-cell {
                        height: 54mm;
                        min-height: 54mm;
                        padding: 8px 10px !important;
                        font-size: 10px !important;
                        line-height: 1.35 !important;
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
