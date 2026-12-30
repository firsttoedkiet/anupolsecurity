@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบเบิก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-requisition.index') }}">{{ __('ใบเบิก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้าง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => 'stock-requisition.store', 'method' => 'post', 'id' => 'requisition-form']) }}
            <div class="card">
                <div class="card-header"><h5>{{ __('แบบฟอร์มใบเบิกเครื่องแบบและอุปกรณ์รักษาความปลอดภัย') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            {{ Form::label('requester_id', __('ชื่อผู้เบิก'), ['class' => 'form-label']) }}
                            @if ($selfOnly)
                                <input type="text" class="form-control" value="{{ Auth::user()->name }}" readonly>
                                <input type="hidden" name="requester_id" id="requester-id" value="{{ Auth::id() }}">
                            @else
                                @php
                                    $usersClean = collect($users ?? [])->reject(fn ($label, $key) => $key === '' || $key === null)->toArray();
                                @endphp
                                @include('partials.employee-select', [
                                    'name' => 'requester_id',
                                    'id' => 'requester-id',
                                    'users' => $usersClean,
                                    'selected' => old('requester_id'),
                                    'required' => true,
                                ])
                            @endif
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('requester_position', __('ตำแหน่ง'), ['class' => 'form-label']) }}
                            {{ Form::text('requester_position', null, ['class' => 'form-control', 'id' => 'requester-position']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('requester_affiliation', __('สังกัด'), ['class' => 'form-label']) }}
                            {{ Form::text('requester_affiliation', null, ['class' => 'form-control', 'id' => 'requester-affiliation']) }}
                        </div>
                        @include('stock-requisition.partials.scope-fields', ['req' => null])
                        <div class="form-group col-md-12">
                            <label class="form-label">{{ __('วัตถุประสงค์การใช้งาน') }}</label>
                            <div class="d-flex gap-3 flex-wrap">
                                @foreach (\App\Models\StockRequisition::$purposes as $key => $label)
                                    <div class="form-check">
                                        {{ Form::radio('purpose', $key, $key === 'operational', ['class' => 'form-check-input', 'id' => 'purpose_' . $key]) }}
                                        {{ Form::label('purpose_' . $key, __($label), ['class' => 'form-check-label']) }}
                                    </div>
                                @endforeach
                            </div>
                            <div class="form-group mt-2" id="purpose-other-group" style="display:none;">
                                {{ Form::text('purpose_other', null, ['class' => 'form-control', 'placeholder' => __('ระบุ')]) }}
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('warehouse_id', __('คลังที่เบิก'), ['class' => 'form-label']) }}
                            {{ Form::select('warehouse_id', ['' => __('Select')] + $warehouses, null, ['class' => 'form-control form-select basic-select', 'required' => true, 'id' => 'warehouse-id']) }}
                        </div>
                        <div class="form-group col-md-6">
                            <label for="condition-filter" class="form-label">{{ __('สภาพสินค้า') }}</label>
                            <select id="condition-filter" class="form-control form-select">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                @foreach (\App\Models\StockItem::$conditions as $conditionKey => $conditionLabel)
                                    <option value="{{ $conditionKey }}">{{ __($conditionLabel) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('requisition_date', __('วันเบิก'), ['class' => 'form-label']) }}
                            {{ Form::date('requisition_date', old('requisition_date', now()->format('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-6 mt-2">
                            {{ Form::label('delivery_method', __('ช่องทางจัดส่ง'), ['class' => 'form-label']) }}
                            {{ Form::select('delivery_method', ['' => __('Select')] + \App\Models\StockRequisition::$deliveryMethods, old('delivery_method'), ['class' => 'form-control form-select basic-select']) }}
                        </div>
                        <div class="form-group col-md-6 mt-2 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="hidden" name="allow_partial_issue" value="0">
                                <input class="form-check-input" type="checkbox" name="allow_partial_issue" id="allow_partial_issue" value="1" {{ old('allow_partial_issue') ? 'checked' : '' }}>
                                <label class="form-check-label" for="allow_partial_issue">{{ __('อนุญาตให้จ่ายสินค้าบางส่วนได้หากสต็อกไม่ครบ') }}</label>
                            </div>
                        </div>
                        @unless ($selfOnly)
                        <div class="form-group col-md-12 mt-2">
                            <input type="hidden" name="is_payroll_deductible" value="0">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_payroll_deductible" id="is-payroll-deductible" value="1" {{ old('is_payroll_deductible', '1') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="is-payroll-deductible">{{ __('คิดค่าชุดกับพนักงาน') }}</label>
                            </div>
                        </div>
                        @endunless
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
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('ลำดับ') }}</th>
                                    <th>{{ __('รหัสวัสดุ') }}</th>
                                    <th>{{ __('รายการ') }}</th>
                                    @if ($canManageStock ?? false)
                                        <th class="text-center">{{ __('จำนวนที่มี') }}</th>
                                    @endif
                                    <th>{{ __('จำนวน') }}</th>
                                    <th>{{ __('หน่วย') }}</th>
                                    <th>{{ __('ราคาขาย') }}</th>
                                    <th>{{ __('รวมเงิน') }}</th>
                                    @unless ($selfOnly)
                                        <th class="item-chargeable-cell text-center">{{ __('คิดเงินพนักงาน') }}</th>
                                    @endunless
                                    <th>{{ __('หมายเหตุ') }}</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-tbody">
                                <tr class="item-row">
                                    <td class="row-num">1</td>
                                    <td>
                                        <select name="items[0][stock_item_id]" class="form-control form-select item-select basic-select" required>
                                            <option value="">{{ __('Select') }}</option>
                                            @foreach ($stockItems as $si)
                                                @php
                                                    $siCond = $si->conditionKey();
                                                    $siCondLabel = $si->conditionLabel();
                                                @endphp
                                                <option value="{{ $si->id }}" data-warehouse="{{ $si->warehouse_id }}" data-scope="{{ $si->effectiveEquipmentScope() }}" data-name="{{ $si->name }}" data-code="{{ $si->equipment_code }}" data-condition="{{ $siCond }}" data-condition-label="{{ $siCondLabel }}" data-selling-price="{{ $si->effectiveGuardDeductPrice() }}" @if($canManageStock ?? false) data-quantity="{{ $si->quantity }}" @endif>{{ $si->equipment_code }} - {{ $si->name }}@if($si->size) ({{ $si->size }})@endif [{{ $siCondLabel }}]</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="item-name">-</td>
                                    @if ($canManageStock ?? false)
                                        <td class="text-center stock-qty">-</td>
                                    @endif
                                    <td><input type="number" name="items[0][quantity]" class="form-control qty-input" style="min-width:80px" min="1" value="1" required></td>
                                    <td><input type="text" name="items[0][unit]" class="form-control" value="{{ __('ชิ้น') }}" style="width:70px"></td>
                                    <td class="selling-price">0</td>
                                    <td class="row-total">0</td>
                                    @unless ($selfOnly)
                                        <td class="text-center item-chargeable-cell">
                                            <input type="hidden" name="items[0][is_chargeable]" value="0">
                                            <input type="checkbox" name="items[0][is_chargeable]" value="1" class="form-check-input item-chargeable-cb" checked>
                                        </td>
                                    @endunless
                                    <td><input type="text" name="items[0][remark]" class="form-control"></td>
                                    <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @include('stock-requisition.partials.payment-fields', ['req' => null])

            <div class="mb-3">
                <a href="{{ route('stock-requisition.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">{{ __('บันทึกแบบร่าง') }}</button>
                <button type="submit" name="submit_action" value="submit" class="btn btn-primary js-submit-requisition">
                    <i class="ti ti-send me-1"></i>{{ __('บันทึกและส่งใบเบิก') }}
                </button>
            </div>
            {{ Form::close() }}
        </div>
    </div>

    @include('stock-requisition.partials.submit-confirm')
    @include('stock-requisition.partials.scope-script', ['req' => null])

    @push('script-page')
    <script>
        var stockItems = {!! $stockItemsJson !!};
        var userDetails = {!! $userDetailsJson ?? '{}' !!};
        var selfOnly = {{ $selfOnly ? 'true' : 'false' }};
        var canManageStock = {{ !empty($canManageStock) ? 'true' : 'false' }};
        function initSrWarehouseRequesterSelect2() {
            if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                return;
            }
            var $form = $('#requisition-form');
            if (!$form.length) {
                return;
            }
            var placeholder = @json(__('Select'));

            function bindSelect2($sel) {
                if (!$sel.length || $sel.prop('tagName').toUpperCase() !== 'SELECT') {
                    return;
                }
                if ($sel.hasClass('select2-hidden-accessible')) {
                    $sel.select2('destroy');
                }
                $sel.select2({
                    width: '100%',
                    placeholder: placeholder,
                    allowClear: false,
                    dropdownParent: $form,
                });
            }

            bindSelect2($('#warehouse-id'));
        }
        function initSrItemSelect2($sel) {
            if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                return;
            }
            if (!$sel || !$sel.length || $sel.prop('tagName').toUpperCase() !== 'SELECT') {
                return;
            }
            var $form = $('#requisition-form');
            var placeholder = @json(__('Select'));
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $sel.select2({
                width: '100%',
                placeholder: placeholder,
                allowClear: false,
                dropdownParent: $form,
            });
        }
        $(function(){
            initSrWarehouseRequesterSelect2();
            // เบิกให้ตัวเอง: ช่องที่ระบบมีข้อมูลแล้วแก้ไม่ได้
            function setRequesterDetail(selector, value) {
                $(selector).val(value || '').prop('readonly', selfOnly && !!value);
            }
            function fillRequesterDetails(uid) {
                var d = userDetails[uid] || {};
                setRequesterDetail('#requester-position', d.position);
                setRequesterDetail('#requester-affiliation', d.affiliation);
            }
            $('#requester-id').on('change', function(){
                fillRequesterDetails($(this).val());
            });
            if (selfOnly) {
                fillRequesterDetails($('#requester-id').val());
            } else {
                $('#requester-id').trigger('change');
            }

            function updateRow($row) {
                var $sel = $row.find('.item-select');
                var $opt = $sel.find('option:selected');
                var qty = parseInt($row.find('.qty-input').val()) || 0;
                var sellPrice = parseFloat($opt.data('selling-price')) || 0;
                var stockQty = parseInt($opt.data('quantity')) || 0;
                var itemName = $opt.data('name') || '';
                var cond = $opt.data('condition') || '';
                var condLabel = $opt.data('condition-label') || '';
                if (itemName) {
                    var badgeClass = cond === 'second_hand' ? 'bg-warning text-dark' : 'bg-light text-dark border';
                    $row.find('.item-name').empty()
                        .append(document.createTextNode(itemName + ' '))
                        .append($('<span class="badge ' + badgeClass + ' ms-1"></span>').text(condLabel));
                } else {
                    $row.find('.item-name').text('-');
                }
                if (canManageStock) {
                    $row.find('.stock-qty').text($opt.val() ? stockQty : '-');
                }
                $row.find('.selling-price').text(AnupolMoney.format(sellPrice));
                $row.find('.row-total').text(AnupolMoney.format(qty * sellPrice));
            }
            function applyWarehouseFilterToItemSelects() {
                var wh = $('#warehouse-id').val();
                var wantedCondition = $('#condition-filter').val();
                $('.item-select').each(function () {
                    var $sel = $(this);
                    if ($sel.hasClass('select2-hidden-accessible')) {
                        $sel.select2('destroy');
                    }
                    var cur = $sel.val();
                    $sel.find('option').each(function () {
                        var $o = $(this);
                        if ($o.val() === '') {
                            return;
                        }
                        // รายการที่เลือกไว้แล้วไม่หายไปเมื่อเปลี่ยนตัวกรองสภาพ
                        var show = (!wh || $o.data('warehouse') == wh)
                            && [$('[name=requisition_scope]:checked').val() || 'personal', 'both'].includes($o.data('scope'))
                            && (!wantedCondition || $o.data('condition') === wantedCondition || $o.val() === cur);
                        $o.prop('disabled', !show);
                    });
                    if (cur) {
                        var $opt = $sel.find('option').filter(function () {
                            return String($(this).val()) === String(cur);
                        }).first();
                        if (!$opt.length || $opt.prop('disabled')) {
                            $sel.val('');
                        }
                    }
                    initSrItemSelect2($sel);
                });
                $('.item-select').trigger('change');
            }
            $(document).on('change', '.item-select', function(){ updateRow($(this).closest('tr')); });
            $(document).on('input', '.qty-input', function(){ updateRow($(this).closest('tr')); });
            $('#warehouse-id, #condition-filter').on('change', applyWarehouseFilterToItemSelects);
            applyWarehouseFilterToItemSelects();

            var rowIdx = 1;
            var defaultUnit = @json(__('ชิ้น'));
            $('#add-item-row').on('click', function(){
                var selPh = @json(__('Select'));
                var html = '<tr class="item-row"><td class="row-num">' + (rowIdx+1) + '</td>';
                html += '<td><select name="items['+rowIdx+'][stock_item_id]" class="form-control form-select item-select basic-select" required><option value="">' + selPh + '</option>';
                stockItems.forEach(function(s){
                    var condLabel = s.item_condition_label;
                    html += '<option value="'+s.id+'" data-warehouse="'+s.warehouse_id+'" data-scope="'+s.scope+'" data-name="'+s.name+'" data-code="'+s.code+'" data-condition="'+(s.item_condition||'new')+'" data-condition-label="'+condLabel+'" data-selling-price="'+(s.selling_price||0)+'"'+(canManageStock ? ' data-quantity="'+(s.quantity||0)+'"' : '')+'>'+s.code+' - '+s.name+' ['+condLabel+']</option>';
                });
                html += '</select></td><td class="item-name">-</td>' + (canManageStock ? '<td class="text-center stock-qty">-</td>' : '');
                html += '<td><input type="number" name="items['+rowIdx+'][quantity]" class="form-control qty-input" style="min-width:80px" min="1" value="1" required></td>';
                html += '<td><input type="text" name="items['+rowIdx+'][unit]" class="form-control" value="'+defaultUnit+'" style="width:70px"></td>';
                html += '<td class="selling-price">0</td><td class="row-total">0</td>';
                if (!selfOnly) {
                    var masterChecked = $('#is-payroll-deductible').length ? $('#is-payroll-deductible').is(':checked') : true;
                    html += '<td class="text-center item-chargeable-cell"><input type="hidden" name="items['+rowIdx+'][is_chargeable]" value="0"><input type="checkbox" name="items['+rowIdx+'][is_chargeable]" value="1" class="form-check-input item-chargeable-cb"'+(masterChecked ? ' checked' : '')+'></td>';
                }
                html += '<td><input type="text" name="items['+rowIdx+'][remark]" class="form-control"></td>';
                html += '<td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td></tr>';
                $('#items-tbody').append(html);
                applyWarehouseFilterToItemSelects();
                rowIdx++;
                $('.row-num').each(function(i){ $(this).text(i+1); });
            });

            $('input[name=purpose]').on('change', function(){ $('#purpose-other-group').toggle($(this).val()==='other'); });
            $('#is-payroll-deductible').on('change', function(){ $('.item-chargeable-cb').prop('checked', $(this).is(':checked')); });
            $(document).on('click', '.remove-row', function(e){
                e.preventDefault();
                if ($('#items-tbody .item-row').length > 1) {
                    var $tr = $(this).closest('tr');
                    var $s = $tr.find('.item-select');
                    if ($s.hasClass('select2-hidden-accessible')) {
                        $s.select2('destroy');
                    }
                    $tr.remove();
                    $('.row-num').each(function(i){ $(this).text(i+1); });
                }
            });
        });
    </script>
    @endpush
@endsection
