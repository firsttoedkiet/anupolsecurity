{{-- Feedback #27: วิธีชำระและตัวอย่างงวดหักเงินเดือน --}}
@php
    $paymentValue = old('payment_method', $req?->payment_method === 'cash' ? 'cash' : 'payroll_deduction');
    $weeklyCap = \App\Support\WarehousePolicySettings::requisitionDeductionWeeklyCap(parentId());
    $monthlyCap = \App\Support\WarehousePolicySettings::requisitionDeductionMonthlyCap(parentId());
@endphp
<div class="card" id="payment-card">
    <div class="card-header"><h5 class="mb-0">{{ __('วิธีชำระค่าอุปกรณ์') }}</h5></div>
    <div class="card-body">
        <div class="form-check mb-2">
            <input type="radio" class="form-check-input" name="payment_method" id="payment_payroll" value="payroll_deduction" @checked($paymentValue !== 'cash')>
            <label class="form-check-label" for="payment_payroll">{{ __('หักเงินเดือน (ไม่เกิน :week บาทต่อสัปดาห์ และ :month บาทต่อเดือน)', ['week' => number_format($weeklyCap, 2), 'month' => number_format($monthlyCap, 2)]) }}</label>
        </div>
        <div class="form-check">
            <input type="radio" class="form-check-input" name="payment_method" id="payment_cash" value="cash" @checked($paymentValue === 'cash')>
            <label class="form-check-label" for="payment_cash">{{ __('ชำระเงินสด') }}</label>
        </div>
        <div class="mt-3" id="deduction-preview" hidden>
            <div class="fw-semibold mb-1">{{ __('ประมาณการงวดหัก') }}</div>
            <ul class="mb-1 ps-3 wh-num"></ul>
            <div class="small text-muted">{{ __('คิดเสมือนเริ่มหักวันนี้ วันจริงนับจากวันที่การเงินยืนยันยอด') }}</div>
        </div>
    </div>
</div>
