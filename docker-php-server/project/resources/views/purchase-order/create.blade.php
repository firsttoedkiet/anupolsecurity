@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-order.index') }}">{{ __('ใบสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้าง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => 'purchase-order.store', 'method' => 'post', 'id' => 'po-form']) }}
            @if ($pr)
                {{ Form::hidden('purchase_request_id', encrypt($pr->id)) }}
                <div class="alert alert-info mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>
                        <i class="ti ti-info-circle"></i>
                        {{ __('อ้างอิงจากใบขอสั่งซื้อ') }}: {{ $pr->reference_no ?? $pr->document_no }}
                    </span>
                    @include('purchase-order.partials.pr-preview-button', ['previewPr' => $pr])
                </div>
            @endif
            <div class="card">
                <div class="card-header"><h5>{{ __('ใบสั่งซื้อ') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('to', __('ถึง'), ['class' => 'form-label']) }}
                            {{ Form::text('to', $pr->department ?? null, ['class' => 'form-control', 'required' => true, 'placeholder' => __('ถึง')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('vendor_id', __('ผู้ขาย (Vendor)'), ['class' => 'form-label']) }}
                            {{ Form::select('vendor_id', ['' => __('-- เลือกผู้ขาย --')] + ($vendors ?? []), old('vendor_id', request('vendor_id')), ['class' => 'form-control form-select basic-select', 'id' => 'po_vendor_id']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('order_date', __('วันที่'), ['class' => 'form-label']) }}
                            {{ Form::date('order_date', date('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        @unless ($pr)
                        {{-- เปิดฟอร์มโดยไม่มี PR ได้เฉพาะ PO ฉุกเฉิน --}}
                        <div class="form-group col-md-12" id="po-emergency-reason-wrap">
                            <input type="hidden" name="is_emergency" value="1">
                            <div class="alert alert-warning mb-2">{{ __('ใบสั่งซื้อฉุกเฉินโดยไม่มี PR ต้องระบุเหตุผลและให้ผู้บริหารอนุมัติย้อนหลัง') }}</div>
                            {{ Form::label('emergency_reason', __('เหตุผลฉุกเฉิน'), ['class' => 'form-label']) }} <span class="text-danger">*</span>
                            {{ Form::textarea('emergency_reason', old('emergency_reason'), ['class' => 'form-control', 'rows' => 2, 'required' => 'required', 'id' => 'po_emergency_reason', 'placeholder' => __('ระบุเหตุผลความจำเป็นเร่งด่วน')]) }}
                        </div>
                        @endunless
                        <div class="form-group col-md-6">
                            <label class="form-label d-block">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}</label>
                            <input type="hidden" name="is_vat_applicable" value="0">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" id="po_is_vat" name="is_vat_applicable" value="1" @checked(old('is_vat_applicable', isset($pr) ? $pr->is_vat_applicable : true))>
                                <label class="form-check-label" for="po_is_vat">{{ __('คิด VAT สำหรับใบนี้') }}</label>
                            </div>
                            <small class="text-muted">
                                {{ __('อัตรา :rate% (ตั้งค่าที่ VAT_RATE)', ['rate' => number_format((float) config('vat.rate', 0.07) * 100, 0)]) }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col"><h4 class="card-title mb-0">{{ __('รายการสินค้า') }}</h4></div>
                        <div class="col-auto">
                            <a href="javascript:void(0)" class="btn btn-secondary btn-sm" id="add-item-row"><i class="ti ti-plus"></i></a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('ลำดับ') }}</th>
                                    <th style="min-width: 280px;">{{ __('รายการสินค้า') }}</th>
                                    <th>{{ __('หน่วยนับ') }}</th>
                                    <th>{{ __('จำนวน') }}</th>
                                    <th>{{ __('ราคา/หน่วย') }}</th>
                                    <th>{{ __('จำนวนเงิน') }}</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-tbody">
                                @if ($pr && $pr->items->isNotEmpty())
                                    @foreach ($pr->items as $idx => $item)
                                        <tr class="item-row">
                                            <td class="row-num">{{ $idx + 1 }}</td>
                                            <td class="wh-item-select-cell">
                                                <select name="items[{{ $idx }}][stock_item_id]" class="form-control form-select form-select-sm mb-1 stock-item-select basic-select">
                                                    <option value="">{{ __('-- เลือกสินค้า --') }}</option>
                                                    @foreach ($stockItems ?? [] as $si)
                                                        @php $siLabel = trim($si->name . ($si->size ? ' (' . $si->size . ')' : '')); @endphp
                                                        <option value="{{ $si->id }}" data-name="{{ $siLabel }}" @selected((int) $item->stock_item_id === (int) $si->id)>
                                                            {{ $si->equipment_code }} - {{ $siLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="d-flex gap-1 align-items-center">
                                                    <input type="text" name="items[{{ $idx }}][item_name]" class="form-control form-control-sm item-name-input" required value="{{ $item->item_name }}">
                                                    <button type="button" class="btn btn-outline-info btn-sm btn-compare-price text-nowrap" data-stock-item-id="{{ $item->stock_item_id }}" title="{{ __('เปรียบเทียบราคาผู้ขาย') }}">
                                                        <i class="ti ti-chart-bar"></i> {{ __('เปรียบเทียบราคา') }}
                                                    </button>
                                                </div>
                                            </td>
                                            <td><input type="text" name="items[{{ $idx }}][unit]" class="form-control" value="{{ $item->unit ?? __('ชิ้น') }}" style="width:80px" required></td>
                                            <td><input type="number" name="items[{{ $idx }}][quantity]" class="form-control qty-input" min="1" step="1" value="{{ (int) $item->quantity }}" required style="width:90px"></td>
                                            <td><input data-money-input type="number" name="items[{{ $idx }}][unit_price]" class="form-control price-input" min="0" step="0.01" value="{{ $item->unit_price }}" required style="width:140px"></td>
                                            <td class="row-total text-end wh-num">{{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                                            <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr class="item-row">
                                        <td class="row-num">1</td>
                                        <td class="wh-item-select-cell">
                                            <select name="items[0][stock_item_id]" class="form-control form-select form-select-sm mb-1 stock-item-select basic-select">
                                                <option value="">{{ __('-- เลือกสินค้า --') }}</option>
                                                @foreach ($stockItems ?? [] as $si)
                                                    @php $siLabel = trim($si->name . ($si->size ? ' (' . $si->size . ')' : '')); @endphp
                                                    <option value="{{ $si->id }}" data-name="{{ $siLabel }}">
                                                        {{ $si->equipment_code }} - {{ $siLabel }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="d-flex gap-1 align-items-center">
                                                <input type="text" name="items[0][item_name]" class="form-control form-control-sm item-name-input" required placeholder="{{ __('รายการสินค้า') }}">
                                                <button type="button" class="btn btn-outline-info btn-sm btn-compare-price text-nowrap" data-stock-item-id="" title="{{ __('เปรียบเทียบราคาผู้ขาย') }}">
                                                    <i class="ti ti-chart-bar"></i> {{ __('เปรียบเทียบราคา') }}
                                                </button>
                                            </div>
                                        </td>
                                        <td><input type="text" name="items[0][unit]" class="form-control" value="{{ __('ชิ้น') }}" style="width:80px" required></td>
                                        <td><input type="number" name="items[0][quantity]" class="form-control qty-input" min="1" step="1" value="1" required style="width:90px"></td>
                                        <td><input data-money-input type="number" name="items[0][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" required style="width:140px"></td>
                                        <td class="row-total text-end wh-num">0.00</td>
                                        <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 text-end">
                        <div class="table-responsive">
                        <table class="table table-sm table-borderless ms-auto mb-0" style="width:auto;max-width:400px;">
                            <tbody>
                                <tr>
                                    <td class="text-end">{{ __('รวมเงิน (ก่อน VAT)') }}</td>
                                    <td class="text-end fw-medium" id="po-subtotal">0.00</td>
                                </tr>
                                <tr id="po-vat-row" class="d-none">
                                    <td class="text-end">{{ __('ภาษีมูลค่าเพิ่ม') }} (<span id="po-vat-pct">{{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}</span>%)</td>
                                    <td class="text-end fw-medium" id="po-vat-amt">0.00</td>
                                </tr>
                                <tr class="border-top">
                                    <td class="text-end fw-bold">{{ __('จำนวนเงินสุทธิ') }}</td>
                                    <td class="text-end fw-bold" id="po-net">0.00</td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>{{ __('รายละเอียดเพิ่มเติม') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('delivery_date', __('กำหนดส่งสินค้า'), ['class' => 'form-label']) }}
                            {{ Form::date('delivery_date', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('delivery_location', __('สถานที่ส่งสินค้า'), ['class' => 'form-label']) }}
                            {{ Form::text('delivery_location', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('payment_term_type', __('ประเภทการชำระเงิน'), ['class' => 'form-label']) }}
                            <select name="payment_term_type" id="po_payment_term_type" class="form-control basic-select">
                                <option value="credit" @selected(old('payment_term_type', 'credit') === 'credit')>{{ __('เครดิต (วางบิลภายหลัง)') }}</option>
                                <option value="cod" @selected(old('payment_term_type', 'credit') === 'cod')>{{ __('ชำระเมื่อรับสินค้า (COD)') }}</option>
                            </select>
                        </div>
                        <div class="form-group col-md-2 {{ old('payment_term_type', 'credit') === 'credit' ? '' : 'd-none' }}" id="po-credit-days-wrap">
                            {{ Form::label('credit_days', __('จำนวนวันเครดิต'), ['class' => 'form-label']) }}
                            {{ Form::number('credit_days', old('credit_days', 30), ['class' => 'form-control', 'id' => 'po_credit_days', 'min' => 0, 'max' => 365, 'step' => 1]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('payment_terms', __('เงื่อนไขในการชำระเงิน'), ['class' => 'form-label']) }}
                            {{ Form::text('payment_terms', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('proposer', __('ผู้เสนอการสั่งซื้อ'), ['class' => 'form-label']) }}
                            {{ Form::text('proposer', $pr->requester_name ?? null, ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('store_address', __('ที่ตั้ง'), ['class' => 'form-label']) }}
                            {{ Form::text('store_address', null, ['class' => 'form-control', 'placeholder' => __('ที่ตั้ง')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('store_phone', __('เบอร์โทร'), ['class' => 'form-label']) }}
                            {{ Form::text('store_phone', null, ['class' => 'form-control', 'placeholder' => __('เบอร์โทร')]) }}
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('notes', __('หมายเหตุ'), ['class' => 'form-label']) }}
                            {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <a href="{{ route('purchase-order.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">{{ __('บันทึกแบบร่าง') }}</button>
                    @can('edit purchase order')
                        <button type="submit" name="submit_action" value="submit" class="btn btn-primary">{{ __('บันทึกและส่งใบสั่งซื้อ') }}</button>
                    @endcan
                </div>
            </div>
            {{ Form::close() }}
        </div>
    </div>
    @if ($pr)
        @include('purchase-order.partials.pr-preview-modal')
    @endif

    <div class="modal fade" id="priceCompareModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('เปรียบเทียบราคาผู้ขาย') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="priceCompareBody"></div>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        var poVatRate = {{ (float) config('vat.rate', 0.07) }};
        $(function(){
            function recalcPoTotals() {
                var sub = 0;
                $('.item-row').each(function () {
                    var q = parseFloat($(this).find('.qty-input').val()) || 0;
                    var p = parseFloat($(this).find('.price-input').val()) || 0;
                    sub += q * p;
                });
                sub = Math.round(sub * 100) / 100;
                var vatOn = $('#po_is_vat').is(':checked');
                var vat = vatOn ? Math.round(sub * poVatRate * 100) / 100 : 0;
                var net = Math.round((sub + vat) * 100) / 100;
                $('#po-subtotal').text(AnupolMoney.format(sub));
                $('#po-vat-amt').text(AnupolMoney.format(vat));
                $('#po-net').text(AnupolMoney.format(net));
                $('#po-vat-row').toggleClass('d-none', !vatOn);
            }
            $('#po_is_vat').on('change', recalcPoTotals);
            function togglePoCreditDays() {
                var isCredit = $('#po_payment_term_type').val() === 'credit';
                $('#po-credit-days-wrap').toggleClass('d-none', !isCredit);
            }
            $('#po_payment_term_type').on('change', togglePoCreditDays);
            togglePoCreditDays();
            var poStockItemsOptionsHtml = @json(
                '<option value="">' . e(__('-- เลือกสินค้า --')) . '</option>' .
                collect($stockItems ?? [])->map(function ($si) {
                    $label = trim($si->name . ($si->size ? ' (' . $si->size . ')' : ''));
                    return '<option value="' . e($si->id) . '" data-name="' . e($label) . '">' . e($si->equipment_code . ' - ' . $label) . '</option>';
                })->implode('')
            );
            function fetchVendorItemPrice($row) {
                var vendorId = $('#po_vendor_id').val();
                var itemId = $row.find('.stock-item-select').val();
                if (!vendorId || !itemId) {
                    return;
                }
                var url = '{{ url('vendors') }}/' + vendorId + '/item-price/' + itemId;
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (data && data.unit_price !== null && data.unit_price !== undefined) {
                            $row.find('.price-input').val(Number(data.unit_price).toFixed(2));
                            updateRow($row);
                        }
                    })
                    .catch(function () {});
            }
            $('#po_vendor_id').on('change', function () {
                $('.item-row').each(function () {
                    fetchVendorItemPrice($(this));
                });
            });
            $(document).on('change', '.stock-item-select', function () {
                var $select = $(this);
                var $row = $select.closest('tr');
                var itemId = $select.val();
                var itemName = $select.find('option:selected').data('name') || '';
                $row.find('.btn-compare-price').attr('data-stock-item-id', itemId || '');
                if (itemName) {
                    $row.find('.item-name-input').val(itemName);
                }
                fetchVendorItemPrice($row);
            });
            $(document).on('click', '.btn-compare-price', function () {
                var $row = $(this).closest('tr');
                var itemId = $row.find('.stock-item-select').val() || $(this).attr('data-stock-item-id');
                if (!itemId) {
                    alert('{{ __('กรุณาเลือกสินค้าก่อนเปรียบเทียบราคา') }}');
                    return;
                }
                var url = '{{ url('purchase-order/compare-prices') }}/' + itemId;
                $('#priceCompareBody').html('<div class="text-muted text-center py-3">{{ __('กำลังโหลด...') }}</div>');
                var modal = new bootstrap.Modal(document.getElementById('priceCompareModal'));
                modal.show();
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        var rows = (data.vendors || []);
                        if (!rows.length) {
                            $('#priceCompareBody').html('<div class="text-muted text-center py-3">{{ __('ยังไม่มีข้อมูลเปรียบเทียบราคา') }}</div>');
                            return;
                        }
                        var html = '<table class="table table-sm table-bordered mb-0"><thead><tr><th>{{ __('ผู้ขาย') }}</th><th class="text-end">{{ __('ราคาต่ำสุด') }}</th><th class="text-end">{{ __('ราคาล่าสุด') }}</th><th>{{ __('สั่งซื้อล่าสุด') }}</th></tr></thead><tbody>';
                        rows.forEach(function (v) {
                            html += '<tr><td>' + v.vendor_name + '</td><td class="text-end">' + AnupolMoney.format(v.lowest_price) + '</td><td class="text-end">' + AnupolMoney.format(v.latest_price) + '</td><td>' + (v.last_order_date || '-') + '</td></tr>';
                        });
                        html += '</tbody></table>';
                        $('#priceCompareBody').html(html);
                    })
                    .catch(function () {
                        $('#priceCompareBody').html('<div class="text-danger text-center py-3">{{ __('ไม่สามารถโหลดข้อมูลราคาได้') }}</div>');
                    });
            });
            function updateRow($row) {
                var qty = parseFloat($row.find('.qty-input').val()) || 0;
                var price = parseFloat($row.find('.price-input').val()) || 0;
                $row.find('.row-total').text(AnupolMoney.format(qty * price));
                recalcPoTotals();
            }
            $(document).on('change input', '.qty-input, .price-input', function(){ updateRow($(this).closest('tr')); });

            var rowIdx = {{ $pr && $pr->items->isNotEmpty() ? $pr->items->count() : 1 }};
            var defaultUnit = @json(__('ชิ้น'));
            $('#add-item-row').on('click', function(){
                var html = '<tr class="item-row"><td class="row-num">' + (rowIdx+1) + '</td>';
                html += '<td class="wh-item-select-cell">';
                html += '<select name="items['+rowIdx+'][stock_item_id]" class="form-control form-select form-select-sm mb-1 stock-item-select basic-select">' + poStockItemsOptionsHtml + '</select>';
                html += '<div class="d-flex gap-1 align-items-center">';
                html += '<input type="text" name="items['+rowIdx+'][item_name]" class="form-control form-control-sm item-name-input" required placeholder="{{ __('รายการสินค้า') }}">';
                html += '<button type="button" class="btn btn-outline-info btn-sm btn-compare-price text-nowrap" data-stock-item-id="" title="{{ __('เปรียบเทียบราคาผู้ขาย') }}"><i class="ti ti-chart-bar"></i> {{ __('เปรียบเทียบราคา') }}</button>';
                html += '</div></td>';
                html += '<td><input type="text" name="items['+rowIdx+'][unit]" class="form-control" value="'+defaultUnit+'" style="width:80px" required></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][quantity]" class="form-control qty-input" min="1" step="1" value="1" required style="width:90px"></td>';
                html += '<td><input data-money-input type="number" name="items['+rowIdx+'][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" required style="width:140px"></td>';
                html += '<td class="row-total text-end wh-num">0.00</td>';
                html += '<td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td></tr>';
                var $newRow = $(html);
                $('#items-tbody').append($newRow);
                $newRow.find('select.basic-select').each(function () {
                    if (typeof refreshBasicSelectElement === 'function') {
                        refreshBasicSelectElement(this);
                    }
                });
                rowIdx++;
                $('.row-num').each(function(i){ $(this).text(i+1); });
                recalcPoTotals();
            });

            $(document).on('click', '.remove-row', function(e){
                e.preventDefault();
                if ($('#items-tbody .item-row').length > 1) {
                    $(this).closest('tr').remove();
                    $('.row-num').each(function(i){ $(this).text(i+1); });
                    recalcPoTotals();
                }
            });
            recalcPoTotals();
        });
    </script>
    @endpush
@endsection
