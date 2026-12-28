@php
    // PDF สร้างผ่าน ThaiPdfService ซึ่งลงทะเบียนฟอนต์ "Anupol Thai" ให้แล้ว ส่วนหน้าเว็บโหลดฟอนต์เอง
    $isPdf = !empty($isPdf);
    $printFont = ($isPdf ? '"Anupol Thai"' : '"Angsana New", "AngsanaUPC", "Sarabun"') . ', "DejaVu Sans", sans-serif';
@endphp
<style>
    @if (!$isPdf && file_exists(public_path('fonts/angsa.ttf')))
    @font-face {
        font-family: "Sarabun", "Angsana New";
        font-style: normal;
        font-weight: 400;
        src: url("{{ asset('fonts/angsa.ttf') }}") format("truetype");
    }

    @font-face {
        font-family: "Sarabun", "Angsana New";
        font-style: normal;
        font-weight: 700;
        src: url("{{ asset('fonts/angsa.ttf') }}") format("truetype");
    }
    @endif

    @page {
        size: A4{{ empty($landscape) ? '' : ' landscape' }};
        margin: 14mm;
    }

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
