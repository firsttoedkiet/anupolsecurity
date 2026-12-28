@php
    $pickerModalId = $modalId ?? 'equipmentPickerModal';
    $pickerItems = $stockItemsJson ?? [];
@endphp

{{-- CMK-09: Reusable Table Modal Equipment Picker (Unlimited Quantity Regardless of Stock) --}}
<div class="modal fade" id="{{ $pickerModalId }}" tabindex="-1" aria-labelledby="{{ $pickerModalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="{{ $pickerModalId }}Label">
                        <i class="ti ti-package me-1 text-primary"></i> {{ __('เลือกอุปกรณ์จากคลังสินค้า') }}
                    </h5>
                    <div class="small text-muted">
                        {{ __('สามารถเลือกและระบุจำนวนได้ไม่จำกัด แม้สต็อกคงเหลือเป็น 0 เพื่อให้ฝ่ายคลังจัดเตรียมหรือจัดซื้อเพิ่มเติม') }}
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-8">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
                            <input type="search" class="form-control border-start-0 js-eq-picker-search" placeholder="{{ __('ค้นหาด้วยรหัสสินค้า หรือชื่อสินค้า...') }}" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end small text-muted">
                        <span class="js-eq-picker-count">0</span> {{ __('รายการ') }}
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 55vh;">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 150px;">{{ __('รหัสสินค้า') }}</th>
                                <th>{{ __('ชื่อสินค้า') }}</th>
                                <th class="text-center" style="width: 150px;">{{ __('จำนวนคงเหลือ') }}</th>
                                <th class="text-end" style="width: 100px;">{{ __('เลือก') }}</th>
                            </tr>
                        </thead>
                        <tbody class="js-eq-picker-tbody"></tbody>
                    </table>
                </div>
                <div class="text-center py-4 text-muted small d-none js-eq-picker-empty">
                    <i class="ti ti-package-off fs-3 d-block mb-1 opacity-50"></i>
                    {{ __('ไม่พบรายการอุปกรณ์ที่ตรงกับคำค้นหา') }}
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="small text-muted">
                    <i class="ti ti-info-circle me-1"></i> {{ __('รายการที่สต็อกไม่พอจะแสดงป้ายแจ้งเตือนเพื่อให้คลังจัดเตรียม/จัดซื้อต่อได้ทันที') }}
                </span>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('ปิด') }}</button>
            </div>
        </div>
    </div>
</div>

@once
@push('script-page')
<script>
    window.MktEquipmentPicker = (function () {
        const registry = {};

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function init(modalId, items, options) {
            const modalEl = document.getElementById(modalId);
            if (!modalEl) return null;

            const state = {
                modalEl: modalEl,
                allItems: Array.isArray(items) ? items : [],
                warehouseId: 0,
                onSelect: (options && typeof options.onSelect === 'function') ? options.onSelect : null,
                i18n: {
                    selectBtn: @json(__('เลือก')),
                    outOfStock: @json(__('สต็อกหมด (สั่งเพิ่มได้)')),
                    pcs: @json(__('ชิ้น')),
                },
            };

            const searchInput = modalEl.querySelector('.js-eq-picker-search');
            const tbody = modalEl.querySelector('.js-eq-picker-tbody');
            const emptyEl = modalEl.querySelector('.js-eq-picker-empty');
            const countEl = modalEl.querySelector('.js-eq-picker-count');

            function getVisibleItems() {
                const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
                let list = state.allItems;
                if (state.warehouseId > 0) {
                    const whFiltered = list.filter(i => parseInt(i.warehouse_id || 0, 10) === state.warehouseId);
                    if (whFiltered.length > 0) {
                        list = whFiltered;
                    }
                }
                if (!q) return list;
                return list.filter(i => {
                    const hay = ((i.code || '') + ' ' + (i.name || '')).toLowerCase();
                    return hay.indexOf(q) !== -1;
                });
            }

            function render() {
                const list = getVisibleItems();
                if (countEl) countEl.textContent = String(list.length);
                if (!tbody) return;

                if (list.length === 0) {
                    tbody.innerHTML = '';
                    if (emptyEl) emptyEl.classList.remove('d-none');
                    return;
                }
                if (emptyEl) emptyEl.classList.add('d-none');

                let html = '';
                list.forEach(item => {
                    const qty = parseInt(item.quantity || 0, 10);
                    const stockHtml = qty > 0
                        ? `<span class="badge bg-success-subtle text-success border border-success-subtle">${qty}</span>`
                        : `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">${qty} · ${escHtml(state.i18n.outOfStock)}</span>`;
                    html += `<tr>
                        <td class="text-nowrap fw-semibold">${escHtml(item.code || '-')}</td>
                        <td>${escHtml(item.name || '-')}</td>
                        <td class="text-center">${stockHtml}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-primary js-eq-picker-choose" data-item-id="${item.id}">
                                <i class="ti ti-check me-1"></i>${escHtml(state.i18n.selectBtn)}
                            </button>
                        </td>
                    </tr>`;
                });
                tbody.innerHTML = html;
            }

            if (searchInput) {
                searchInput.addEventListener('input', render);
            }

            modalEl.addEventListener('click', function (e) {
                const btn = e.target.closest('.js-eq-picker-choose');
                if (!btn) return;
                const id = parseInt(btn.getAttribute('data-item-id') || '0', 10);
                const found = state.allItems.find(i => parseInt(i.id, 10) === id);
                if (!found) return;
                if (typeof state.onSelect === 'function') {
                    state.onSelect(found);
                }
                modalEl.dispatchEvent(new CustomEvent('equipment-picker:select', { detail: found }));
                const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.hide();
            });

            modalEl.addEventListener('shown.bs.modal', function () {
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }
                render();
            });

            const api = {
                open(opts) {
                    if (opts && typeof opts.warehouseId !== 'undefined') {
                        state.warehouseId = parseInt(opts.warehouseId || 0, 10);
                    }
                    if (opts && typeof opts.onSelect === 'function') {
                        state.onSelect = opts.onSelect;
                    }
                    render();
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                },
                setWarehouse(warehouseId) {
                    state.warehouseId = parseInt(warehouseId || 0, 10);
                },
                findById(id) {
                    return state.allItems.find(i => parseInt(i.id, 10) === parseInt(id, 10)) || null;
                },
            };

            registry[modalId] = api;
            render();
            return api;
        }

        return {
            init: init,
            get: function (modalId) { return registry[modalId] || null; },
        };
    })();
</script>
@endpush
@endonce
