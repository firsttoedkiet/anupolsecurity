<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('หนังสือสัญญาจ้างพนักงาน') }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #000; line-height: 1.5; margin: 10px; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .row > [class*="col-"] { display: table-cell; vertical-align: top; padding: 6px; width: 50%; }
        .d-flex { display: block; }
        .paper-form { font-size: 11px; line-height: 1.55; }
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
