{{-- ใช้ร่วมกันทั้งสลิปรายเดือนและสลิปสรุปเดือน --}}
@include('partials.standard-print-styles')
<style>
    .payroll-slip-a4 {
        max-width: 210mm;
        margin-left: auto;
        margin-right: auto;
        color: #000;
    }
    .slip-table {
        border-collapse: collapse;
        width: 100%;
        margin-bottom: 0;
        border: 1px solid #000;
    }
    .slip-table th, .slip-table td {
        border: 1px solid #000;
        padding: 3px 6px;
        vertical-align: top;
    }
    .slip-table thead th {
        background-color: #e9ecef !important;
        text-align: center;
        font-weight: bold;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        vertical-align: middle;
    }
    .slip-table tbody td {
        font-size: 13pt;
    }
    .slip-header-info {
        font-size: 14pt;
        line-height: 1.23;
    }
    .slip-header-info .fw-normal {
        margin-left: 8px;
    }
    .slip-page-header table { border-collapse: collapse; width: 100%; table-layout: fixed; }
    .slip-page-header td { border: none !important; padding: 0; vertical-align: middle; }
    .slip-page-header .slip-doc-label {
        width: 32%;
        font-weight: 700;
        font-size: 14pt !important;
        line-height: 1.1;
        white-space: nowrap;
        padding-right: 10px;
        overflow: hidden;
    }
    .slip-page-header .slip-company-name {
        width: 36%;
        text-align: center;
        font-weight: 700;
        font-size: 16pt !important;
        line-height: 1.1;
        word-break: break-word;
        padding-left: 6px;
        padding-right: 6px;
    }
    .slip-page-header .slip-spacer { width: 32%; }
    @media print {
        html, body {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .payroll-slip-a4 {
            max-width: none;
            width: 100%;
            margin: 0 auto;
        }
        .payroll-slip-a4 {
            box-shadow: none !important;
            border: none !important;
        }
        .card { border: none !important; box-shadow: none !important; }
        .card-body { padding: 0 !important; }
        .slip-page-header .slip-doc-label { font-size: 13pt !important; }
        .slip-page-header .slip-company-name { font-size: 15pt !important; }
    }
</style>
