@php
    $slipEmptyAmt = '-';
    $incomes = $slip['incomes'] ?? [];
    $deductions = $slip['deductions'] ?? [];
    $sumIncome = (float) ($slip['sum_income'] ?? 0);
    $sumDed = (float) ($slip['sum_ded'] ?? 0);
    $netSalary = (float) ($slip['net_salary'] ?? 0);
    $guardDetail = $slip['guard_detail'] ?? null;
    $maxRows = max(count($incomes), count($deductions), 6);
    $isMonthlySummary = ! empty($slip['is_monthly_summary']);
    $isUserSlip = ($slip['slip_variant'] ?? 'guard') === 'user';
    $rateUnit = $slip['rate_unit'] ?? ($isUserSlip ? 'ชม.' : 'วัน');
@endphp

@if (! empty($slip['warnings']))
    <div class="alert alert-warning d-print-none mb-3">
        <ul class="mb-0 ps-3">
            @foreach ($slip['warnings'] as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="d-print-none text-center mb-3">
    @if (($slip['status'] ?? '') == 'Unpaid')
        <span class="badge bg-danger">{{ __('Unpaid') }}</span>
    @elseif (($slip['status'] ?? '') == 'Paid')
        <span class="badge bg-success">{{ __('Paid') }}</span>
    @elseif (! empty($slip['status']))
        <span class="badge bg-info">{{ $slip['status'] }}</span>
    @endif
    @if ($isMonthlySummary)
        <span class="badge bg-primary ms-1">{{ __('payroll.monthly_summary.badge') }}</span>
        @if (! empty($slip['period_mode_label']))
            <span class="badge bg-info ms-1">{{ $slip['period_mode_label'] }}</span>
        @endif
    @endif
</div>

<div class="slip-page-header mb-4">
    <table role="presentation" class="w-100">
        <tr>
            <td class="slip-doc-label">ใบแจ้งเงินเดือน (PAY SLIP)</td>
            <td class="slip-company-name">{{ $settings['company_name'] ?? settings()['company_name'] ?? '' }}</td>
            <td class="slip-spacer" aria-hidden="true"></td>
        </tr>
    </table>
</div>
<style>
    #po-print .payroll-slip-a4,
    #po-print .payroll-slip-a4 * {
        font-family: 'Sarabun', 'TH Sarabun New', Tahoma, sans-serif !important;
        letter-spacing: normal !important;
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
        .slip-page-header .slip-doc-label { font-size: 12px !important; }
        .slip-page-header .slip-company-name { font-size: 14px !important; }
    }
</style>

<div class="row mb-3 slip-header-info fw-bold">
    <div class="col-12 d-flex justify-content-between">
        @if ($isUserSlip)
            <div style="flex: 1.5; white-space: nowrap;">ประจำงวดวันที่ : <span class="fw-normal">{{ dateFormat($slip['period_start']) }} – {{ dateFormat($slip['period_end']) }}</span></div>
            <div style="flex: 0.8; text-align: center; white-space: nowrap;">เดือน/ปี : <span class="fw-normal">{{ $slip['month_year_label'] ?? '—' }}</span></div>
            <div style="flex: 1.2; text-align: right; white-space: nowrap;">วันที่จ่าย/Date : <span class="fw-normal">{{ ! empty($slip['payment_date']) ? dateFormat($slip['payment_date']) : '—' }}</span></div>
        @else
            <div style="flex: 1;">ประจำงวดวันที่ : <span class="fw-normal">{{ dateFormat($slip['period_start']) }} – {{ dateFormat($slip['period_end']) }}</span></div>
            <div style="flex: 1; text-align: center;">เดือน/ปี : <span class="fw-normal">{{ $slip['month_year_label'] ?? '—' }}</span></div>
            <div style="flex: 1; text-align: right;">วันที่จ่าย/Date : <span class="fw-normal">{{ ! empty($slip['payment_date']) ? dateFormat($slip['payment_date']) : '—' }}</span></div>
        @endif
    </div>
    <div class="col-12 d-flex justify-content-between">
        <div style="flex: 2;">ชื่อ-นามสกุล : <span class="fw-normal">{{ $slip['user_name'] ?? '—' }}</span></div>
        <div style="flex: 1; text-align: right;">ตำแหน่ง :
            <span class="fw-normal">
                @if ($isUserSlip)
                    {{ $slip['position_display'] ?? '—' }}
                @else
                    {{ optional(optional($guardDetail)->types)->name ?? '—' }}
                @endif
            </span>
        </div>
    </div>
    <div class="col-12 d-flex justify-content-between">
        <div style="flex: 2;">ประจำหน่วยงาน : <span class="fw-normal">{{ $slip['work_unit_display'] ?? '—' }}</span></div>
        <div style="flex: 1; text-align: right;">ค่าแรง :
            <span class="fw-normal">
                @if ($isUserSlip)
                    {{ $slip['pay_rate_display'] ?? '0' }} {{ $rateUnit }}
                @else
                    {{ $slip['pay_per_day_display'] ?? '0' }} {{ $rateUnit }}
                @endif
            </span>
        </div>
    </div>
    <div class="col-12 d-flex justify-content-between">
        <div style="flex: 2;">รหัสพนักงาน :
            <span class="fw-normal">
                @if ($isUserSlip)
                    {{ $slip['employee_code_display'] ?? '—' }}
                @else
                    {{ $guardDetail && $guardDetail->guard_id !== null && $guardDetail->guard_id !== '' ? guardPrefix() . $guardDetail->guard_id : '—' }}
                @endif
            </span>
        </div>
        <div style="flex: 1; text-align: right;">โอที :
            <span class="fw-normal">
                @if ($isUserSlip)
                    {{ $slip['ot_rate_display'] ?? '0' }} {{ $rateUnit }}
                @else
                    {{ $slip['ot_per_day_display'] ?? '0' }} {{ $rateUnit }}
                @endif
            </span>
        </div>
    </div>
    <div class="col-12 mt-1">
        <div>ธนาคาร <span class="fw-normal mx-3">
            @if ($isUserSlip)
                {{ $slip['bank_name'] ?? '—' }}
            @else
                {{ optional($guardDetail)->bank_name ?? '—' }}
            @endif
        </span> บัญชีเลขที่ <span class="fw-normal mx-3">
            @if ($isUserSlip)
                {{ $slip['bank_account'] ?? '—' }}
            @else
                {{ optional($guardDetail)->bank_account_number ?? '—' }}
            @endif
        </span></div>
    </div>
</div>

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
        @for ($i = 0; $i < $maxRows; $i++)
            <tr>
                <td>{!! $incomes[$i]['label'] ?? '&nbsp;' !!}</td>
                <td class="text-end">{!! $incomes[$i]['amount'] ?? '&nbsp;' !!}</td>
                <td>{!! $deductions[$i]['label'] ?? '&nbsp;' !!}</td>
                <td class="text-end" style="width: 11%;">{!! $deductions[$i]['amount'] ?? '&nbsp;' !!}</td>

                @if ($i === 0)
                    <td class="px-2">รวมเงินได้</td>
                    <td class="text-end px-2" style="width: 10%;">{{ abs($sumIncome) < 0.00001 ? $slipEmptyAmt : number_format($sumIncome, 2) }}</td>
                @elseif ($i === 1)
                    <td class="px-2">รวมเงินหัก</td>
                    <td class="text-end px-2">{{ abs($sumDed) < 0.00001 ? $slipEmptyAmt : number_format($sumDed, 2) }}</td>
                @elseif ($i === 2)
                    <td colspan="2" rowspan="{{ $maxRows - 2 }}" class="p-2 align-bottom">
                        <div class="w-100 pb-1">
                            <div class="fw-bold mb-1">เงินได้สุทธิ</div>
                            <div class="d-flex justify-content-between align-items-end">
                                <div class="fw-normal">(Net Income)</div>
                                <div class="fw-bold fs-6">{{ number_format($netSalary, 2) }}</div>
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
            <td class="text-end">{{ ($slip['ytd_income'] === null || $slip['ytd_income'] === '' || abs((float) $slip['ytd_income']) < 0.00001) ? $slipEmptyAmt : number_format((float) $slip['ytd_income'], 2) }}</td>
            <td>ประกันสังคมสะสม</td>
            <td class="text-end">{{ ($slip['ytd_social_security'] === null || $slip['ytd_social_security'] === '' || abs((float) $slip['ytd_social_security']) < 0.00001) ? $slipEmptyAmt : number_format((float) $slip['ytd_social_security'], 2) }}</td>
        </tr>
        <tr>
            <td>ภาษีสะสม</td>
            <td class="text-end">{{ ($slip['ytd_tax'] === null || $slip['ytd_tax'] === '' || abs((float) $slip['ytd_tax']) < 0.00001) ? $slipEmptyAmt : number_format((float) $slip['ytd_tax'], 2) }}</td>
            <td>กองทุนสำรองเลี้ยงชีพสะสม</td>
            <td class="text-end">{{ ($slip['ytd_provident_fund'] === null || $slip['ytd_provident_fund'] === '' || abs((float) $slip['ytd_provident_fund']) < 0.00001) ? $slipEmptyAmt : number_format((float) $slip['ytd_provident_fund'], 2) }}</td>
        </tr>
    </tbody>
</table>

<div class="mt-2 fw-bold" style="font-size: 14px;">
    ตรวจสอบค่าแรง เงินเบิก เพื่อความถูกต้อง หากผิดพลาดโทร {{ $settings['company_phone'] ?? '043-042608' }}
</div>
