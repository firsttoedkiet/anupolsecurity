@extends('layouts.app')
@section('page-title')
    {{ __('Payroll Slip') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('user-payroll.index') }}">{{ __('User payroll accounting') }}</a></li>
        <li class="breadcrumb-item active"><a href="#">{{ __('Payroll Slip') }}</a></li>
    </ul>
@endsection
@php
    $settings = settings();
@endphp
@section('content')
    <div class="row">
        <div id="po-print" class="col-12">
            {{-- สไตล์ต้องอยู่ใน #po-print เพราะสคริปต์พิมพ์ใช้ innerHTML ของบล็อกนี้เท่านั้น --}}
            <style>
                #po-print .payroll-slip-a4,
                #po-print .payroll-slip-a4 * {
                    font-family: 'Sarabun', 'TH Sarabun New', Tahoma, sans-serif !important;
                    letter-spacing: normal !important;
                }
                .payroll-slip-a4 {
                    max-width: 210mm;
                    margin-left: auto;
                    margin-right: auto;
                    font-family: 'Sarabun', sans-serif;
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
                    font-size: 12px;
                }
                .slip-header-info {
                    font-size: 13px;
                    line-height: 1.6;
                }
                .slip-header-info .fw-normal {
                    margin-left: 8px;
                }
                .slip-page-header table { border-collapse: collapse; width: 100%; table-layout: fixed; }
                .slip-page-header td { border: none !important; padding: 0; vertical-align: middle; }
                .slip-page-header .slip-doc-label {
                    width: 32%;
                    font-weight: 700;
                    font-size: 13px !important;
                    line-height: 1.35;
                    white-space: nowrap;
                    padding-right: 10px;
                    overflow: hidden;
                }
                .slip-page-header .slip-company-name {
                    width: 36%;
                    text-align: center;
                    font-weight: 700;
                    font-size: 15px !important;
                    line-height: 1.35;
                    word-break: break-word;
                    padding-left: 6px;
                    padding-right: 6px;
                }
                .slip-page-header .slip-spacer { width: 32%; }
                @media print {
                    @page {
                        size: A4 portrait;
                        margin: 10mm;
                    }
                    html, body {
                        background: #fff !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    #po-print, .payroll-slip-a4 {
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
                    .slip-page-header .slip-doc-label { font-size: 12px !important; }
                    .slip-page-header .slip-company-name { font-size: 14px !important; }
                }
            </style>
            <div class="d-print-none card mb-3">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="#" class="avtar avtar-s btn-link-secondary print" data-bs-toggle="tooltip"
                                data-bs-original-title="Download" title="Print/Download">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card p-0 p-md-3 payroll-slip-a4">
                <div class="card-body p-4">
                    <div class="d-print-none text-center mb-3">
                        @if ($payroll->status == 'Unpaid')
                            <span class="badge bg-danger">{{ __('Unpaid') }}</span>
                        @elseif ($payroll->status == 'Paid')
                            <span class="badge bg-success">{{ __('Paid') }}</span>
                        @else
                            <span class="badge bg-info">{{ $payroll->status }}</span>
                        @endif
                    </div>

                    <div class="slip-page-header mb-4">
                        <div class="table-responsive">
                        <table role="presentation" class="w-100">
                            <tr>
                                <td class="slip-doc-label">ใบแจ้งเงินเดือน (PAY SLIP)</td>
                                <td class="slip-company-name">{{ $settings['company_name'] }}</td>
                                <td class="slip-spacer" aria-hidden="true"></td>
                            </tr>
                        </table>
                        </div>
                    </div>

                    @php
                        $SalaryData = $payroll->SalaryData();
                        $withdrawData = $payroll->getWithdrawDeductions();
                        $acceptTheDebtData = $payroll->getAcceptTheDebtDeductions();
                        $stockRequisitionData = $payroll->getStockRequisitionDeductions();
                        $grossSalary = (float) preg_replace('/[^0-9.]/', '', $SalaryData['total_salary'] ?? '0');
                        $otPay = (float) ($SalaryData['ot_pay'] ?? 0);
                        $totalLateFine = (float) ($SalaryData['total_late_fine'] ?? 0);
                        $ud = $payroll->UserData;
                        $guardDetail = optional($ud)->guards;
                        $deductWithholdingTax = (bool) (optional($ud)->deduct_withholding_tax ?? optional($guardDetail)->deduct_withholding_tax);
                        $deductSocialSecurity = (bool) (optional($ud)->deduct_social_security ?? optional($guardDetail)->deduct_social_security);
                        $taxableBase = max(0, $grossSalary + $otPay - $totalLateFine);
                        $withheldTax = $deductWithholdingTax ? round($taxableBase * (\App\Services\Pnd3Service::WITHHOLDING_RATE / 100), 2) : 0;
                        $socialSecurity = 0;
                        if ($deductSocialSecurity) {
                            $socialSecurityBase = max(0, $grossSalary - $totalLateFine);
                            if ($socialSecurityBase <= 1650) {
                                $socialSecurity = 83;
                            } elseif ($socialSecurityBase >= 17500) {
                                $socialSecurity = 875;
                            } else {
                                $socialSecurity = round($socialSecurityBase * 0.05, 2);
                            }
                        }
                        $slipManualLines = app(\App\Services\GuardPayrollSlipManualLinesService::class);
                        $slipExtraEarnRows = $slipManualLines->extraEarningsFromModel($payroll);
                        $slipExtraDedRows = $slipManualLines->extraDeductionsFromModel($payroll);
                        $slipCompensation = (float) ($payroll->slip_bonus ?? 0);
                        $slipPosition = (float) ($payroll->slip_position_allowance ?? 0);
                        $slipService = (float) ($payroll->slip_welfare ?? 0);
                        $slipExperience = (float) ($payroll->slip_holiday_pay ?? 0);
                        $slipFuel = (float) ($payroll->slip_travel_allowance ?? 0);
                        $slipPhone = (float) ($payroll->slip_night_shift_allowance ?? 0);
                        $slipDiligence = (float) ($payroll->slip_diligence_allowance ?? 0);
                        $slipAbsence = (float) ($payroll->slip_absence_deduction ?? 0);
                        $slipHousing = (float) ($payroll->slip_housing_deduction ?? 0);
                        $slipLoan = (float) ($payroll->slip_loan_deduction ?? 0);
                        $extraEarnTotal = 0.0;
                        foreach ($slipExtraEarnRows as $earnLine) {
                            $extraEarnTotal += (float) ($earnLine['amount'] ?? 0);
                        }
                        $manualDedTotal = $slipManualLines->totalManualDeductions($payroll);
                        $wageMonthTotal = round($grossSalary + $otPay, 2);
                        $sumIncome = round(
                            $wageMonthTotal
                            + $slipCompensation
                            + $slipPosition
                            + $slipService
                            + $slipExperience
                            + $slipFuel
                            + $slipPhone
                            + $slipDiligence
                            + $extraEarnTotal,
                            2
                        );
                        $whtShow = $deductWithholdingTax ? $withheldTax : 0.0;
                        $ssShow = $deductSocialSecurity ? $socialSecurity : 0.0;
                        $sumDed = round(
                            $totalLateFine
                            + (float) $withdrawData['total']
                            + (float) $acceptTheDebtData['total']
                            + (float) $stockRequisitionData['total']
                            + $ssShow
                            + $whtShow
                            + $manualDedTotal,
                            2
                        );
                        $monthYearLabel = $payroll->salary_month
                            ? $payroll->salary_month
                            : \Illuminate\Support\Carbon::parse($payroll->start_date)->format('Y-m');
                        $workUnitDisplay = ($payroll->slip_work_unit !== null && $payroll->slip_work_unit !== '')
                            ? $payroll->slip_work_unit
                            : '—';
                        $payPerHourDisplay = preg_replace('/[^0-9.]/', '', $SalaryData['PayPerHour'] ?? '0');
                        $tenantSettings = \App\Models\GeneralSetting::getForParent((int) $payroll->parent_id);
                        $otRateDisplay = number_format((float) ($tenantSettings['rate_ot'] ?? 0), 2, '.', '');
                        $employeeCode = $guardDetail && $guardDetail->guard_id !== null && $guardDetail->guard_id !== ''
                            ? guardPrefix() . $guardDetail->guard_id
                            : (optional($ud)->id ? (string) optional($ud)->id : '—');
                        $bankName = optional($guardDetail)->bank_name ?? '—';
                        $bankAccount = optional($guardDetail)->bank_account_number
                            ?? optional($ud)->bank_account_number
                            ?? '—';
                        $rateUnit = userPayrollRateUnit(optional($ud)->type ?? null);
                        $slipEmptyAmt = '-';
                        $slipAmtEarn = static function (float $v) use ($slipEmptyAmt): string {
                            return abs($v) < 0.00001 ? $slipEmptyAmt : number_format($v, 2);
                        };
                        $slipAmtDed = static function (float $v) use ($slipEmptyAmt): string {
                            return abs($v) < 0.00001 ? $slipEmptyAmt : number_format($v, 2);
                        };

                        $incomes = [
                            ['label' => 'เงินเดือนค่าจ้าง', 'amount' => $grossSalary <= 0 ? $slipEmptyAmt : number_format($grossSalary, 2)],
                            ['label' => 'ค่าล่วงเวลา OT', 'amount' => $otPay <= 0 ? $slipEmptyAmt : number_format($otPay, 2)],
                            ['label' => 'รวมค่าจ้าง/เดือน', 'amount' => $wageMonthTotal <= 0 ? $slipEmptyAmt : number_format($wageMonthTotal, 2)],
                            ['label' => 'ค่าตอบแทน', 'amount' => $slipAmtEarn($slipCompensation)],
                            ['label' => 'ค่าตำแหน่ง', 'amount' => $slipAmtEarn($slipPosition)],
                            ['label' => 'ค่าบริการ', 'amount' => $slipAmtEarn($slipService)],
                            ['label' => 'ค่าประสบการณ์', 'amount' => $slipAmtEarn($slipExperience)],
                            ['label' => 'ค่าน้ำมัน', 'amount' => $slipAmtEarn($slipFuel)],
                            ['label' => 'ค่าโทรศัพท์', 'amount' => $slipAmtEarn($slipPhone)],
                            ['label' => 'เบี้ยขยัน', 'amount' => $slipAmtEarn($slipDiligence)],
                        ];
                        foreach ($slipExtraEarnRows as $earnLine) {
                            $earnLabel = trim((string) ($earnLine['label'] ?? ''));
                            $earnAmt = (float) ($earnLine['amount'] ?? 0);
                            if ($earnLabel !== '' || $earnAmt > 0) {
                                $incomes[] = [
                                    'label' => $earnLabel !== '' ? $earnLine['label'] : 'รายได้อื่น',
                                    'amount' => $earnAmt <= 0 ? $slipEmptyAmt : number_format($earnAmt, 2),
                                ];
                            }
                        }
                        $incomes[] = [
                            'label' => 'รวมรับทั้งสิ้น',
                            'amount' => abs($sumIncome) < 0.00001 ? $slipEmptyAmt : number_format($sumIncome, 2),
                        ];

                        $deductions = [];
                        $deductions[] = ['label' => 'ภาษี ณ ที่จ่าย', 'amount' => $slipAmtDed($whtShow)];
                        $deductions[] = ['label' => 'ประกันสังคม 5%', 'amount' => $slipAmtDed($ssShow)];
                        $deductions[] = ['label' => 'หักมาทำงานสาย', 'amount' => $totalLateFine <= 0 ? $slipEmptyAmt : number_format($totalLateFine, 2)];
                        $deductions[] = ['label' => 'หักขาดงาน', 'amount' => $slipAmtDed($slipAbsence)];

                        $withdrawLabel = 'หักเงินเบิกล่วงหน้า';
                        if ($withdrawData['items']->isNotEmpty()) {
                            $withdrawLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
                            foreach ($withdrawData['items'] as $wd) {
                                $withdrawLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">' . dateFormat($wd->withdraw_date) . '</span><span style="float: right;" class="text-nowrap">' . number_format($wd->amount, 2) . '</span></div>';
                            }
                            $withdrawLabel .= '</div>';
                        }
                        $deductions[] = ['label' => $withdrawLabel, 'amount' => (float) $withdrawData['total'] <= 0 ? $slipEmptyAmt : number_format((float) $withdrawData['total'], 2)];

                        $deductions[] = ['label' => 'หักเงินเบิกค่าบ้านพัก', 'amount' => $slipAmtDed($slipHousing)];
                        $deductions[] = ['label' => 'หักเงินกู้', 'amount' => $slipAmtDed($slipLoan)];

                        $acceptDebtLabel = 'รับสภาพหนี้ (หักจากเงินเดือน)';
                        if ($acceptTheDebtData['items']->isNotEmpty()) {
                            $acceptDebtLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
                            foreach ($acceptTheDebtData['items'] as $item) {
                                $acceptDebtLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">' . ($item->acceptTheDebt->document_no ? e($item->acceptTheDebt->document_no).' - ' : '') . dateFormat($item->installment_date) . '</span><span style="float: right;" class="text-nowrap">' . number_format($item->amount, 2) . '</span></div>';
                            }
                            $acceptDebtLabel .= '</div>';
                        }
                        $deductions[] = ['label' => $acceptDebtLabel, 'amount' => (float) $acceptTheDebtData['total'] <= 0 ? $slipEmptyAmt : number_format((float) $acceptTheDebtData['total'], 2)];

                        $stockReqLabel = 'ใบเบิก (หักจากเงินเดือน)';
                        if ($stockRequisitionData['items']->isNotEmpty()) {
                            $stockReqLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
                            foreach ($stockRequisitionData['items'] as $sr) {
                                $stockReqLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">' . ($sr->requisition_no ? e($sr->requisition_no).' - ' : '') . dateFormat($sr->disbursed_at) . '</span><span style="float: right;" class="text-nowrap">' . number_format($sr->payroll_period_deduction ?? $sr->total_amount, 2) . '</span></div>';
                            }
                            $stockReqLabel .= '</div>';
                        }
                        $deductions[] = ['label' => $stockReqLabel, 'amount' => (float) $stockRequisitionData['total'] <= 0 ? $slipEmptyAmt : number_format((float) $stockRequisitionData['total'], 2)];

                        foreach ($slipExtraDedRows as $dedLine) {
                            $dedLabel = trim((string) ($dedLine['label'] ?? ''));
                            $dedAmt = (float) ($dedLine['amount'] ?? 0);
                            if ($dedLabel !== '' || $dedAmt > 0) {
                                $deductions[] = [
                                    'label' => $dedLabel !== '' ? $dedLine['label'] : 'รายการหักอื่น',
                                    'amount' => $dedAmt <= 0 ? $slipEmptyAmt : number_format($dedAmt, 2),
                                ];
                            }
                        }

                        $maxRows = max(count($incomes), count($deductions), 6);
                    @endphp

                    <div class="row mb-3 slip-header-info fw-bold">
                        <div class="col-12 d-flex justify-content-between">
                            <div style="flex: 1.5; white-space: nowrap;">ประจำงวดวันที่ : <span class="fw-normal">{{ dateFormat($payroll->start_date) }} – {{ dateFormat($payroll->end_date) }}</span></div>
                            <div style="flex: 0.8; text-align: center; white-space: nowrap;">เดือน/ปี : <span class="fw-normal">{{ $monthYearLabel }}</span></div>
                            <div style="flex: 1.2; text-align: right; white-space: nowrap;">วันที่จ่าย/Date : <span class="fw-normal">{{ $payroll->payment_date ? dateFormat($payroll->payment_date) : '—' }}</span></div>
                        </div>
                        <div class="col-12 d-flex justify-content-between">
                            <div style="flex: 2;">ชื่อ-นามสกุล : <span class="fw-normal">{{ optional($payroll->UserData)->name }}</span></div>
                            <div style="flex: 1; text-align: right;">ตำแหน่ง : <span class="fw-normal">{{ optional($ud)->type ?? '—' }}</span></div>
                        </div>
                        <div class="col-12 d-flex justify-content-between">
                            <div style="flex: 2;">ประจำหน่วยงาน : <span class="fw-normal">{{ $workUnitDisplay }}</span></div>
                            <div style="flex: 1; text-align: right;">ค่าแรง : <span class="fw-normal">{{ $payPerHourDisplay }} {{ $rateUnit }}</span></div>
                        </div>
                        <div class="col-12 d-flex justify-content-between">
                            <div style="flex: 2;">รหัสพนักงาน : <span class="fw-normal">{{ $employeeCode }}</span></div>
                            <div style="flex: 1; text-align: right;">โอที : <span class="fw-normal">{{ $otRateDisplay }} {{ $rateUnit }}</span></div>
                        </div>
                        <div class="col-12 mt-1">
                            <div>ธนาคาร <span class="fw-normal mx-3">{{ $bankName }}</span> บัญชีเลขที่ <span class="fw-normal mx-3">{{ $bankAccount }}</span></div>
                        </div>
                    </div>

                    <div class="table-responsive">
                    <table class="slip-table" style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th style="width: 28%;">รายได้<br>(Income)</th>
                                <th style="width: 12%;">จำนวนเงิน</th>
                                <th colspan="2" style="width: 38%;">รายการหัก (Deduction)</th>
                                <th colspan="2" style="width: 22%;">รวมรายได้ (Income)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @for($i = 0; $i < $maxRows; $i++)
                                <tr>
                                    <td>{!! $incomes[$i]['label'] ?? '&nbsp;' !!}</td>
                                    <td class="text-end">{!! $incomes[$i]['amount'] ?? '&nbsp;' !!}</td>
                                    <td>{!! $deductions[$i]['label'] ?? '&nbsp;' !!}</td>
                                    <td class="text-end" style="width: 11%;">{!! $deductions[$i]['amount'] ?? '&nbsp;' !!}</td>

                                    @if($i === 0)
                                        <td class="px-2">รวมเงินได้</td>
                                        <td class="text-end px-2" style="width: 10%;">{{ abs($sumIncome) < 0.00001 ? $slipEmptyAmt : number_format($sumIncome, 2) }}</td>
                                    @elseif($i === 1)
                                        <td class="px-2">รวมเงินหัก</td>
                                        <td class="text-end px-2">{{ abs($sumDed) < 0.00001 ? $slipEmptyAmt : number_format($sumDed, 2) }}</td>
                                    @elseif($i === 2)
                                        <td colspan="2" rowspan="{{ $maxRows - 2 }}" class="p-2 align-bottom">
                                            <div class="w-100 pb-1">
                                                <div class="fw-bold mb-1">เงินได้สุทธิ</div>
                                                <div class="d-flex justify-content-between align-items-end">
                                                    <div class="fw-normal">(Net Income)</div>
                                                    <div class="fw-bold fs-6">{{ number_format((float) $payroll->salary, 2) }}</div>
                                                </div>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endfor
                            <tr>
                                <td class="fw-bold">รวมรายได้</td>
                                <td class="text-end fw-bold">{{ abs($sumIncome) < 0.00001 ? $slipEmptyAmt : number_format($sumIncome, 2) }}</td>
                                <td class="fw-bold">รวมรายการหัก</td>
                                <td class="text-end fw-bold">{{ abs($sumDed) < 0.00001 ? $slipEmptyAmt : number_format($sumDed, 2) }}</td>
                                <td colspan="2" rowspan="3" class="align-bottom p-3">
                                    <div class="d-flex align-items-end mb-4 pb-1">
                                        <span style="white-space:nowrap;">ลงชื่อผู้รับเงิน/Sing</span>
                                        <div style="flex-grow: 1; border-bottom: 1px dotted #000; margin-left: 5px;"></div>
                                    </div>
                                    <div class="d-flex align-items-end mb-2">
                                        <span style="white-space:nowrap;">วันที่/Date</span>
                                        <div style="flex-grow: 1; border-bottom: 1px dotted #000; margin-left: 5px;"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>เงินได้สะสม</td>
                                <td class="text-end">{{ ($payroll->slip_ytd_income === null || $payroll->slip_ytd_income === '' || abs((float) $payroll->slip_ytd_income) < 0.00001) ? $slipEmptyAmt : number_format((float) $payroll->slip_ytd_income, 2) }}</td>
                                <td>ประกันสังคมสะสม</td>
                                <td class="text-end">{{ ($payroll->slip_ytd_social_security === null || $payroll->slip_ytd_social_security === '' || abs((float) $payroll->slip_ytd_social_security) < 0.00001) ? $slipEmptyAmt : number_format((float) $payroll->slip_ytd_social_security, 2) }}</td>
                            </tr>
                            <tr>
                                <td>ภาษีสะสม</td>
                                <td class="text-end">{{ ($payroll->slip_ytd_tax === null || $payroll->slip_ytd_tax === '' || abs((float) $payroll->slip_ytd_tax) < 0.00001) ? $slipEmptyAmt : number_format((float) $payroll->slip_ytd_tax, 2) }}</td>
                                <td>กองทุนสำรองเลี้ยงชีพสะสม</td>
                                <td class="text-end">{{ ($payroll->slip_ytd_provident_fund === null || $payroll->slip_ytd_provident_fund === '' || abs((float) $payroll->slip_ytd_provident_fund) < 0.00001) ? $slipEmptyAmt : number_format((float) $payroll->slip_ytd_provident_fund, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    </div>

                    <div class="mt-2 fw-bold" style="font-size: 14px;">
                        ตรวจสอบค่าแรง เงินเบิก เพื่อความถูกต้อง หากผิดพลาดโทร {{ $settings['company_phone'] ?? '043-042608' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.print', function() {
            var printContents = document.getElementById('po-print').outerHTML;
            var originalContents = document.body.innerHTML;

            $('.action').addClass('d-none');

            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;

            setTimeout(function() {
                window.location.reload();
            }, 500);
        });
    </script>
@endpush
