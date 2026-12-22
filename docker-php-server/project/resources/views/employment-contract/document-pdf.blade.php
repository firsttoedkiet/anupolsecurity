<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }} — {{ $contract->contract_no }}</title>
    @include('marketing.partials.print-style')
    <style>
        body, html {
            font-family: "DejaVu Sans", sans-serif;
            background-color: #fff;
            margin: 0;
            padding: 0;
            font-size: 11px;
            color: #000;
            line-height: 1.45;
        }
        .paper-form {
            font-family: "DejaVu Sans", sans-serif;
            color: #000;
            line-height: 1.5;
            font-size: 11px;
        }
        .paper-form b, .paper-form strong, .fw-bold { font-weight: 700; }
        .paper-form .ec-letterhead-title { font-size: 1.05em; line-height: 1.2; }
        .paper-form .ec-letterhead-subtitle { font-size: 0.9em; letter-spacing: 0.015em; line-height: 1.15; }
        .paper-form .ec-letterhead-address { font-size: 0.9em; line-height: 1.3; }
        .paper-form .ec-letterhead-logo { max-height: 90px !important; width: auto; }
        .paper-form .ec-letterhead-cert { max-height: 48px !important; width: auto; }
        .paper-form table { font-size: inherit; }
        .c-title {
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 0.6rem;
            line-height: 1.2;
        }
        .c-para {
            text-align: justify;
            text-indent: 1.2cm;
            margin-bottom: 0.25rem;
            page-break-inside: avoid;
        }
        .c-clause {
            text-align: justify;
            text-indent: 1.2cm;
            margin-bottom: 0.25rem;
            margin-top: 0.45rem;
            page-break-inside: avoid;
        }
        .c-list {
            display: block;
            text-align: justify;
            text-indent: 2cm;
            margin-bottom: 0.2rem;
            page-break-inside: avoid;
        }
        .c-list-sub {
            display: block;
            text-align: justify;
            text-indent: 2.8cm;
            margin-bottom: 0.2rem;
            page-break-inside: avoid;
        }
        .c-list-note {
            display: block;
            text-align: justify;
            text-indent: 2cm;
            margin-bottom: 0.2rem;
            page-break-inside: avoid;
        }
        .contract-verbatim { width: 100%; }
        .page-break-before { page-break-before: always; }
        .text-justify { text-align: justify; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .row > [class*="col-"] { display: table-cell; vertical-align: top; padding: 4px; width: 50%; }
        .text-center { text-align: center; }
        .mb-3 { margin-bottom: 0.5rem; }
        .mb-5 { margin-bottom: 0.75rem; }
        .mt-2 { margin-top: 0.35rem; }
        .mt-3 { margin-top: 0.5rem; }
        .mt-5 { margin-top: 0.75rem; }
        .pt-3 { padding-top: 0.35rem; }
        .pb-3 { padding-bottom: 0.35rem; }
        .pb-4 { padding-bottom: 0.5rem; }
        .mb-4 { margin-bottom: 0.6rem; }
        .mw-100 { max-width: 100%; }
        .ec-sig-img { max-height: 56px; max-width: 180px; display: block; margin: 0 auto 4px; }
    </style>
</head>
<body>
@php $pdfMode = true; @endphp
<div class="paper-form" style="padding: 10px;">
    @include('employment-contract.partials.company-letterhead')

    @include('employment-contract.partials.preamble')
    @include('employment-contract.partials.article-1')

    <div class="contract-verbatim mt-3">
        @include('employment-contract.partials.verbatim-clauses_formatted')
    </div>

    @include('employment-contract.partials.signatures')

    @include('employment-contract.partials.verbatim-annex')
</div>
</body>
</html>
