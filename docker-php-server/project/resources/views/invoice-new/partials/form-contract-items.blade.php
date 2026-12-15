@push('script-page')
<script>
(function () {
    var invContractItemsUrl = {!! json_encode(route('invoice-new.contract-items')) !!};

    window.invoiceNewContractItems = [];
    window.invoiceNewContractMeta = null;

    function invoiceNewFirstNormalGroup() {
        return $('.invoice-group.normal-group:not(.normal-group-tpl)').first();
    }

    function invoiceNewIsFirstNormalGroup($group) {
        if (!$group.length || !$group.hasClass('normal-group') || $group.hasClass('normal-group-tpl')) {
            return false;
        }
        return invoiceNewFirstNormalGroup().is($group);
    }

    window.invoiceNewApplyContractItemToRow = function invoiceNewApplyContractItemToRow($row, item) {
        if (!$row || !item) {
            return;
        }
        if (item.guard_type_id) {
            $row.find('.child-guard-type-select').val(String(item.guard_type_id));
        }
        $row.find('.child-desc').val(item.description || item.position || '');
        $row.find('.child-qty').val(item.quantity);
        $row.find('.child-price').val(item.unit_price);
        var amt = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
        $row.find('.child-amount').val(amt.toFixed(2));
        if (typeof window.invoiceNewRecalcTotals === 'function') {
            window.invoiceNewRecalcTotals();
        }
    };

    function invoiceNewApplyContractItemByRowIndex($group, $row) {
        var items = window.invoiceNewContractItems || [];
        if (!items.length) {
            return;
        }
        var idx = $group.find('.child-row').index($row);
        if (idx < 0) {
            return;
        }
        window.invoiceNewApplyContractItemToRow($row, items[idx] || null);
    }

    function invoiceNewUpdateContractHint() {
        var $hint = $('#inv-contract-items-hint');
        if (!$hint.length) {
            return;
        }
        var meta = window.invoiceNewContractMeta;
        var items = window.invoiceNewContractItems || [];
        if (meta && meta.contract_no && items.length) {
            var msg = {!! json_encode(__('พบสัญญา :no — กลุ่ม 1 จะเติมจำนวน รปภ. จากสัญญาเมื่อเลือกประเภทหรือกดเพิ่มรายการ')) !!};
            $hint.text(msg.replace(':no', meta.contract_no)).removeClass('d-none');
            $('#inv-fill-all-contract-items').removeClass('d-none');
        } else {
            $hint.addClass('d-none').text('');
            $('#inv-fill-all-contract-items').addClass('d-none');
        }
    }

    window.invoiceNewRefreshContractItems = function invoiceNewRefreshContractItems(after) {
        var cid = $('select[name="client_id"]').val();
        var lid = $('#invoice_client_location_id').val();
        if (!cid) {
            window.invoiceNewContractItems = [];
            window.invoiceNewContractMeta = null;
            invoiceNewUpdateContractHint();
            if (typeof after === 'function') {
                after();
            }
            return;
        }
        $.get(invContractItemsUrl, {
            client_id: cid,
            client_location_id: lid || ''
        }, function (res) {
            window.invoiceNewContractItems = res.items || [];
            window.invoiceNewContractMeta = res.contract_id ? res : null;
            invoiceNewUpdateContractHint();
            if (typeof after === 'function') {
                after();
            }
        });
    };

    function invoiceNewMatchContractItemByGuardTypeName(gtName) {
        if (!gtName) {
            return null;
        }
        return (window.invoiceNewContractItems || []).find(function (it) {
            return it.position === gtName;
        }) || null;
    }

    $(document).on('change', '.child-guard-type-select', function () {
        var $row = $(this).closest('.child-row');
        var $group = $(this).closest('.invoice-group');
        var gtName = ($(this).find('option:selected').data('name') || $(this).find('option:selected').text() || '').trim();
        if (!invoiceNewIsFirstNormalGroup($group)) {
            $row.find('.child-desc').val(gtName || '');
            return;
        }
        var match = invoiceNewMatchContractItemByGuardTypeName(gtName);
        if (match) {
            window.invoiceNewApplyContractItemToRow($row, match);
        } else {
            $row.find('.child-desc').val(gtName || '');
        }
    });

    $(document).on('click', '.child-add', function () {
        var $group = $(this).closest('.invoice-group');
        if (!invoiceNewIsFirstNormalGroup($group)) {
            return;
        }
        setTimeout(function () {
            var $row = $group.find('.child-row').last();
            invoiceNewApplyContractItemByRowIndex($group, $row);
        }, 0);
    });

    $(document).on('click', '#inv-fill-all-contract-items', function () {
        var items = window.invoiceNewContractItems || [];
        if (!items.length) {
            return;
        }
        var $group = invoiceNewFirstNormalGroup();
        if (!$group.length) {
            return;
        }
        items.forEach(function (item, idx) {
            var $rows = $group.find('.child-row');
            var $row;
            if (idx < $rows.length) {
                $row = $rows.eq(idx);
            } else {
                $group.find('.child-add').trigger('click');
                $row = $group.find('.child-row').last();
            }
            window.invoiceNewApplyContractItemToRow($row, item);
        });
    });

    $(document).on('change', '#invoice_main_site_select', function () {
        setTimeout(window.invoiceNewRefreshContractItems, 0);
    });
    $(document).on('change', 'select[name="client_id"]', function () {
        setTimeout(window.invoiceNewRefreshContractItems, 400);
    });

    $(function () {
        if ($('select[name="client_id"]').val()) {
            window.invoiceNewRefreshContractItems();
        }
    });
})();
</script>
@endpush
