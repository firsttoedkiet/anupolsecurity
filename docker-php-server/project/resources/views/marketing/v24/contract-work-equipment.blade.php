@extends('layouts.app')
@section('page-title')
    {{ __('ใบเบิกอุปกรณ์เปิดหน่วยงาน (EQU)') }} — {{ $contract->contract_no }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.workspace') }}">{{ __('พื้นที่งานการตลาด') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.v24.contract.show', $contract->id) }}">{{ $contract->contract_no }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบเบิกอุปกรณ์ (EQU)') }}</li>
    </ul>
@endsection
@section('content')
    @php
        $selectedWarehouseId = old('warehouse_id', $linkedEqu?->warehouse_id ?? (collect($warehouses)->keys()->first(fn($k) => !empty($k)) ?? ''));
        $rowsToRender = !empty($prefilledRows) ? $prefilledRows : [['stock_item_id' => '', 'quantity' => 1, 'unit' => 'ชิ้น', 'remark' => '']];
        $isEquSent = !empty($linkedEqu);
    @endphp
    <div class="mkt-page">
    <div class="row justify-content-center">
        <div class="col-xl-11">
            <form method="POST" action="{{ route('marketing.workflow.contract.handoff-equipment', $contract->id) }}">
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

                        {{-- Real Stock Items Table --}}
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold small text-primary mb-0"><i class="ti ti-box me-1"></i> {{ __('รายการอุปกรณ์จากคลังสินค้า') }}</h6>
                                @if (!$isEquSent)
                                    <button type="button" id="equAddRowBtn" class="btn btn-sm btn-outline-primary">
                                        <i class="ti ti-plus me-1"></i> {{ __('เพิ่มรายการอุปกรณ์') }}
                                    </button>
                                @endif
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0" id="equItemsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('รายการอุปกรณ์ในคลัง (รหัส / ชื่อ)') }}</th>
                                            <th class="text-center" style="width:120px;">{{ __('คงเหลือในคลัง') }}</th>
                                            <th class="text-center" style="width:110px;">{{ __('จำนวนที่เบิก') }}</th>
                                            <th class="text-center" style="width:95px;">{{ __('หน่วยนับ') }}</th>
                                            <th style="width:200px;">{{ __('หมายเหตุ') }}</th>
                                            <th style="width:45px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rowsToRender as $idx => $r)
                                            <tr class="equ-row">
                                                <td>
                                                    <select name="items[{{ $idx }}][stock_item_id]" class="form-control form-control-sm basic-select equ-item-select" data-selected="{{ $r['stock_item_id'] ?? '' }}" required></select>
                                                </td>
                                                <td class="text-center equ-stock-badge">-</td>
                                                <td><input type="number" name="items[{{ $idx }}][quantity]" min="1" class="form-control form-control-sm text-center equ-qty" value="{{ $r['quantity'] ?? 1 }}" required></td>
                                                <td><input type="text" name="items[{{ $idx }}][unit]" class="form-control form-control-sm text-center" value="{{ $r['unit'] ?? __('ชิ้น') }}"></td>
                                                <td><input type="text" name="items[{{ $idx }}][remark]" class="form-control form-control-sm" value="{{ $r['remark'] ?? '' }}" placeholder="{{ __('หมายเหตุ') }}..."></td>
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
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top small">
                                <div class="text-muted">
                                    <i class="ti ti-info-circle me-1"></i> {{ __('หากจำนวนเบิกมากกว่าคงเหลือ แผนกการคลังสามารถสร้างใบขอซื้อ (Shortage PR) ต่อจากใบเบิกนี้ได้ทันที') }}
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="mkt-pill mkt-pill-muted" id="equSummaryCount">0 {{ __('รายการ') }} · {{ __('รวม') }} 0 {{ __('ชิ้น') }}</span>
                                    <span class="mkt-pill mkt-pill-danger d-none" id="equShortageAlert"></span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label">{{ __('หมายเหตุเพิ่มเติมถึงแผนกการคลัง') }}</label>
                            <textarea name="note" rows="2" class="form-control" placeholder="{{ __('ระบุวันนัดรับอุปกรณ์หรือรายละเอียดเพิ่มเติม...') }}">{{ old('note', $linkedEqu?->purpose_other ?? '') }}</textarea>
                        </div>
                        </fieldset>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <a href="{{ route('marketing.v24.contract.show', $contract->id) }}" class="btn btn-light border">{{ __('กลับหน้าสัญญา') }}</a>
                        <div class="d-flex gap-2">
                            @if ($isEquSent)
                                <a href="{{ route('stock-requisition.print', encrypt($linkedEqu->id)) }}" target="_blank" class="btn btn-outline-secondary">
                                    <i class="ti ti-printer me-1"></i> {{ __('พิมพ์ใบเบิก (ฟอร์มเดิม)') }}
                                </a>
                                <a href="{{ route('stock-requisition.show', encrypt($linkedEqu->id)) }}" class="btn btn-success">
                                    <i class="ti ti-package me-1"></i> {{ __('เปิดใบเบิกในระบบคลัง') }} ({{ $linkedEqu->requisition_no }})
                                </a>
                            @else
                                <button type="submit" class="btn btn-warning"><i class="ti ti-send me-1"></i> {{ __('ยืนยันและส่งใบเบิกอุปกรณ์ให้แผนกการคลัง') }}</button>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection
@push('script-page')
<script>
    (function () {
        const ALL_STOCK_ITEMS = @json($stockItemsJson);
        let rowIdx = $('#equItemsTable tbody tr').length;

        const EQU_I18N = {
            selectPrompt: @json('-- ' . __('เลือกอุปกรณ์จากคลัง (ไม่บังคับ)') . ' --'),
            inStock: @json(__('คงเหลือในคลัง')),
            items: @json(__('รายการ')),
            total: @json(__('รวม')),
            pcs: @json(__('ชิ้น')),
            shortagePrefix: @json(__('คงเหลือในคลัง')),
            shortageSuffix: @json(__('ไม่พอ')),
            remarkPlaceholder: @json(__('หมายเหตุ') . '...'),
        };

        function populateSelect($sel, warehouseId, selectedId) {
            const wId = parseInt(warehouseId || 0, 10);
            const filtered = wId > 0 ? ALL_STOCK_ITEMS.filter(i => i.warehouse_id === wId) : ALL_STOCK_ITEMS;
            const list = filtered.length > 0 ? filtered : ALL_STOCK_ITEMS;
            let html = '<option value="">' + EQU_I18N.selectPrompt + '</option>';
            list.forEach(item => {
                const label = (item.code ? '[' + item.code + '] ' : '') + item.name + ' (' + EQU_I18N.inStock + ': ' + item.quantity + ')';
                const sel = String(selectedId || '') === String(item.id) ? ' selected' : '';
                html += `<option value="${item.id}" data-stock="${item.quantity}"${sel}>${label}</option>`;
            });
            $sel.html(html);
            if (typeof refreshBasicSelectElement === 'function') {
                refreshBasicSelectElement($sel[0]);
            }
            updateRowStock($sel.closest('tr'));
        }

        function updateSummary() {
            let itemCount = 0;
            let totalQty = 0;
            let shortageCount = 0;
            $('#equItemsTable tbody tr').each(function () {
                const $sel = $(this).find('.equ-item-select');
                const $opt = $sel.find('option:selected');
                const val = $sel.val();
                const qty = parseInt($(this).find('.equ-qty').val() || 0, 10);
                const stock = parseInt($opt.data('stock'), 10);
                if (val) {
                    itemCount++;
                    if (!isNaN(qty) && qty > 0) totalQty += qty;
                    if (!isNaN(stock) && qty > stock) shortageCount++;
                }
            });
            $('#equSummaryCount').text(itemCount + ' ' + EQU_I18N.items + ' · ' + EQU_I18N.total + ' ' + totalQty + ' ' + EQU_I18N.pcs);
            const $alert = $('#equShortageAlert');
            if (shortageCount > 0) {
                $alert.text(EQU_I18N.shortageSuffix + ': ' + shortageCount + ' ' + EQU_I18N.items).removeClass('d-none');
            } else {
                $alert.addClass('d-none');
            }
        }

        function updateRowStock($tr) {
            const $opt = $tr.find('.equ-item-select option:selected');
            const stock = parseInt($opt.data('stock'), 10);
            const qty = parseInt($tr.find('.equ-qty').val() || 0, 10);
            const $badge = $tr.find('.equ-stock-badge');
            if (isNaN(stock)) {
                $badge.html('<span class="text-muted">-</span>');
                updateSummary();
                return;
            }
            if (qty > stock) {
                $badge.html(`<span class="mkt-pill mkt-pill-danger">${stock} (${EQU_I18N.shortageSuffix})</span>`);
            } else {
                $badge.html(`<span class="mkt-pill mkt-pill-success">${stock}</span>`);
            }
            updateSummary();
        }

        function refreshAllRows() {
            const wId = $('#equWarehouseSelect').val();
            $('#equItemsTable tbody tr').each(function () {
                const $sel = $(this).find('.equ-item-select');
                const current = $sel.val() || $sel.data('selected') || '';
                populateSelect($sel, wId, current);
            });
        }

        $('#equWarehouseSelect').on('change', refreshAllRows);
        $(document).on('change', '.equ-item-select', function () { updateRowStock($(this).closest('tr')); });
        $(document).on('input change', '.equ-qty', function () { updateRowStock($(this).closest('tr')); });

        $('#equAddRowBtn').on('click', function () {
            const wId = $('#equWarehouseSelect').val();
            const $tr = $(`<tr class="equ-row">
                <td><select name="items[${rowIdx}][stock_item_id]" class="form-control form-control-sm basic-select equ-item-select" required></select></td>
                <td class="text-center equ-stock-badge">-</td>
                <td><input type="number" name="items[${rowIdx}][quantity]" min="1" class="form-control form-control-sm text-center equ-qty" value="1" required></td>
                <td><input type="text" name="items[${rowIdx}][unit]" class="form-control form-control-sm text-center" value="${EQU_I18N.pcs}"></td>
                <td><input type="text" name="items[${rowIdx}][remark]" class="form-control form-control-sm" placeholder="${EQU_I18N.remarkPlaceholder}"></td>
                <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger equ-del-row"><i class="ti ti-trash"></i></button></td>
            </tr>`);
            rowIdx++;
            $('#equItemsTable tbody').append($tr);
            populateSelect($tr.find('.equ-item-select'), wId, '');
        });

        $(document).on('click', '.equ-del-row', function () {
            if ($('#equItemsTable tbody tr').length > 1) {
                $(this).closest('tr').remove();
                updateSummary();
            }
        });

        refreshAllRows();
    })();
</script>
@endpush
