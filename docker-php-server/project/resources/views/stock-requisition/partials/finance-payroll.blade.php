{{-- WPF-07: ฝ่ายการเงินตรวจและยืนยันยอดหักเงินเดือนหลังคลังจัดส่ง --}}
@php
    $payrollIssued = in_array($req->status, ['disbursed', 'partially_disbursed', 'completed'], true) && $reqBillingType !== 'no_charge' && !$req->isCash();
    $isPayrollChecker = $access->canVerifyPayroll(Auth::user());
@endphp
@if ($payrollIssued && $req->isPayrollVerifiedByFinance())
    <div class="alert alert-{{ $reqPayrollStatus === 'deducted' ? 'success' : 'info' }} py-2 mb-3" id="finance-payroll-result">
        <strong><i class="ti ti-circle-check me-1"></i>{{ __('การเงินตรวจยอดหักเงินเดือนแล้ว') }}</strong>
        <div class="small mt-1">
            {{ __('ผู้ตรวจ') }}: {{ $req->payrollVerifier?->name ?? '-' }}
            · {{ __('วันที่ตรวจ') }}: {{ btDate($req->payroll_notified_at, 'd/m/Y H:i') }}
            · {{ __('รอบเงินเดือน') }}: {{ $req->payroll_period }}
            · {{ __('ยอดหัก') }}: {{ priceFormat($req->chargeableAmount()) }}
            @if ($isPayrollChecker)
                · {{ __('กำไร') }}: {{ priceFormat($req->total_profit_amount) }}
            @endif
        </div>
        @if ($req->awaitsReceiptConfirmation())
            <div class="small mt-1">{{ __('ระบบจะบันทึกหักเงินเดือนเมื่อผู้เบิกยืนยันรับของ') }}</div>
        @endif
    </div>
@elseif ($payrollReview !== null)
    <div class="card border border-warning mb-3" id="finance-payroll-card">
        <div class="card-header py-2">
            <h6 class="mb-0">{{ __('ฝ่ายการเงิน: ตรวจสอบและยืนยันยอดหักเงินเดือน') }}</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('รายการที่คิดเงิน') }}</th>
                            <th class="text-end">{{ __('จำนวนที่จ่ายจริง') }}</th>
                            <th class="text-end">{{ __('ต้นทุนต่อหน่วย') }}</th>
                            <th class="text-end">{{ __('ราคาที่คิดกับพนักงาน') }}</th>
                            <th class="text-end">{{ __('ยอดหัก') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($req->items->filter(fn ($i) => $req->isLineChargeable($i) && $req->issuedQtyFor($i) > 0) as $i)
                            <tr>
                                <td>{{ $i->stockItem?->equipment_code }} {{ $i->stockItem?->name }} @if($i->stockItem?->size)({{ $i->stockItem->size }})@endif</td>
                                <td class="text-end wh-num">
                                    {{ number_format($req->issuedQtyFor($i)) }}
                                    @if ((int) $i->shortage_qty > 0)
                                        <div class="small text-danger">{{ __('ไม่ได้รับ') }} {{ number_format((int) $i->shortage_qty) }}</div>
                                    @endif
                                </td>
                                <td class="text-end wh-num">{{ priceFormat((float) ($i->unit_cost_snapshot ?: ($i->stockItem?->unit_price ?? 0))) }}</td>
                                <td class="text-end wh-num">{{ priceFormat($i->unit_price) }}</td>
                                <td class="text-end wh-num">{{ priceFormat($req->chargeableQtyFor($i) * (float) $i->unit_price) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">{{ __('ยอดรวมหักเงินเดือน') }}</th>
                            <th class="text-end wh-num">{{ priceFormat($payrollReview['amount']) }}</th>
                        </tr>
                        @if ($payrollReview['deducted'] > 0)
                            <tr>
                                <td colspan="4" class="text-end">{{ __('หักไปแล้วในรอบก่อน') }}</td>
                                <td class="text-end wh-num">{{ priceFormat($payrollReview['deducted']) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="4" class="text-end">{{ __('ต้นทุน') }}</td>
                            <td class="text-end wh-num">{{ priceFormat($payrollReview['cost']) }}</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end">{{ __('กำไรโดยประมาณ') }}</td>
                            <td class="text-end wh-num">{{ priceFormat($payrollReview['profit']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <form method="POST" action="{{ route('stock-requisition.confirm-payroll', $req->id) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label" for="payroll_period">{{ __('รอบเงินเดือน') }} <span class="text-danger">*</span></label>
                    <input type="month" name="payroll_period" id="payroll_period" class="form-control @error('payroll_period') is-invalid @enderror"
                        value="{{ old('payroll_period', now()->format('Y-m')) }}" placeholder="YYYY-MM" required>
                    @error('payroll_period')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-sm-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-check me-1"></i>{{ __('ยืนยันผลหักเงินเดือนส่งกลับระบบ') }}
                    </button>
                </div>
            </form>
            <div class="small text-muted mt-2">
                {{ $req->awaitsReceiptConfirmation()
                    ? __('ระบบจะบันทึกหักเงินเดือนเมื่อผู้เบิกยืนยันรับของ')
                    : __('ผู้เบิกยืนยันรับของแล้ว ระบบจะบันทึกหักเงินเดือนทันทีที่คุณยืนยัน') }}
                {{ __('ถ้ารอบเงินเดือนที่เลือกออกไปแล้ว ระบบจะเลื่อนไปรอบถัดไป') }}
            </div>
        </div>
    </div>
@elseif ($payrollIssued && $isPayrollChecker && $req->hasOpenDiscrepancy())
    <div class="alert alert-warning py-2 mb-3">{{ __('ใบเบิกนี้แจ้งของไม่ครบอยู่ การเงินตรวจยอดได้หลังคลังแก้ไขเสร็จ') }}</div>
@endif
