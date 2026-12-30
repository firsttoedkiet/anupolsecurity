@php
    $isPdf = !empty($isPdf);
    $printFont = '"TH Sarabun New", "TH Sarabun PSK", "Sarabun", "DejaVu Sans", sans-serif';
@endphp
@include('partials.standard-print-styles', ['isPdf' => $isPdf, 'paperOrientation' => empty($landscape) ? 'portrait' : 'landscape'])
<style>
    body,
    .paper-form,
    .print-doc {
        font-family: {!! $printFont !!};
        font-size: 16pt;
        color: #000;
        line-height: {{ $isPdf ? 0.9 : 1.35 }};
    }

    .print-table,
    .paper-table {
        width: 100%;
        border-collapse: collapse;
    }

    .print-table th,
    .print-table td,
    .paper-table th,
    .paper-table td {
        border: 1px solid #000;
        padding: 4px 6px;
        vertical-align: top;
    }

    .print-table thead th {
        background-color: #f1f3f5;
        font-weight: bold;
        text-align: center;
    }

    .num-right {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .page-break {
        page-break-before: always;
    }

    .avoid-break {
        page-break-inside: avoid;
    }

    @media print {
        html,
        body {
            font-family: {!! $printFont !!};
            font-size: 16pt;
            color: #000;
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .no-print,
        .d-print-none {
            display: none !important;
        }

        .print-fit {
            width: 100% !important;
        }

        .card {
            border: none !important;
            box-shadow: none !important;
        }

        .num-right {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
    }
</style>
