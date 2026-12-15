<script>
(function() {
    var invoiceDetailsUrl = @json(route('credit-note-tax-invoice.invoice-details'));
    var receiptDetailsUrl = @json(route('credit-note-tax-invoice.receipt-details'));
    var cntiMainSitesUrl = @json(route('credit-note-tax-invoice.main-site-locations'));
    var cntiMainSitePh = @json(__('เลือกไซต์ (ถ้ามี)'));
    window.cntiMainSiteSelect2 = function() {
        var $ss = $('#cnti_main_site_select');
        if (!$ss.length || !$.fn.select2) {
            return;
        }
        var ph = $ss.attr('data-placeholder') || cntiMainSitePh;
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
    window.cntiClearMainSite = function() {
        $('#cnti_client_location_id').val('');
        $('#cnti_main_site_select').empty().append($('<option></option>').val('').text(cntiMainSitePh));
        window.cntiMainSiteSelect2();
        $('#cnti_main_site_select').val('').trigger('change');
    };
    window.cntiRefreshMainSites = function(clientId, after) {
        if (!clientId) {
            window.cntiClearMainSite();
            if (typeof after === 'function') after();
            return;
        }
        $.get(cntiMainSitesUrl, { client_id: clientId }, function(res) {
            var $sel = $('#cnti_main_site_select');
            $sel.empty().append($('<option></option>').val('').text(cntiMainSitePh));
            (res.sites || []).forEach(function(s) {
                $sel.append($('<option></option>').val(String(s.location_id)).text(s.label));
            });
            window.cntiMainSiteSelect2();
            if (typeof after === 'function') after();
        });
    };
    $(document).on('change', '#cnti_main_site_select', function() {
        $('#cnti_client_location_id').val($(this).val() || '');
    });
    window.rebuildCntiGroupsFromResponse = function(res, invoiceId) {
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
                $newGroup.find('.group-invoice-select').val(invoiceId || grp.invoice_new_id || '');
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
    function applyHeaderFromJson(res, invoiceIdForGroups) {
        $('select[name="client_id"]').val(res.client_id ? String(res.client_id) : '');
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
        var locId = res.client_location_id != null && res.client_location_id !== '' ? String(res.client_location_id) : '';
        $('#cnti_client_location_id').val(locId);
        window.cntiRefreshMainSites(res.client_id, function() {
            $('#cnti_main_site_select').val(locId).trigger('change');
            $('#cnti_client_location_id').val(locId);
        });
        window.rebuildCntiGroupsFromResponse(res, invoiceIdForGroups);
    }
    $(document).on('change', 'select.header-invoice-select', function() {
        var invoiceId = $(this).val();
        $('select.header-receipt-select').val('');
        $('input[name="receipt_id"]').val('');
        if (!invoiceId) return;
        $.get(invoiceDetailsUrl, { invoice_id: invoiceId }, function(res) {
            $('input[name="receipt_id"]').val('');
            applyHeaderFromJson(res, invoiceId);
        });
    });
    $(document).on('change', 'select.header-receipt-select', function() {
        var rid = $(this).val();
        $('select.header-invoice-select').val('');
        $('input[name="receipt_id"]').val(rid || '');
        if (!rid) return;
        $.get(receiptDetailsUrl, { receipt_id: rid }, function(res) {
            $('select.header-invoice-select').val(res.invoice_new_id ? String(res.invoice_new_id) : '');
            $('input[name="receipt_id"]').val(res.receipt_id ? String(res.receipt_id) : rid);
            applyHeaderFromJson(res, res.invoice_new_id || '');
        });
    });
})();
</script>
