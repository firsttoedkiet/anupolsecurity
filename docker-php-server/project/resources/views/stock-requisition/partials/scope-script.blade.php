@push('css-page')
<style>
    /* ใบเบิกอุปกรณ์หน้างานไม่คิดเงินพนักงาน */
    .is-site-scope .item-chargeable-cell { display: none; }
</style>
@endpush
@push('script-page')
<script>
    $(function () {
        var $form = $('#requisition-form');
        var except = {{ (int) ($req?->id ?? 0) }};
        var quotaUrl = @json(route('stock-requisition.contract-equipment-summary', ['contractId' => 0]));
        var previewUrl = @json(route('stock-requisition.deduction-preview'));
        var purposeChosen = false, previewTimer = null, previewRun = 0, quotaRun = 0;

        function scope() { return $form.find('[name=requisition_scope]:checked').val() || 'personal'; }

        function applyScope(isUserAction) {
            var site = scope() === 'site';
            $('#site-reference, #payment-card').each(function () { $(this).toggle((this.id === 'site-reference') === site); });
            $form.toggleClass('is-site-scope', site);
            $('#is-payroll-deductible').closest('.form-group').toggle(!site);
            $('#purpose_new_unit').closest('.form-check').toggle(site || $('#purpose_new_unit').is(':checked') && !isUserAction);
            if (isUserAction) {
                if (site && !purposeChosen) { $('#purpose_new_unit').prop('checked', true); }
                if (!site && $('#purpose_new_unit').is(':checked')) { $('#purpose_operational').prop('checked', true); }
                $('#purpose-other-group').toggle($('#purpose_other').is(':checked'));
                $('#warehouse-id').trigger('change');
            }
            loadPreview();
        }

        function loadQuota() {
            var id = $('#site-contract').val(), $box = $('#site-quota'), run = ++quotaRun;
            if (!id) { $box.prop('hidden', true); return; }
            $.getJSON(quotaUrl.replace('/contract/0/', '/contract/' + id + '/'), { except: except }).done(function (data) {
                if (run !== quotaRun) { return; }
                var $body = $box.find('tbody').empty();
                data.items.forEach(function (line) {
                    $('<tr>').append($('<td>').text(line.item_name))
                        .append($('<td class="text-end wh-num">').text(line.contracted_qty + ' ' + line.unit))
                        .append($('<td class="text-end wh-num">').text(line.requisitioned_qty))
                        .append($('<td class="text-end wh-num">').text(line.remaining_qty))
                        .appendTo($body);
                });
                $box.prop('hidden', !data.items.length);
                $('#over-reason-group').prop('hidden', !data.items.length);
            });
        }

        function chargeableTotal() {
            var total = 0;
            $('#items-tbody .item-row').each(function () {
                var $charge = $(this).find('.item-chargeable-cb');
                if ($charge.length && !$charge.is(':checked')) { return; }
                total += (parseInt($(this).find('.qty-input').val()) || 0) * (parseFloat($(this).find('.item-select option:selected').data('selling-price')) || 0);
            });
            return total;
        }

        function loadPreview() {
            clearTimeout(previewTimer);
            var $box = $('#deduction-preview'), total = chargeableTotal(), run = ++previewRun;
            if (scope() === 'site' || $('#payment_cash').is(':checked') || total <= 0) { $box.prop('hidden', true); return; }
            previewTimer = setTimeout(function () {
                $.getJSON(previewUrl, { amount: total, user_id: $('#requester-id').val() || '' }).done(function (response) {
                    if (run !== previewRun) { return; }
                    var $list = $box.find('ul').empty();
                    response.data.rows.forEach(function (row) { $('<li>').text(row.date + '  ' + AnupolMoney.format(row.amount)).appendTo($list); });
                    $box.prop('hidden', false);
                });
            }, 350);
        }

        $form.on('change', '[name=requisition_scope]', function () { applyScope(true); });
        $form.on('change', '[name=purpose]', function () { purposeChosen = true; });
        $form.on('change', '#site-contract', loadQuota);
        $form.on('change', '[name=payment_method], .item-chargeable-cb, #is-payroll-deductible, #requester-id', loadPreview);
        $form.on('input change', '.qty-input, .item-select', loadPreview);
        $(document).on('click', '.remove-row', function () { setTimeout(loadPreview, 0); });
        if ($.fn.select2) { $('#site-contract, #site-quotation').select2({ width: '100%', dropdownParent: $form }); }
        applyScope(false);
        loadQuota();
    });
</script>
@endpush
