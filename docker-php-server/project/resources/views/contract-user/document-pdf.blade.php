<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('หนังสือสัญญาจ้างพนักงาน') }}</title>
    <style>
        body { font-family: "TH Sarabun New", "DejaVu Sans", sans-serif; font-size: 14pt; color: #000; line-height: 0.9; margin: 10px; }
        p { margin: 0 0 6px; }
        h3 { font-size: 18pt; margin: 4px 0 8px; }
        h6 { font-size: 14pt; margin: 6px 0; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .mt-5 { margin-top: 18px; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .row > [class*="col-"] { display: table-cell; vertical-align: top; padding: 6px; width: 50%; }
        .d-flex > div { display: inline-block; margin-right: 24px; }
        /* เนื้อหาที่ผู้ใช้วางในแบบฟอร์มอาจกำหนดฟอนต์ที่ไม่มีใน PDF มาด้วย */
        .paper-form * { font-family: "TH Sarabun New", "DejaVu Sans", sans-serif !important; }
        .paper-form .check-mark { font-family: "DejaVu Sans" !important; font-size: 11px !important; }
    </style>
</head>
<body>
@include('contract-user.partials.contract-print-body', [
    'contractUser' => $contractUser,
    'contractSetting' => $contractSetting ?? null,
    'pdfMode' => true,
    'employeeSignaturePath' => $employeeSignaturePath ?? null,
])
</body>
</html>
