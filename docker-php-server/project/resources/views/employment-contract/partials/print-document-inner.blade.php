@php
    $publicPrint = !empty($publicPrint ?? false);
@endphp
<div class="row" id="document-print">
    <div class="col-sm-12">
        <div class="d-print-none card mb-3 action">
            <div class="card-body p-3">
                <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                    @unless($publicPrint)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('security-employment-contract.show', encrypt($contract->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                    @endunless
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
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap');

            @page {
                size: A4;
                margin: 0.5in !important;
            }
            body, html {
                background-color: #f4f5f7;
            }
            .paper-form {
                font-family: "Sarabun", "TH SarabunPSK", sans-serif;
                color: #000;
                line-height: 1.5;
                font-size: 12pt;
            }
            .paper-form b, .paper-form strong, .fw-bold {
                font-weight: 700;
            }
            .paper-form .ec-letterhead-title {
                font-size: 1.15em;
                line-height: 1.25;
            }
            .paper-form .ec-letterhead-subtitle {
                font-size: 0.95em;
                letter-spacing: 0.015em;
                line-height: 1.2;
            }
            .paper-form .ec-letterhead-address {
                font-size: 0.95em;
                line-height: 1.35;
            }
            .paper-form .ec-letterhead-logo {
                max-height: 115px !important;
                width: auto;
            }
            .paper-form .ec-letterhead-cert {
                max-height: 58px !important;
                width: auto;
            }
            .paper-form table {
                font-size: inherit;
            }

            .c-title {
                font-size: 14pt;
                font-weight: bold;
                text-align: center;
                margin-bottom: 0.8rem;
                line-height: 1.25;
            }
            .paper-form .ec-preamble-meta {
                width: 100%;
            }
            .paper-form .ec-preamble-meta-right {
                max-width: 62%;
                min-width: 0;
                word-break: break-word;
            }
            .c-para {
                text-align: justify;
                text-indent: 1.5cm;
                margin-bottom: 0.3rem;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .c-clause {
                text-align: justify;
                text-indent: 1.5cm;
                margin-bottom: 0.3rem;
                margin-top: 0.6rem;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .c-list {
                display: block;
                text-align: justify;
                text-indent: 2.5cm;
                margin-bottom: 0.25rem;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .c-list-sub {
                display: block;
                text-align: justify;
                text-indent: 3.5cm;
                margin-bottom: 0.25rem;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .c-list-note {
                display: block;
                text-align: justify;
                text-indent: 2.5cm;
                margin-bottom: 0.25rem;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .c-list .c-num, .c-list-sub .c-num, .c-list-note .c-num {
                display: inline;
                margin-right: 0.2cm;
            }
            .c-list .c-text, .c-list-sub .c-text, .c-list-note .c-text {
                display: inline;
            }

            .contract-verbatim {
                width: 100%;
            }

            .page-break-before { page-break-before: always; }
            .text-justify { text-align: justify; }

            @media print {
                body, html {
                    background-color: #fff !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }
                .pc-container, .pc-content, #document-print, .row {
                    padding: 0 !important;
                    margin: 0 !important;
                }
                .card {
                    border: none !important;
                    box-shadow: none !important;
                    margin: 0 !important;
                }
                .card-body.p-5 {
                    padding: 0 !important;
                }
            }
        </style>

        <div class="card bg-white mt-0 mb-0">
            <div class="card-body p-5 paper-form">

                @include('employment-contract.partials.company-letterhead')

                @include('employment-contract.partials.preamble')
                @include('employment-contract.partials.article-1')

                <div class="contract-verbatim mt-3">
                    @include('employment-contract.partials.verbatim-clauses_formatted')
                </div>

                @include('employment-contract.partials.signatures')

                @include('employment-contract.partials.verbatim-annex')

            </div>
        </div>
    </div>
</div>
