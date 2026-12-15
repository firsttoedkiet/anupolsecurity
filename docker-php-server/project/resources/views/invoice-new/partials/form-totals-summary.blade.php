@php
    $invVatRatePct = number_format((float) config('vat.rate', 0.07) * 100, 0);
@endphp

<div class="card" id="invoice-new-totals-card">
    <div class="card-header">
        <h5 class="mb-0">{{ __('สรุปยอดรวม') }}</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('รายการ') }}</th>
                                <th class="text-end" style="width: 140px;">{{ __('จำนวนเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody id="inv-new-totals-lines"></tbody>
                    </table>
                </div>
                <p class="text-muted small mb-0 mt-2 d-none" id="inv-new-totals-empty">{{ __('ยังไม่มีรายการ — กรอก Qty และ Unit Price เพื่อดูยอดรวม') }}</p>
            </div>
            <div class="col-lg-5">
                <table class="table table-sm table-borderless ms-lg-auto mb-0" style="max-width: 420px;">
                    <tbody>
                        <tr>
                            <td class="text-end pe-3">{{ __('รวม SUB TOTAL') }}</td>
                            <td class="text-end fw-medium text-nowrap" id="inv-new-subtotal">0.00</td>
                        </tr>
                        <tr id="inv-new-vat-row">
                            <td class="text-end pe-3">{{ __('ภาษีมูลค่าเพิ่ม VAT') }} ({{ $invVatRatePct }}%)</td>
                            <td class="text-end fw-medium text-nowrap" id="inv-new-vat-amt">0.00</td>
                        </tr>
                        <tr class="border-top">
                            <td class="text-end pe-3 fw-bold">{{ __('จำนวนเงินทั้งสิ้น TOTAL AMOUNT') }}</td>
                            <td class="text-end fw-bold fs-5 text-primary text-nowrap" id="inv-new-grand-total">0.00</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@once
@push('script-page')
<script>
(function () {
    window.invoiceNewVatRate = {{ (float) config('vat.rate', 0.07) }};

    function invoiceNewFmtAmount(n) {
        return (Math.round(n * 100) / 100).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function invoiceNewParseAmount(val) {
        return parseFloat(String(val || '').replace(/,/g, '')) || 0;
    }

    function invoiceNewRowAmount($row, amountSelector, qtySelector, priceSelector) {
        var amt = invoiceNewParseAmount($row.find(amountSelector).val());
        if (amt !== 0) {
            return amt;
        }
        var qty = parseFloat($row.find(qtySelector).val()) || 0;
        var price = parseFloat($row.find(priceSelector).val()) || 0;
        return qty * price;
    }

    window.invoiceNewRecalcTotals = function invoiceNewRecalcTotals() {
        var $tbody = $('#inv-new-totals-lines');
        if (!$tbody.length) {
            return;
        }

        $tbody.empty();
        var incomeTotal = 0;
        var deductTotal = 0;
        var lineCount = 0;

        $('.invoice-group.normal-group:not(.normal-group-tpl)').each(function () {
            $(this).find('.child-row').each(function () {
                var $row = $(this);
                var desc = ($row.find('.child-desc').val() || '').trim();
                if (!desc) {
                    desc = ($row.find('.child-guard-type-select option:selected').text() || '').trim();
                }
                if (!desc || desc === '—') {
                    desc = '{{ __("รายการ") }} ' + (lineCount + 1);
                }
                var amt = invoiceNewRowAmount($row, '.child-amount', '.child-qty', '.child-price');
                incomeTotal += amt;
                lineCount++;
                $tbody.append(
                    '<tr><td class="text-start">' + $('<div>').text(desc).html() + '</td>' +
                    '<td class="text-end text-nowrap">' + invoiceNewFmtAmount(amt) + '</td></tr>'
                );
            });
        });

        $('.invoice-group.deduction-group:not(.deduction-group-tpl)').each(function () {
            var groupDesc = ($(this).find('[data-group-field="description"]').val() || '').trim();
            $(this).find('.child-row').each(function () {
                var $row = $(this);
                var desc = groupDesc || '{{ __("รายการหัก") }}';
                var amt = invoiceNewRowAmount($row, '.deduction-amount', '.deduction-qty', '.deduction-price');
                deductTotal += amt;
                lineCount++;
                $tbody.append(
                    '<tr class="table-warning"><td class="text-start">' + $('<div>').text(desc).html() + ' ({{ __("หัก") }})</td>' +
                    '<td class="text-end text-nowrap">-' + invoiceNewFmtAmount(amt) + '</td></tr>'
                );
            });
        });

        var subTotal = Math.round((incomeTotal - deductTotal) * 100) / 100;
        var vatOn = $('#inv_vat_yes').is(':checked');
        var vat = vatOn ? Math.round(subTotal * window.invoiceNewVatRate * 100) / 100 : 0;
        var grand = Math.round((subTotal + vat) * 100) / 100;

        $('#inv-new-subtotal').text(invoiceNewFmtAmount(subTotal));
        $('#inv-new-vat-amt').text(invoiceNewFmtAmount(vat));
        $('#inv-new-grand-total').text(invoiceNewFmtAmount(grand));
        $('#inv-new-vat-row').toggleClass('d-none', !vatOn);
        $('#inv-new-totals-empty').toggleClass('d-none', lineCount > 0);
        $tbody.closest('.table-responsive').toggleClass('d-none', lineCount === 0);
    };

    $(document).on('input change', '.child-qty, .child-price, .deduction-qty, .deduction-price, .child-desc', function () {
        setTimeout(window.invoiceNewRecalcTotals, 0);
    });
    $(document).on('change', '.child-guard-type-select', function () {
        setTimeout(window.invoiceNewRecalcTotals, 0);
    });
    $(document).on('change', 'input[name="vat_included"]', window.invoiceNewRecalcTotals);
    $(document).on('input', '[data-group-field="description"]', function () {
        if ($(this).closest('.deduction-group').length) {
            setTimeout(window.invoiceNewRecalcTotals, 0);
        }
    });
    $(document).on('click', '.group-add, .deduction-add, .group-remove, .deduction-remove, .child-add, .child-remove', function () {
        setTimeout(window.invoiceNewRecalcTotals, 0);
    });
    $(function () {
        window.invoiceNewRecalcTotals();
    });
})();
</script>
@endpush
@endonce
