@extends('layouts.app')
@section('page-title')
    {{ __('เอกสาร Payroll') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('เอกสาร Payroll') }}
            </a>
        </li>
    </ul>
@endsection

@push('css-page')
    <link rel="stylesheet" href="{{ asset('assets/css/daterangepicker/daterangepicker.css') }}" />
@endpush

@push('script-page')
    <script src="{{ asset('assets/js/momentjs/moment.min.js') }}"></script>
    <script src="{{ asset('assets/js/daterangepicker/daterangepicker.min.js') }}"></script>
    @verbatim
    <script>
        $(document).on('click', '.export-excel-report', function() {
            var printTableContainer = document.getElementById('document-print-table');
            var clone = printTableContainer.cloneNode(true);
            
            var imgNodes = clone.querySelectorAll('img');
            imgNodes.forEach(function(img) {
                if(img.alt.includes('TMB Logo')) {
                    var fallbackHtml = '<table border="0" cellpadding="0" cellspacing="0" style="height: 35px; border-collapse: collapse; margin: 2px;">' +
                                       '<tr>' +
                                       '<td valign="middle" style="font-size: 26px; font-family: Tahoma; font-weight: bold; color: #dc3545; padding-right: 6px; padding-left: 2px; border: none; background: #ffffff;">TMB</td>' +
                                       '<td valign="middle" style="font-size: 11px; font-family: Tahoma; color: #0000ff; text-align: left; line-height: 1.1; font-weight: bold; border: none; background: #ffffff;">ธนาคารทหารไทย จำกัด (มหาชน)<br>TMB BANK PUBLIC COMPANY LIMITED</td>' +
                                       '</tr>' +
                                       '</table>';
                    var div = document.createElement('div');
                    div.innerHTML = fallbackHtml;
                    img.parentNode.replaceChild(div.firstChild, img);
                }
            });

            var htmlContent = clone.innerHTML;
            var template = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Payroll</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body>{table}</body></html>';
            var html = template.replace('{table}', htmlContent);
            var blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8' });
            var a = document.createElement('a');
            var url = URL.createObjectURL(blob);
            a.href = url;
            a.download = 'Payroll_Report.xls';
            document.body.appendChild(a);
            a.click();
            setTimeout(function() {
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
            }, 0);
        });
        $(document).ready(function() {
            function setDates(start, end) {
                $('input[name="start_date"]').val(moment(start).format("YYYY-MM-DD"));
                $('input[name="end_date"]').val(moment(end).format("YYYY-MM-DD"));
            }
            var initStart = moment().startOf('month');
            var initEnd = moment().endOf('month');
            var inputVal = $('#date_range').val();
            if (inputVal && inputVal.indexOf(' - ') !== -1) {
                var parts = inputVal.split(' - ');
                if (parts.length === 2 && moment(parts[0].trim()).isValid() && moment(parts[1].trim()).isValid()) {
                    initStart = moment(parts[0].trim());
                    initEnd = moment(parts[1].trim());
                }
            }
            $('#date_range').daterangepicker({
                startDate: initStart,
                endDate: initEnd,
                autoApply: true,
                autoUpdateInput: false,
                locale: { cancelLabel: 'Clear' }
            }, function(start, end) {
                $('#date_range').val(start.format('YYYY-MM-DD') + ' - ' + end.format('YYYY-MM-DD'));
                setDates(start, end);
            });
            if (!inputVal || inputVal.trim() === '') {
                $('#date_range').val(initStart.format('YYYY-MM-DD') + ' - ' + initEnd.format('YYYY-MM-DD'));
                setDates(initStart, initEnd);
            }
            $('#period_select').on('change', function() {
                var val = $(this).val();
                if (val) {
                    var parts = val.split('|');
                    if (parts.length === 2) {
                        $('input[name="start_date"]').val(parts[0]);
                        $('input[name="end_date"]').val(parts[1]);
                        $('#date_range').val(parts[0] + ' - ' + parts[1]);
                    }
                }
            });
            $('select[name="report_type"]').on('change', function() {
                var isSalary = $(this).val() === 'salary';
                $('.period-select-group').toggle(isSalary);
            }).trigger('change');
        });
    </script>
    @endverbatim
    @include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <div class="row">
        <div class="col-12">
            <div class="d-print-none card mb-3">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('payroll-report.documents') }}" class="row g-2 align-items-end flex-wrap">
                        <div class="col-auto">
                            <label class="form-label">{{ __('ประเภทรายงาน') }}</label>
                            <select name="report_type" class="form-control form-select">
                                @foreach ($reportTypeOptions ?? [] as $value => $label)
                                    <option value="{{ $value }}" {{ ($reportType ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto period-select-group">
                            <label class="form-label">{{ __('ช่วงเงินเดือน') }}</label>
                            <select id="period_select" class="form-control form-select">
                                <option value="">{{ __('เลือกช่วง') }}</option>
                                @foreach ($periods ?? [] as $p)
                                    <option value="{{ $p->start_date }}|{{ $p->end_date }}"
                                        {{ ($startDate ?? '') == $p->start_date && ($endDate ?? '') == $p->end_date ? 'selected' : '' }}>
                                        {{ $p->label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('วันที่') }}</label>
                            <input type="text" name="date_range" id="date_range" class="form-control"
                                placeholder="{{ __('เลือกช่วงวันที่') }}"
                                value="{{ (!empty($startDate) && !empty($endDate)) ? $startDate . ' - ' . $endDate : '' }}">
                        </div>
                        <input type="hidden" name="start_date" value="{{ $startDate ?? '' }}">
                        <input type="hidden" name="end_date" value="{{ $endDate ?? '' }}">
                        <div class="col-auto">
                            <label class="form-label">{{ __('วันที่มีผล') }}</label>
                            <input type="text" name="effective_date" class="form-control" placeholder="dd/mm/yyyy"
                                value="{{ $effectiveDate ?? date('d/m/Y') }}" maxlength="10">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-search"></i> {{ __('ค้นหา') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if (isset($reportData))
                @if ($reportData['excluded_count'] > 0)
                    <div class="alert alert-warning d-print-none">
                        {{ __('ไม่พบเลขที่บัญชี') }} {{ $reportData['excluded_count'] }} {{ __('รายการ') }}
                        ({{ __('รปภ. / ผู้ใช้') }}) :
                        {{ implode(', ', $reportData['excluded_guards']) }}
                    </div>
                @endif

                @if ($reportData['total_count'] === 0 && $reportData['excluded_count'] === 0)
                    <div class="card">
                        <div class="card-body">
                            <p class="text-muted mb-0">{{ $reportData['report_type'] === 'salary' ? __('ไม่พบข้อมูล Payroll ในช่วงที่เลือก') : __('ไม่พบข้อมูลเงินเบิกในช่วงที่เลือก') }}</p>
                        </div>
                    </div>
                @elseif ($reportData['total_count'] > 0)
                    @if (($reportData['report_type'] ?? '') === 'salary')
                        <p class="small text-muted d-print-none mb-2">
                            {{ __('Payroll report salary lines included') }}:
                            {{ __('Guard payroll short') }} {{ (int) ($reportData['guard_payroll_included_count'] ?? 0) }},
                            {{ __('User payroll short') }} {{ (int) ($reportData['user_payroll_included_count'] ?? 0) }}
                        </p>
                    @endif
                    <div class="anupol-doc row" id="document-print">
                        <div class="col-sm-12">
                            <div class="d-print-none card mb-3 action">
                                <div class="card-body p-3">
                                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                                        <li class="list-inline-item align-bottom me-2">
                                            <a href="{{ route('payroll-report.documents') }}" class="avtar avtar-s btn-link-secondary"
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
                                        <li class="list-inline-item align-bottom me-2">
                                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary export-excel-report"
                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Export Excel') }}">
                                                <i class="ph-duotone ph-file-xls f-22"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-12 p-0" style="overflow-x: auto;">
                            <style>
                                @media print {
                                    .no-print, .action { display: none !important; }
                                    .card { border: none !important; box-shadow: none !important; }
                                    .card-body { padding: 0 !important; }
                                    body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
                                }
                                #document-print-table table { line-height: 1.15; }
                                @media print {
                                    #document-print, #document-print > .col-sm-12 { margin: 0 !important; padding: 0 !important; }
                                    #document-print-table table { max-width: none !important; }
                                    #document-print-table col { width: auto !important; }
                                }
                                /* ขนาด px ในตารางใช้กับไฟล์ Excel ที่ส่งออก จึงแปลงเป็นขนาดเอกสารเฉพาะหน้าจอและตอนพิมพ์ */
                                #document-print-table [style*="font-size: 13px"] { font-size: 14pt !important; }
                                #document-print-table [style*="font-size: 14px"] { font-size: 15pt !important; }
                            </style>

                            <div class="card bg-white" style="border: none;">
                                <div class="card-body p-0" id="document-print-table">
                                    <table style="width: 100%; max-width: 900px; border-collapse: collapse; font-family: 'Tahoma', sans-serif; font-size: 13px;">
                                        <colgroup>
                                            <col width="60" style="width: 60px;">
                                            <col width="260" style="width: 260px;">
                                            <col width="110" style="width: 110px;">
                                            <col width="150" style="width: 150px;">
                                            <col width="120" style="width: 120px;">
                                            <col width="80" style="width: 80px;">
                                            <col width="150" style="width: 150px;">
                                        </colgroup>
                                        <tbody>
                                            <tr style="color: #ffffff; text-align: center; font-weight: bold;">
                                                <td colspan="2" bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; padding: 0;">
                                                    <div style="display: flex; align-items: center; justify-content: flex-start; height: 100%; white-space: nowrap; overflow: hidden; border-right: 1px solid #000000; border-bottom: 1px solid #000000;">
                                                        <img src="{{ ($logoBase64 ?? null) ? 'data:image/png;base64,' . $logoBase64 : asset('storage/upload/images/logo_bank.png') }}" width="150" height="35" style="height: 35px; width: auto; max-width: 100%; object-fit: contain; padding: 4px;" alt="TMB Logo">
                                                    </div>
                                                </td>
                                                <td rowspan="2" bgcolor="#0000ff" style="background-color: #0000ff; border-right: 1px solid #ffffff; border-bottom: 1px solid #ffffff; border-top: 1px solid #000000;">
                                                    เลขที่บัญชีของกิจการ<br>(10 หลัก)
                                                </td>
                                                <td rowspan="2" bgcolor="#0000ff" style="background-color: #0000ff; border-right: 1px solid #ffffff; border-bottom: 1px solid #ffffff; border-top: 1px solid #000000;">
                                                    วันที่มีผล<br>Effective Date<br>[dd/mm/20yy]
                                                </td>
                                                <td colspan="3" rowspan="2" bgcolor="#0000ff" style="background-color: #0000ff; border-top: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #ffffff;">
                                                    &nbsp;
                                                </td>
                                            </tr>
                                            <tr style="color: #ffffff; text-align: center; font-weight: bold;">
                                                <td colspan="2" bgcolor="#0000ff" style="background-color: #0000ff; border-right: 1px solid #ffffff; border-bottom: 1px solid #000000; border-left: 1px solid #000000; padding: 2px;">
                                                    ชื่อกิจการ Company Name (25 ตัวอักษร)
                                                </td>
                                            </tr>
                                            <tr style="font-weight: bold; text-align: center;">
                                                <td colspan="2" bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; padding: 4px; border-left: 1px solid #000000; border-bottom: 1px solid #000000;">
                                                    {{ Str::limit($reportData['company_name'] ?: 'SECURITY ANUPOL INTERGROUP CO., LTD.', 25, '') }}
                                                </td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; border-bottom: 1px solid #000000;">&nbsp;</td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; border-bottom: 1px solid #000000; font-size: 14px;">
                                                    {{ $reportData['company_account'] ?: '6301013787' }}
                                                </td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; border-bottom: 1px solid #000000; font-size: 14px;">
                                                    {{ $reportData['effective_date'] }}
                                                </td>
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; color: #ffffff; border-left: 1px solid #000000; border-bottom: 1px solid #000000; border-right: 1px solid #ffffff; border-top: 1px solid #000000;">
                                                    Total
                                                </td>
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; color: #ffffff; border-top: 1px solid #000000; border-bottom: 1px solid #000000; border-right: 1px solid #000000;">
                                                    SUM
                                                </td>
                                            </tr>
                                            <tr style="color: #ffffff; font-weight: bold; text-align: center;">
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; border-right: 1px solid #ffffff; border-bottom: 1px solid #000000; border-left: 1px solid #000000; padding: 4px;">ลำดับ</td>
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; border-right: 1px solid #ffffff; border-bottom: 1px solid #000000;">ชื่อบัญชี (35 ตัวอักษร)</td>
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; border-right: 1px solid #ffffff; border-bottom: 1px solid #000000;">ธนาคาร</td>
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; border-right: 1px solid #ffffff; border-bottom: 1px solid #000000;">เลขที่บัญชี</td>
                                                <td bgcolor="#ff0000" style="background-color: #ff0000; border-right: 1px solid #000000; border-bottom: 1px solid #000000;">จำนวนเงิน</td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; color: #0000ff; border: 1px solid #000000; border-top: 1px solid #000000; font-size: 14px;">
                                                    {{ $reportData['total_count'] }}
                                                </td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; color: #0000ff; border: 1px solid #000000; border-top: 1px solid #000000; text-align: right; padding-right: 5px; font-size: 14px;">
                                                    {{ number_format($reportData['total_amount'], 2) }}
                                                </td>
                                            </tr>
                                            @php
                                                $rowCount = count($reportData['rows']);
                                                $minRows = 24;
                                                $maxRows = max($rowCount, $minRows);
                                            @endphp
                                            @for ($i = 0; $i < $maxRows; $i++)
                                                @php
                                                    $row = $i < $rowCount ? $reportData['rows'][$i] : null;
                                                    $seqNum = $i + 1;
                                                @endphp
                                            <tr style="text-align: center;">
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; border-left: 1px solid #000000; padding: 2px;">{{ $seqNum }}</td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; text-align: left; padding-left: 5px;">{{ $row ? $row->account_name : '' }}</td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; text-align: left; padding-left: 5px;">{{ $row ? ($row->bank_name ?? '') : '' }}</td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000;">{{ $row ? $row->account_number : '' }}</td>
                                                <td bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #000000; text-align: right; padding-right: 5px;">{{ $row ? number_format($row->amount, 2) : '' }}</td>
                                                <td bgcolor="#c0c0c0" style="background-color: #c0c0c0; border: 1px solid #000000;"></td>
                                                <td bgcolor="#c0c0c0" style="background-color: #c0c0c0; border: 1px solid #000000; border-right: 1px solid #000000;"></td>
                                            </tr>
                                            @endfor
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">{{ __('เอกสาร Payroll') }}</h5>
                        <p class="text-muted">{{ __('เลือกระยะเวลาของเงินเดือนแล้วกดค้นหาเพื่อออกรายงานโอนเงินรูปแบบธนาคาร') }}</p>
                        <p class="text-muted small mb-0">{{ __('Payroll bank report salary includes guard and user payroll note') }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
