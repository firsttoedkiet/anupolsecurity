@php
    $copyExcludeId = $copyFromExcludeId ?? null;
@endphp
<div class="col-12 border-bottom pb-3 mb-3">
    <label class="form-label" for="invoice_copy_from_select">{{ __('ดึงข้อมูลจากใบวางบิลอื่น') }}</label>
    <select
        id="invoice_copy_from_select"
        class="form-control form-select"
        data-placeholder="{{ __('ค้นหาเลขที่ / ชื่อลูกค้า / เล่มที่…') }}"
        data-exclude-id="{{ $copyExcludeId }}"
    ></select>
    <small class="text-muted d-block mt-1">{{ __('เลือกแล้วระบบจะเติมข้อมูลลูกค้า ไซต์ รายการและวันที่จากใบที่เลือก') }}</small>
</div>

@push('script-page')
<script>
(function () {
    var invCopySearchUrl = {!! json_encode(route('invoice-new.copy-from-search')) !!};
    var invCopyDataUrl = {!! json_encode(route('invoice-new.copy-from-data')) !!};
    var invClientDetailsUrl = {!! json_encode(route('invoice-new.client-details')) !!};
    var invCopyConfirmMsg = {!! json_encode(__('แทนที่ข้อมูลในฟอร์มด้วยข้อมูลจากใบวางบิลที่เลือกหรือไม่?')) !!};

    function invCloneNormalGroupShell() {
        var $tpl = $('.normal-group-tpl').first();
        if ($tpl.length) {
            var $t = $tpl.clone(true);
            $t.removeClass('normal-group-tpl d-none');
            $t.find('input, select, textarea').prop('disabled', false);
            return $t;
        }
        return $('.invoice-group.normal-group').first().clone(true);
    }

    function invGroupsInsertAnchor() {
        var $n = $('#groups-container').children('.normal-group-tpl').first();
        if ($n.length) {
            return $n;
        }
        return $('#groups-container').children('.deduction-group-tpl').first();
    }

    window.invRebuildGroupsFromPayload = function invRebuildGroupsFromPayload(groups) {
        var $normalSeed = invCloneNormalGroupShell();
        var $anchor = invGroupsInsertAnchor();
        $('#groups-container').children('.invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)').remove();

        if (!groups || !groups.length) {
            var $empty = $normalSeed.clone();
            $empty.find('input, textarea').val('');
            $empty.find('.child-guard-type-select').val('');
            $empty.find('.child-row').not(':first').remove();
            $empty.find('.child-qty').val('1');
            $empty.find('.child-price').val('0');
            $empty.find('.child-amount').val('0.00');
            $anchor.before($empty);
        } else {
            groups.forEach(function (g) {
                if (g.is_deduction) {
                    var $g = $('.deduction-group-tpl').first().clone();
                    $g.removeClass('deduction-group-tpl d-none');
                    $g.find('input, select, textarea').prop('disabled', false);
                    $g.find('[data-group-field="description"]').val(g.description || '');
                    $g.find('[data-group-field="notes"]').val(g.notes || '');
                    $g.find('[data-group-field="notes_extra"]').val(g.notes_extra || '');
                    var $dcc = $g.find('.children-container');
                    var $dFirst = $dcc.find('.child-row').first();
                    var dChildren = g.children || [];
                    dChildren.forEach(function (c, ci) {
                        var $row = ci === 0 ? $dFirst : $dFirst.clone();
                        $row.find('.deduction-qty').val(c.quantity);
                        $row.find('.deduction-price').val(c.unit_price);
                        var amt = parseFloat(c.amount);
                        if (isNaN(amt)) {
                            amt = (parseFloat(c.quantity) || 0) * (parseFloat(c.unit_price) || 0);
                        }
                        $row.find('.deduction-amount').val(amt.toFixed(2));
                        var dedDesc = g.description || c.description || '';
                        $row.find('.deduction-child-desc').val(dedDesc);
                        if (ci > 0) {
                            $dcc.append($row);
                        }
                    });
                    $anchor.before($g);
                } else {
                    var $g = $normalSeed.clone();
                    $g.find('[data-group-field="description"]').val(g.description || '');
                    $g.find('[data-group-field="notes"]').val(g.notes || '');
                    $g.find('[data-group-field="notes_extra"]').val(g.notes_extra || '');
                    var $cc = $g.find('.children-container');
                    var $firstCr = $cc.find('.child-row').first();
                    var children = g.children || [];
                    children.forEach(function (c, ci) {
                        var $row = ci === 0 ? $firstCr : $firstCr.clone();
                        $row.find('.child-guard-type-select').val('');
                        $row.find('.child-desc').val(c.description || '');
                        $row.find('.child-qty').val(c.quantity);
                        $row.find('.child-price').val(c.unit_price);
                        var amt = parseFloat(c.amount);
                        if (isNaN(amt)) {
                            amt = (parseFloat(c.quantity) || 0) * (parseFloat(c.unit_price) || 0);
                        }
                        $row.find('.child-amount').val(amt.toFixed(2));
                        if (ci > 0) {
                            $cc.append($row);
                        }
                    });
                    $anchor.before($g);
                }
            });
        }

        $('#groups-container').children('.invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)').each(function (gIdx) {
            reindexGroup($(this), gIdx);
        });
        updateGroupLabels();
    };

    window.invApplyInvoiceCopyPayload = function invApplyInvoiceCopyPayload(data) {
        var cid = data.client_id ? String(data.client_id) : '';
        $('#invoice_new_client_id').val(cid);
        if (typeof invClientSelect2 === 'function') {
            invClientSelect2();
        }
        $('input[name="customer_name"]').val(data.customer_name || '');
        $('textarea[name="customer_address"]').val(data.customer_address || '');
        $('input[name="customer_tax_id"]').val(data.customer_tax_id || '');
        $('input[name="invoice_date"]').val(data.invoice_date || '');
        $('input[name="receipt_date"]').val(data.receipt_date || '');
        $('input[name="book_no"]').val(data.book_no || '001');
        $('input[name="period_start_date"]').val(data.period_start_date || '');
        $('input[name="period_end_date"]').val(data.period_end_date || '');
        if (data.vat_included) {
            $('#inv_vat_yes').prop('checked', true);
        } else {
            $('#inv_vat_no').prop('checked', true);
        }
        invRebuildGroupsFromPayload(data.groups || []);
        if (typeof window.invoiceNewRecalcTotals === 'function') {
            window.invoiceNewRecalcTotals();
        }
        if (typeof window.invoiceNewRefreshContractItems === 'function') {
            window.invoiceNewRefreshContractItems();
        }

        if (typeof invRefreshMainSites === 'function') {
            invRefreshMainSites(cid, function () {
                var lid = data.client_location_id ? String(data.client_location_id) : '';
                $('#invoice_client_location_id').val(lid);
                if (lid) {
                    $('#invoice_main_site_select').val(lid).trigger('change');
                } else if (typeof invClearMainSite === 'function') {
                    invClearMainSite();
                }
            });
        }

        if (cid && invClientDetailsUrl && (!$('textarea[name="customer_address"]').val() || !$('input[name="customer_tax_id"]').val())) {
            $.get(invClientDetailsUrl, { client_id: cid }, function (res) {
                if (!$('input[name="customer_name"]').val()) {
                    $('input[name="customer_name"]').val(res.name || '');
                }
                if (!$('textarea[name="customer_address"]').val()) {
                    $('textarea[name="customer_address"]').val(res.address || '');
                }
                if (!$('input[name="customer_tax_id"]').val()) {
                    $('input[name="customer_tax_id"]').val(res.tax_id || '');
                }
            });
        }
    };

    function invCopyFromSelect2Init() {
        var $s = $('#invoice_copy_from_select');
        if (!$s.length || !$.fn.select2) {
            return;
        }
        var ph = $s.data('placeholder') || '';
        if ($s.hasClass('select2-hidden-accessible')) {
            $s.select2('destroy');
        }
        var $form = $s.closest('form');
        $s.select2({
            width: '100%',
            dropdownParent: $form.length ? $form : $(document.body),
            allowClear: true,
            placeholder: { id: '', text: ph },
            minimumInputLength: 0,
            ajax: {
                url: invCopySearchUrl,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    var d = { q: params.term || '' };
                    var ex = $s.data('exclude-id');
                    if (ex !== undefined && ex !== null && String(ex) !== '') {
                        d.exclude_id = ex;
                    }
                    return d;
                },
                processResults: function (data) {
                    var rows = data.results || [];
                    return {
                        results: rows.map(function (r) {
                            return { id: r.id, text: r.text };
                        })
                    };
                },
                cache: true
            }
        });
    }

    $(document).on('select2:select', '#invoice_copy_from_select', function (e) {
        var id = e.params.data.id;
        if (!id || !window.confirm(invCopyConfirmMsg)) {
            $(this).val(null).trigger('change');
            return;
        }
        $.get(invCopyDataUrl, { invoice_id: id })
            .done(function (data) {
                invApplyInvoiceCopyPayload(data);
            })
            .fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Request failed';
                window.alert(msg);
            })
            .always(function () {
                $('#invoice_copy_from_select').val(null).trigger('change');
            });
    });

    $(function () {
        invCopyFromSelect2Init();
    });
})();
</script>
@endpush
