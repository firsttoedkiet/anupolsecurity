<script>
(function() {
    var invoiceDetailsUrl = @json(route('receipt.invoice-details'));
    var rcMainSitesUrl = @json(route('receipt.main-site-locations'));
    var rcMainSitePh = @json(__('เลือกไซต์ (ถ้ามี)'));
    window.rcMainSiteSelect2 = function() {
        var $ss = $('#receipt_main_site_select');
        if (!$ss.length || !$.fn.select2) {
            return;
        }
        var ph = $ss.attr('data-placeholder') || rcMainSitePh;
        if ($ss.hasClass('select2-hidden-accessible')) {
            $ss.select2('destroy');
        }
        $ss.select2({
            width: '100%',
            dropdownParent: $ss.closest('form'),
            allowClear: true,
            placeholder: {
                id: '',
                text: ph
            }
        });
    };
    window.rcClearMainSite = function() {
        $('#receipt_client_location_id').val('');
        $('#receipt_main_site_select').empty().append($('<option></option>').val('').text(rcMainSitePh));
        window.rcMainSiteSelect2();
        $('#receipt_main_site_select').val('').trigger('change');
    };
    window.rcRefreshMainSites = function(clientId, after) {
        if (!clientId) {
            window.rcClearMainSite();
            if (typeof after === 'function') after();
            return;
        }
        $.get(rcMainSitesUrl, { client_id: clientId }, function(res) {
            var $sel = $('#receipt_main_site_select');
            $sel.empty().append($('<option></option>').val('').text(rcMainSitePh));
            (res.sites || []).forEach(function(s) {
                $sel.append($('<option></option>').val(String(s.location_id)).text(s.label));
            });
            window.rcMainSiteSelect2();
            if (typeof after === 'function') after();
        });
    };
    $(document).on('change', '#receipt_main_site_select', function() {
        $('#receipt_client_location_id').val($(this).val() || '');
    });
    window.rebuildReceiptGroupsFromInvoiceResponse = function(res, invoiceId) {
        if (!res.groups || res.groups.length === 0) return;
        var $normalTpl = $('.receipt-group.normal-group').first().clone(false);
        var $firstChildRowTpl = $normalTpl.find('.child-row').first().clone(false);
        $('#groups-container > .receipt-group:not(.deduction-group-tpl)').remove();
        res.groups.forEach(function(grp) {
            var newGIdx = $('.receipt-group:not(.deduction-group-tpl)').length;
            if (grp.is_deduction) {
                var $newGroup = $('.deduction-group-tpl').clone(false).removeClass('deduction-group-tpl d-none');
                $newGroup.find('input, select, textarea').prop('disabled', false);
                $newGroup.find('[data-group-field="description"]').not('[type="hidden"]').first().val(grp.description || '');
                $newGroup.find('[data-group-field="notes"]').first().val(grp.notes || '');
                var $sourceRow = $newGroup.find('.child-row').first();
                var $newContainer = $newGroup.find('.children-container');
                $newContainer.empty();
                (grp.children || []).forEach(function(c, cIdx) {
                    var $row = $sourceRow.clone(false);
                    $row.find('.deduction-child-desc, [data-child-field="description"]').val(grp.description || c.description || '');
                    $row.find('.deduction-qty').val(c.quantity || 1);
                    $row.find('.deduction-price').val(c.unit_price || 0);
                    $row.find('.deduction-amount').val((c.amount || 0).toFixed(2));
                    setChildNames($row, newGIdx, cIdx);
                    $newContainer.append($row);
                });
                if ((grp.children || []).length === 0) {
                    var $row = $sourceRow.clone(false);
                    $row.find('.deduction-child-desc, [data-child-field="description"]').val(grp.description || '');
                    $row.find('.deduction-qty').val('1');
                    $row.find('.deduction-price').val('0');
                    $row.find('.deduction-amount').val('0.00');
                    setChildNames($row, newGIdx, 0);
                    $newContainer.append($row);
                }
            } else {
                var $newGroup = $normalTpl.clone(false);
                $newGroup.find('input[type="text"], textarea').val('');
                $newGroup.find('.group-invoice-select').val(invoiceId);
                $newGroup.find('[data-group-field="description"]').filter(function() { return !$(this).hasClass('child-desc'); }).val(grp.description || '');
                $newGroup.find('[data-group-field="notes"]').val(grp.notes || '');
                var $newContainer = $newGroup.find('.children-container');
                $newContainer.empty();
                (grp.children || []).forEach(function(c, cIdx) {
                    var $row = $firstChildRowTpl.clone(false);
                    $row.find('.child-desc').val(c.description || '');
                    $row.find('.child-qty').val(c.quantity || 1);
                    $row.find('.child-price').val(c.unit_price || 0);
                    $row.find('.child-amount').val((c.amount || 0).toFixed(2));
                    $row.find('.child-guard-type-select').val('');
                    setChildNames($row, newGIdx, cIdx);
                    $newContainer.append($row);
                });
                if ((grp.children || []).length === 0) {
                    var $row = $firstChildRowTpl.clone(false);
                    $row.find('input').val('');
                    $row.find('.child-guard-type-select').val('');
                    $row.find('.child-qty').val('1');
                    $row.find('.child-price').val('0');
                    $row.find('.child-amount').val('0.00');
                    setChildNames($row, newGIdx, 0);
                    $newContainer.append($row);
                }
            }
            reindexGroup($newGroup, newGIdx);
            $('#groups-container').append($newGroup);
        });
        $('#groups-container .receipt-group:not(.deduction-group-tpl)').each(function(idx) { reindexGroup($(this), idx); });
    };
    $(document).on('change', 'select.header-invoice-select', function() {
        var invoiceId = $(this).val();
        if (!invoiceId) return;
        $.get(invoiceDetailsUrl, { invoice_id: invoiceId }, function(res) {
            $('input[name="customer_name"]').val(res.customer_name || '');
            $('textarea[name="customer_address"]').val(res.customer_address || '');
            $('input[name="customer_tax_id"]').val(res.customer_tax_id || '');
            if (res.vat_included) {
                $('input[name="vat_included"][value="1"]').prop('checked', true);
            } else {
                $('input[name="vat_included"][value="0"]').prop('checked', true);
            }
            $('input[name="period_start_date"]').val(res.period_start_date || '');
            $('input[name="period_end_date"]').val(res.period_end_date || '');
            if (typeof window.receiptSyncThDatepickersFromValues === 'function') {
                window.receiptSyncThDatepickersFromValues();
            }
            var $refNo = $('input[name="ref_no"]');
            if ($refNo.length && res.receipt_ref_no) {
                $refNo.val(res.receipt_ref_no);
            }
            var cid = res.client_id ? String(res.client_id) : '';
            $('select[name="client_id"]').val(cid);
            if (typeof window.rcClientSelect2 === 'function') {
                window.rcClientSelect2();
            }
            var locId = res.client_location_id != null && res.client_location_id !== '' ? String(res.client_location_id) : '';
            $('#receipt_client_location_id').val(locId);
            if (!cid) {
                if (typeof window.rcClearMainSite === 'function') {
                    window.rcClearMainSite();
                }
            } else {
                window.rcRefreshMainSites(cid, function() {
                    $('#receipt_main_site_select').val(locId).trigger('change');
                    $('#receipt_client_location_id').val(locId);
                });
            }
            window.rebuildReceiptGroupsFromInvoiceResponse(res, invoiceId);
        });
    });
})();
</script>
