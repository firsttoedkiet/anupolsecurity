@push('script-page')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var stockItemEl = document.getElementById('stock-item-id');
            if (!stockItemEl) {
                return;
            }

            var typeSelect = document.getElementById('movement-type');
            var toWarehouseGroup = document.getElementById('to-warehouse-group');
            var warehouseFilterGroup = document.getElementById('warehouse-filter-group');
            var filterWarehouse = document.getElementById('filter-warehouse');
            var quantityHint = document.getElementById('stock-quantity-hint');
            var quantityInput = document.querySelector('input[name="quantity"]');

            var options = Array.from(stockItemEl.querySelectorAll('option'));

            function initStockItemSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $sel = $(stockItemEl);
                var $form = $('#stock-movement-form');
                if (!$sel.length || !$form.length) {
                    return;
                }
                if ($sel.hasClass('select2-hidden-accessible')) {
                    $sel.select2('destroy');
                }
                $sel.select2({
                    width: '100%',
                    placeholder: @json(__('Select')),
                    dropdownParent: $form,
                    allowClear: false,
                    minimumResultsForSearch: 0,
                });
            }

            var remainingLabel = @json(__('คงเหลือ'));

            function updateQuantityHint() {
                var sel = stockItemEl.options[stockItemEl.selectedIndex];
                // ปรับสภาพได้เฉพาะสินค้ามือหนึ่ง
                document.getElementById('downgrade-group').style.display = sel && sel.dataset.condition === 'second_hand' ? 'none' : '';
                if (sel && sel.value) {
                    var qty = parseInt(sel.dataset.quantity, 10) || 0;
                    var type = typeSelect.value;
                    quantityHint.textContent = type === 'receive' ? '' : remainingLabel + ': ' + qty;
                } else {
                    quantityHint.textContent = '';
                }
            }

            function filterItems() {
                var type = typeSelect.value;
                var filterWh = filterWarehouse ? filterWarehouse.value : null;
                var curVal = stockItemEl.value;
                var curStillOk = false;

                options.forEach(function (opt) {
                    if (opt.value === '') {
                        return;
                    }
                    var quantity = parseInt(opt.dataset.quantity, 10) || 0;
                    var whId = opt.dataset.warehouseId || '';

                    var show = true;
                    if (type !== 'receive') {
                        show = quantity > 0;
                    }
                    if (filterWh && show) {
                        show = String(whId) === String(filterWh);
                    }
                    opt.disabled = !show;

                    if (curVal !== '' && opt.value === curVal && show) {
                        curStillOk = true;
                    }
                });

                if (curVal !== '' && !curStillOk) {
                    stockItemEl.value = '';
                }

                initStockItemSelect2();
                updateQuantityHint();
            }

            function toggleFields() {
                var type = typeSelect.value;
                toWarehouseGroup.style.display = type === 'transfer' ? 'block' : 'none';
                warehouseFilterGroup.style.display = type !== 'receive' ? 'block' : 'none';
                var tw = document.querySelector('[name="to_warehouse_id"]');
                if (tw) {
                    tw.required = type === 'transfer';
                }
                document.getElementById('sale-price-group').style.display = type === 'sell' ? 'block' : 'none';
                document.getElementById('counterparty-group').style.display = (type === 'sell' || type === 'dispose') ? 'block' : 'none';
                var noteLabel = document.getElementById('movement-note-label');
                noteLabel.textContent = type === 'dispose' ? noteLabel.dataset.dispose : noteLabel.dataset.default;
                document.getElementById('note').required = type === 'dispose';
                filterItems();
            }

            if (typeof jQuery !== 'undefined') {
                jQuery('#stock-movement-form').on('change.stockMovementItem', '#stock-item-id', function () {
                    updateQuantityHint();
                });
            } else {
                stockItemEl.addEventListener('change', updateQuantityHint);
            }

            typeSelect.addEventListener('change', toggleFields);
            if (filterWarehouse) {
                filterWarehouse.addEventListener('change', filterItems);
            }
            if (quantityInput) {
                quantityInput.addEventListener('input', updateQuantityHint);
            }

            toggleFields();
        });
    </script>
@endpush
