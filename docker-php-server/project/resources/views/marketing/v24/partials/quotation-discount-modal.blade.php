{{-- ข้อ #19: ผู้บริหารให้ส่วนลดหลังอนุมัติ --}}
@php
    $discountBase = round((float) $quotation->total_amount, 2);
    $discountType = old('discount_type', $quotation->resolved_discount_amount > 0 ? $quotation->discount_type : 'percent');
@endphp
<div class="modal fade" id="qtDiscountModal" tabindex="-1" aria-labelledby="qtDiscountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('marketing.workflow.quotation.executive-discount', $quotation->id) }}" class="modal-content" id="qtDiscountForm"
              data-base="{{ $discountBase }}" data-vat="{{ $quotation->vat_included ? config('vat.rate', 0.07) : 0 }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="qtDiscountModalLabel">{{ __('ให้ส่วนลดใบเสนอราคา') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if ($linkedContract)
                    <div class="alert alert-warning small py-2">{{ __('ใบนี้มีสัญญาแล้ว ถ้าสัญญายังเป็นร่างระบบจะปรับยอดให้ แต่ถ้าส่งอนุมัติหรือลงนามแล้วยอดในสัญญาจะไม่เปลี่ยน') }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="qt_discount_type">{{ __('ประเภทส่วนลด') }}</label>
                        <select class="form-control" id="qt_discount_type" name="discount_type">
                            <option value="percent" @selected($discountType === 'percent')>{{ __('เปอร์เซ็นต์ (%)') }}</option>
                            <option value="fixed" @selected($discountType === 'fixed')>{{ __('จำนวนเงิน (บาท)') }}</option>
                            @if ($quotation->resolved_discount_amount > 0)
                                <option value="none" @selected($discountType === 'none')>{{ __('ยกเลิกส่วนลด') }}</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="qt_discount_value">{{ __('ส่วนลด') }}</label>
                        <input type="number" class="form-control text-end" id="qt_discount_value" name="discount_value" min="0.01" step="0.01"
                               value="{{ old('discount_value', (float) $quotation->discount_value ?: '') }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="qt_discount_reason">{{ __('เหตุผล') }} <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="qt_discount_reason" name="discount_reason" rows="2" maxlength="1000" required>{{ old('discount_reason') }}</textarea>
                    </div>
                </div>
                <dl class="row small mt-3 mb-0" aria-live="polite">
                    <dt class="col-7">{{ __('ยอดเดิมก่อนภาษี') }}</dt><dd class="col-5 text-end">{{ number_format($discountBase, 2) }}</dd>
                    <dt class="col-7">{{ __('ส่วนลด') }}</dt><dd class="col-5 text-end" id="qtDiscountAmount">0.00</dd>
                    <dt class="col-7">{{ __('ยอดหลังหักส่วนลด') }}</dt><dd class="col-5 text-end" id="qtDiscountNet">0.00</dd>
                    <dt class="col-7">{{ __('VAT') }}</dt><dd class="col-5 text-end" id="qtDiscountVat">0.00</dd>
                    <dt class="col-7">{{ __('ยอดรวมสุทธิต่อเดือน') }}</dt><dd class="col-5 text-end fw-bold" id="qtDiscountGrand">0.00</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('บันทึกส่วนลด') }}</button>
            </div>
        </form>
    </div>
</div>
@push('script-page')
<script>
    (function () {
        var form = document.getElementById('qtDiscountForm');
        if (!form) return;
        var type = document.getElementById('qt_discount_type');
        var value = document.getElementById('qt_discount_value');
        var base = parseFloat(form.dataset.base) || 0;
        var vatRate = parseFloat(form.dataset.vat) || 0;
        function round(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }
        function show(id, n) { document.getElementById(id).textContent = window.AnupolMoney.format(n); }
        function update() {
            var none = type.value === 'none';
            value.disabled = none;
            value.max = type.value === 'percent' ? 100 : base;
            var entered = none ? 0 : Math.max(0, parseFloat(value.value) || 0);
            var discount = Math.min(base, round(type.value === 'percent' ? base * entered / 100 : entered));
            var net = round(base - discount);
            var vat = round(net * vatRate);
            show('qtDiscountAmount', discount);
            show('qtDiscountNet', net);
            show('qtDiscountVat', vat);
            show('qtDiscountGrand', round(net + vat));
        }
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        document.addEventListener('DOMContentLoaded', update);
    })();
</script>
@endpush
