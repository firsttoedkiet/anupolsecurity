<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('สัญญาว่าจ้างรักษาความปลอดภัย', [], 'thai') }} — {{ $contract->contract_no }}</title>
    @include('marketing.partials.print-style')
    <style>
        body, .paper-form {
            font-family: "Anupol Thai", "DejaVu Sans", sans-serif;
            font-size: 15pt;
            line-height: 0.9;
            color: #000;
        }
        table { font-size: inherit; }
        .fw-bold { font-weight: bold; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .mb-1 { margin-bottom: 2px; }
        .mb-3, .mb-4, .mb-5 { margin-bottom: 8px; }
        .mt-3, .mt-5 { margin-top: 8px; }
        .page-break-before { page-break-before: always; }

        /* dompdf ไม่รองรับ flex จึงจัดคอลัมน์ด้วยตารางแทน */
        .ec-letterhead { display: table; width: 100%; padding-bottom: 6px; margin-bottom: 8px; }
        .ec-letterhead > div { display: table-cell; vertical-align: middle; }
        .ec-letterhead > .col-auto { width: 17%; }
        .ec-letterhead h5, .ec-letterhead h6 { margin: 0; line-height: 1; }
        .ec-letterhead-title { font-size: 19pt; }
        .ec-letterhead-subtitle { font-size: 16pt; }
        .ec-letterhead .letterhead-text-line { font-size: 12pt !important; line-height: 1 !important; margin: 0 !important; }
        .ec-letterhead-logo { max-height: 80px !important; }
        .ec-letterhead-cert { max-height: 48px !important; }
        .d-flex { display: table; width: 100%; }
        .d-flex > div { display: table-cell; width: 50%; vertical-align: top; }

        .c-title { font-size: 18pt; font-weight: bold; text-align: center; margin-bottom: 8px; }
        .c-para, .c-clause { text-indent: 1.2cm; margin-bottom: 3px; }
        .c-clause { margin-top: 6px; }
        .c-list, .c-list-sub, .c-list-note { display: table; width: 100%; margin-bottom: 2px; }
        .c-num, .c-text { display: table-cell; vertical-align: top; }
        .c-list .c-num { width: 1cm; padding-left: 1.2cm; }
        .c-list-sub .c-num { width: 1.2cm; padding-left: 2.2cm; }
        .c-list-note .c-num { width: 1.9cm; padding-left: 1.2cm; }

        .ec-sig-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ec-sig-table td { width: 50%; text-align: center; vertical-align: bottom; padding: 4px 4px 12px; }
        .ec-sig-img { max-height: 48px; max-width: 180px; }
    </style>
</head>
<body>
@php $pdfMode = true; @endphp
<div class="paper-form">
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
