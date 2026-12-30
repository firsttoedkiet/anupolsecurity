@extends('layouts.app')
@section('page-title')
    {{ __('ใบเบิกอุปกรณ์เปิดหน่วยงาน') }} — {{ $contract->contract_no }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        @if (in_array(Auth::user()->type ?? '', ['super admin', 'owner'], true) || Gate::check('manage marketing workspace'))
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานระหว่างแผนก') }}</a></li>
        @endif
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.contract.show', $contract->id) }}">{{ $contract->contract_no }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบเบิกอุปกรณ์') }}</li>
    </ul>
@endsection
@section('content')
    @php
        $selectedWarehouseId = old('warehouse_id', $linkedEqu?->warehouse_id ?? (collect($warehouses)->keys()->first(fn($k) => !empty($k)) ?? ''));
        $stockById = collect($stockItemsJson ?? [])->keyBy('id');
        $rowsToRender = [];
        foreach (($prefilledRows ?? []) as $pr) {
            $sid = (int) ($pr['stock_item_id'] ?? 0);
            $sInfo = $sid > 0 ? $stockById->get($sid) : null;
            $rowsToRender[] = [
                'stock_item_id' => $sid > 0 ? $sid : '',
                'code' => (string) ($sInfo['code'] ?? ''),
                'name' => (string) ($sInfo['name'] ?? ''),
                'stock_qty' => $sInfo !== null ? (int) $sInfo['quantity'] : null,
                'quantity' => max(1, (int) ($pr['quantity'] ?? 1)),
                'unit' => (string) ($pr['unit'] ?? __('ชิ้น')),
                'remark' => (string) ($pr['remark'] ?? ''),
            ];
        }
        $isEquDraft = $linkedEqu && $linkedEqu->isContractDraft();
        $isEquSent = $linkedEqu && !$isEquDraft;
    @endphp
    <div class="mkt-page">
    <div class="row justify-content-center">
        <div class="col-xl-11">
            <form method="POST" action="{{ route('marketing.workflow.contract.handoff-equipment', $contract->id) }}" id="equRequisitionForm" data-confirm-title="{{ __('ยืนยันส่งใบเบิกอุปกรณ์') }}" data-confirm-desc="{{ __('ระบบจะสร้างใบเบิกและแจ้งแผนกการคลัง กรุณาตรวจรายการและจำนวนให้ครบ') }}" data-confirm-label="{{ __('ยืนยันส่งใบเบิก') }}" data-confirm-class="btn-success">
                @csrf
                <div class="card mkt-card mb-3">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="mb-1 fw-bold" style="color: var(--mkt-navy);">
                                <i class="ti ti-package me-1 text-warning"></i> {{ __('ใบเบิกอุปกรณ์เปิดหน่วยงานใหม่') }}
                            </h5>
                            <small class="text-muted">{{ __('ปลายทาง: แผนกการคลัง') }} | {{ $contract->contract_no }}</small>
                        </div>
                        @if ($isEquSent)
                            <span class="mkt-pill mkt-pill-success"><i class="ti ti-circle-check"></i> {{ __('ส่งใบเบิกแล้ว') }} ({{ $linkedEqu->requisition_no }})</span>
                        @elseif ($isEquDraft)
                            <span class="mkt-pill mkt-pill-warning">{{ __('ร่างรอตรวจ') }} ({{ $linkedEqu->requisition_no }})</span>
                        @else
                            <span class="mkt-pill mkt-pill-info">{{ __('เตรียมส่งต่อแผนกการคลัง') }}</span>
                        @endif
                    </div>
                    <div class="card-body">
                        @if ($isEquSent)
                            <div class="mkt-done-banner mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><i class="ti ti-circle-check me-1"></i> {{ __('ส่งใบเบิกอุปกรณ์เลขที่') }} <strong>{{ $linkedEqu->requisition_no }}</strong> {{ __('ให้แผนกการคลังเรียบร้อยแล้ว (ไม่สามารถกดส่งซ้ำได้)') }}</span>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('stock-requisition.print', encrypt($linkedEqu->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary bg-white">
                                        <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบเบิก (ฟอร์มเดิม)') }}
                                    </a>
                                    <a href="{{ route('stock-requisition.show', encrypt($linkedEqu->id)) }}" class="btn btn-sm btn-success">
                                        <i class="ti ti-external-link me-1"></i> {{ __('เปิดใบเบิกในระบบคลัง') }}
                                    </a>
                                </div>
                            </div>
                        @endif
                        @if ($isEquDraft)
                            <div class="alert alert-warning py-2 px-3 mb-3 small">
                                {{ __('ฝ่ายการตลาดสร้างร่างนี้จากใบสำรวจ กรุณาตรวจรายการและจำนวน แล้วกดส่งให้คลัง') }}
                            </div>
                        @endif
                        <fieldset @disabled($isEquSent)>
                        {{-- Reference from Site Survey --}}
                        @if ($linkedSurvey && ($linkedSurvey->equipment_notes || $linkedSurvey->special_points))
                            <div class="alert alert-info py-2 px-3 mb-3 small">
                                <strong><i class="ti ti-clipboard-list me-1"></i> {{ __('ข้อมูลอ้างอิงจากใบสำรวจ') }} {{ $linkedSurvey->survey_no ?: ('SUR-' . $linkedSurvey->id) }}:</strong>
                                {{ __('อุปกรณ์ที่สายตรวจแนะนำ') }}: <strong>{{ $linkedSurvey->equipment_notes ?: '-' }}</strong>
                                @if ($linkedSurvey->special_points)
                                    | {{ __('จุดพิเศษหน้างาน') }}: {{ $linkedSurvey->special_points }}
                                @endif
                            </div>
                        @endif

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">{{ __('หน่วยงาน') }}</label>
                                <input type="text" class="form-control bg-light" value="{{ $contract->employer_company_name }}" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('สถานที่ปฏิบัติงาน') }}</label>
                                <input type="text" class="form-control bg-light" value="{{ $contract->site_location_detail }}" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('เลือกคลังสินค้าที่ต้องการเบิก') }} <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="equWarehouseSelect" class="form-control basic-select" required>
                                    @foreach ($warehouses as $wId => $wName)
                                        <option value="{{ $wId }}" @selected((string) $selectedWarehouseId === (string) $wId)>{{ $wName }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- CMK-09: Stock Items Table with Table Modal Picker (Unlimited Quantity Regardless of Stock) --}}
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h6 class="fw-bold small text-primary mb-0"><i class="ti ti-box me-1"></i> {{ __('รายการอุปกรณ์จากคลังสินค้า') }}</h6>
                                @if (!$isEquSent)
                                    <button type="button" id="equOpenPickerBtn" class="btn btn-sm btn-primary">
                                        <i class="ti ti-plus me-1"></i> {{ __('เลือกอุปกรณ์จากคลังสินค้า') }}
                                    </button>
                                @endif
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0" id="equItemsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('รายการอุปกรณ์ในคลัง (รหัส / ชื่อ)') }}</th>
                                            <th class="text-center" style="width: 195px;">{{ __('คงเหลือ / สถานะสต็อก') }}</th>
                                            <th class="text-center" style="width: 110px;">{{ __('จำนวนที่เบิก') }}</th>
                                            <th class="text-center" style="width: 95px;">{{ __('หน่วยนับ') }}</th>
                                            <th style="width: 190px;">{{ __('หมายเหตุ') }}</th>
                                            <th style="width: 45px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="equItemsTbody">
                                        @foreach ($rowsToRender as $idx => $r)
                                            @php
                                                $hasItem = !empty($r['stock_item_id']);
                                                $stockVal = $r['stock_qty'];
                                                $isShort = $hasItem && ($stockVal <= 0 || (int) $r['quantity'] > (int) $stockVal);
                                            @endphp
                                            <tr class="equ-row" data-stock="{{ $stockVal !== null ? (int) $stockVal : '' }}">
                                                <td>
                                                    <input type="hidden" name="items[{{ $idx }}][stock_item_id]" class="equ-item-id" value="{{ $r['stock_item_id'] }}">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <span class="equ-item-label {{ $hasItem ? 'fw-semibold' : 'text-muted fst-italic' }}">
                                                            @if ($hasItem)
                                                                {{ $r['code'] ? '[' . $r['code'] . '] ' : '' }}{{ $r['name'] }}
                                                            @else
                                                                {{ __('ยังไม่ได้เลือกสินค้า — กดเปลี่ยนเพื่อเลือกจากตาราง') }}
                                                            @endif
                                                        </span>
                                                        @if (!$isEquSent)
                                                            <button type="button" class="btn btn-xs btn-outline-primary text-nowrap equ-change-item">
                                                                <i class="ti ti-search me-1"></i>{{ __('เลือก') }}
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-center equ-stock-badge">
                                                    @if (!$hasItem)
                                                        <span class="text-muted">-</span>
                                                    @elseif ($isShort)
                                                        <span class="badge bg-warning text-dark">{{ (int) $stockVal }} · {{ __('สต็อกไม่พอ — ส่งคลังจัดเตรียม/จัดซื้อ') }}</span>
                                                    @else
                                                        <span class="mkt-pill mkt-pill-success">{{ (int) $stockVal }} · {{ __('พร้อมจ่าย') }}</span>
                                                    @endif
                                                </td>
                                                <td><input type="number" name="items[{{ $idx }}][quantity]" min="1" class="form-control form-control-sm text-center equ-qty" value="{{ $r['quantity'] }}" required></td>
                                                <td><input type="text" name="items[{{ $idx }}][unit]" class="form-control form-control-sm text-center" value="{{ $r['unit'] }}"></td>
                                                <td><input type="text" name="items[{{ $idx }}][remark]" class="form-control form-control-sm" value="{{ $r['remark'] }}" placeholder="{{ __('หมายเหตุ') }}..."></td>
                                                <td class="text-center">
                                                    @if (!$isEquSent)
                                                        <button type="button" class="btn btn-xs btn-outline-danger equ-del-row"><i class="ti ti-trash"></i></button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div id="equEmptyHint" class="text-center py-3 text-muted small {{ count($rowsToRender) > 0 ? 'd-none' : '' }}">
                                {{ __('ยังไม่มีรายการอุปกรณ์ — กดปุ่ม "เลือกอุปกรณ์จากคลังสินค้า" เพื่อเพิ่มรายการ (ไม่จำกัดจำนวนตามสต็อกคงเหลือ)') }}
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top small">
                                <div class="text-muted">
                                    <i class="ti ti-info-circle me-1"></i> {{ __('หากจำนวนเบิกมากกว่าคงเหลือ แผนกการคลังสามารถสร้างใบขอซื้อต่อจากใบเบิกนี้ได้ทันที') }}
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="mkt-pill mkt-pill-muted" id="equSummaryCount">0 {{ __('รายการ') }} · {{ __('รวม') }} 0 {{ __('ชิ้น') }}</span>
                                    <span class="mkt-pill mkt-pill-warning d-none" id="equShortageAlert"></span>
                                </div>
                            </div>
                        </div>

                        @include('stock-requisition.partials.contract-quota', ['quota' => $contractQuota])
                        @if (!empty($contractQuota))
                            <div class="mb-3">
                                <label class="form-label" for="over_contract_reason">{{ __('เหตุผลที่เบิกเกินสัญญา (ถ้าเกิน)') }}</label>
                                <textarea name="over_contract_reason" id="over_contract_reason" rows="2" maxlength="1000" class="form-control @error('over_contract_reason') is-invalid @enderror">{{ old('over_contract_reason', $linkedEqu?->over_contract_reason) }}</textarea>
                                @error('over_contract_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">{{ __('ขอเกินจำนวนหรือนอกรายการสัญญาได้เมื่อระบุเหตุผล และต้องผ่านผู้บริหารอนุมัติก่อนจ่ายของ') }}</div>
                            </div>
                        @endif
                        <div>
                            <label class="form-label">{{ __('หมายเหตุเพิ่มเติมถึงแผนกการคลัง') }}</label>
                            <textarea name="note" rows="2" class="form-control" placeholder="{{ __('ระบุวันนัดรับอุปกรณ์หรือรายละเอียดเพิ่มเติม...') }}">{{ old('note', $linkedEqu?->purpose_other ?? '') }}</textarea>
                        </div>
                        </fieldset>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <a href="{{ route('marketing.v24.contract.show', $contract->id) }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <div class="d-flex gap-2">
                            @if ($isEquSent)
                                <a href="{{ route('stock-requisition.print', encrypt($linkedEqu->id)) }}" target="_blank" class="btn btn-outline-secondary">
                                    <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบเบิก (ฟอร์มเดิม)') }}
                                </a>
                                <a href="{{ route('stock-requisition.show', encrypt($linkedEqu->id)) }}" class="btn btn-success">
                                    <i class="ti ti-package me-1"></i> {{ __('เปิดใบเบิกในระบบคลัง') }} ({{ $linkedEqu->requisition_no }})
                                </a>
                            @else
                                <button type="submit" class="btn btn-success"><i class="ti ti-send me-1"></i> {{ __('ยืนยันและส่งใบเบิกอุปกรณ์ให้แผนกการคลัง') }}</button>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>

    @if (!$isEquSent)
        @include('marketing.partials.equipment-picker-modal', [
            'modalId' => 'contractEquipmentPickerModal',
            'stockItemsJson' => $stockItemsJson ?? [],
        ])
    @endif
    @include('marketing.partials.confirm-submit-modal')
@endsection
@push('script-page')
<script>
    (function () {
        const ALL_STOCK_ITEMS = @json($stockItemsJson ?? []);
        let rowIdx = document.querySelectorAll('#equItemsTbody tr').length;
        let editingRow = null;

        const EQU_I18N = {
            items: @json(__('รายการ')),
            total: @json(__('รวม')),
            pcs: @json(__('ชิ้น')),
            ready: @json(__('พร้อมจ่าย')),
            shortage: @json(__('สต็อกไม่พอ — ส่งคลังจัดเตรียม/จัดซื้อ')),
            shortageSummary: @json(__('รอจัดเตรียม/จัดซื้อ')),
            chooseBtn: @json(__('เลือก')),
            remarkPlaceholder: @json(__('หมายเหตุ') . '...'),
            missingItemAlert: @json(__('กรุณาเลือกสินค้าให้ครบทุกแถว หรือลบแถวที่ยังไม่ได้เลือกสินค้าก่อนส่งใบเบิก')),
        };

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function syncEmptyHint() {
            const tbody = document.getElementById('equItemsTbody');
            const hint = document.getElementById('equEmptyHint');
            if (!tbody || !hint) return;
            hint.classList.toggle('d-none', tbody.querySelectorAll('tr').length > 0);
        }

        function updateSummary() {
            let itemCount = 0;
            let totalQty = 0;
            let shortageCount = 0;
            document.querySelectorAll('#equItemsTbody tr.equ-row').forEach(function (tr) {
                const idVal = (tr.querySelector('.equ-item-id')?.value || '').trim();
                const qty = parseInt(tr.querySelector('.equ-qty')?.value || '0', 10);
                const stockRaw = tr.getAttribute('data-stock');
                const stock = stockRaw !== null && stockRaw !== '' ? parseInt(stockRaw, 10) : NaN;
                if (idVal) {
                    itemCount++;
                    if (!isNaN(qty) && qty > 0) totalQty += qty;
                    if (!isNaN(stock) && (stock <= 0 || qty > stock)) shortageCount++;
                }
            });
            const summaryEl = document.getElementById('equSummaryCount');
            if (summaryEl) {
                summaryEl.textContent = itemCount + ' ' + EQU_I18N.items + ' · ' + EQU_I18N.total + ' ' + totalQty + ' ' + EQU_I18N.pcs;
            }
            const alertEl = document.getElementById('equShortageAlert');
            if (alertEl) {
                if (shortageCount > 0) {
                    alertEl.textContent = EQU_I18N.shortageSummary + ': ' + shortageCount + ' ' + EQU_I18N.items;
                    alertEl.classList.remove('d-none');
                } else {
                    alertEl.classList.add('d-none');
                }
            }
        }

        function updateRowStock(tr) {
            const idVal = (tr.querySelector('.equ-item-id')?.value || '').trim();
            const stockRaw = tr.getAttribute('data-stock');
            const stock = stockRaw !== null && stockRaw !== '' ? parseInt(stockRaw, 10) : NaN;
            const qty = parseInt(tr.querySelector('.equ-qty')?.value || '1', 10) || 1;
            const badge = tr.querySelector('.equ-stock-badge');
            if (!badge) return;
            if (!idVal || isNaN(stock)) {
                badge.innerHTML = '<span class="text-muted">-</span>';
                updateSummary();
                return;
            }
            if (stock <= 0 || qty > stock) {
                badge.innerHTML = `<span class="badge bg-warning text-dark">${stock} · ${escHtml(EQU_I18N.shortage)}</span>`;
            } else {
                badge.innerHTML = `<span class="mkt-pill mkt-pill-success">${stock} · ${escHtml(EQU_I18N.ready)}</span>`;
            }
            updateSummary();
        }

        function applyItemToRow(tr, item) {
            const label = (item.code ? '[' + item.code + '] ' : '') + (item.name || '-');
            const stockQty = parseInt(item.quantity || 0, 10);
            tr.setAttribute('data-stock', String(stockQty));
            const hidden = tr.querySelector('.equ-item-id');
            if (hidden) hidden.value = String(item.id);
            const lblEl = tr.querySelector('.equ-item-label');
            if (lblEl) {
                lblEl.textContent = label;
                lblEl.className = 'equ-item-label fw-semibold';
            }
            updateRowStock(tr);
        }

        function addRowFromItem(item) {
            const tbody = document.getElementById('equItemsTbody');
            if (!tbody) return;
            const stockQty = parseInt(item.quantity || 0, 10);
            const label = (item.code ? '[' + item.code + '] ' : '') + (item.name || '-');
            const tr = document.createElement('tr');
            tr.className = 'equ-row';
            tr.setAttribute('data-stock', String(stockQty));
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="items[${rowIdx}][stock_item_id]" class="equ-item-id" value="${item.id}">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="equ-item-label fw-semibold">${escHtml(label)}</span>
                        <button type="button" class="btn btn-xs btn-outline-primary text-nowrap equ-change-item">
                            <i class="ti ti-search me-1"></i>${escHtml(EQU_I18N.chooseBtn)}
                        </button>
                    </div>
                </td>
                <td class="text-center equ-stock-badge"></td>
                <td><input type="number" name="items[${rowIdx}][quantity]" min="1" class="form-control form-control-sm text-center equ-qty" value="1" required></td>
                <td><input type="text" name="items[${rowIdx}][unit]" class="form-control form-control-sm text-center" value="${escHtml(EQU_I18N.pcs)}"></td>
                <td><input type="text" name="items[${rowIdx}][remark]" class="form-control form-control-sm" placeholder="${escHtml(EQU_I18N.remarkPlaceholder)}"></td>
                <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger equ-del-row"><i class="ti ti-trash"></i></button></td>
            `;
            rowIdx++;
            tbody.appendChild(tr);
            updateRowStock(tr);
            syncEmptyHint();
        }

        const picker = window.MktEquipmentPicker
            ? window.MktEquipmentPicker.init('contractEquipmentPickerModal', ALL_STOCK_ITEMS, {
                onSelect: function (item) {
                    if (editingRow) {
                        applyItemToRow(editingRow, item);
                        editingRow = null;
                    } else {
                        addRowFromItem(item);
                    }
                },
            })
            : null;

        const whSelect = document.getElementById('equWarehouseSelect');
        function getSelectedWarehouseId() {
            return whSelect ? parseInt(whSelect.value || '0', 10) : 0;
        }

        const openPickerBtn = document.getElementById('equOpenPickerBtn');
        if (openPickerBtn && picker) {
            openPickerBtn.addEventListener('click', function () {
                editingRow = null;
                picker.open({ warehouseId: getSelectedWarehouseId() });
            });
        }

        document.addEventListener('click', function (e) {
            const changeBtn = e.target.closest('.equ-change-item');
            if (changeBtn && picker) {
                editingRow = changeBtn.closest('tr');
                picker.open({ warehouseId: getSelectedWarehouseId() });
                return;
            }
            const delBtn = e.target.closest('.equ-del-row');
            if (delBtn) {
                const tr = delBtn.closest('tr');
                if (tr) tr.remove();
                syncEmptyHint();
                updateSummary();
            }
        });

        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('equ-qty')) {
                const tr = e.target.closest('tr');
                if (tr) updateRowStock(tr);
            }
        });

        const form = document.getElementById('equRequisitionForm');
        if (form) {
            form.addEventListener('submit', function (e) {
                const rows = document.querySelectorAll('#equItemsTbody tr.equ-row');
                let hasEmptyRow = false;
                rows.forEach(function (tr) {
                    const idVal = (tr.querySelector('.equ-item-id')?.value || '').trim();
                    if (!idVal) hasEmptyRow = true;
                });
                if (hasEmptyRow) {
                    e.preventDefault();
                    alert(EQU_I18N.missingItemAlert);
                }
            });
        }

        document.querySelectorAll('#equItemsTbody tr.equ-row').forEach(updateRowStock);
        syncEmptyHint();
        updateSummary();
    })();
</script>
@endpush
