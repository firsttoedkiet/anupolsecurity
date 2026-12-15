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
                <div class="alert alert-info mb-3">
                    <i class="ti ti-info-circle"></i>
                    {{ __('อ้างอิงจากใบขอสั่งซื้อ') }}: {{ $pr->reference_no ?? $pr->document_no }}
                    <a href="{{ route('purchase-order.create') }}" class="btn btn-sm btn-outline-secondary ms-2">{{ __('สร้างแบบปกติ') }}</a>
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
                            {{ Form::label('order_date', __('วันที่'), ['class' => 'form-label']) }}
                            {{ Form::date('order_date', $pr->request_date ?? date('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                        </div>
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
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('ลำดับ') }}</th>
                                    <th>{{ __('รายการสินค้า') }}</th>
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
                                            <td>
                                                @if ($item->stock_item_id)
                                                    <input type="hidden" name="items[{{ $idx }}][stock_item_id]" value="{{ $item->stock_item_id }}">
                                                @endif
                                                <input type="text" name="items[{{ $idx }}][item_name]" class="form-control" required value="{{ $item->item_name }}">
                                            </td>
                                            <td><input type="text" name="items[{{ $idx }}][unit]" class="form-control" value="{{ $item->unit ?? 'ชิ้น' }}" style="width:80px" required></td>
                                            <td><input type="number" name="items[{{ $idx }}][quantity]" class="form-control qty-input" min="0.01" step="0.01" value="{{ $item->quantity }}" required style="width:90px"></td>
                                            <td><input type="number" name="items[{{ $idx }}][unit_price]" class="form-control price-input" min="0" step="0.01" value="{{ $item->unit_price }}" required style="width:100px"></td>
                                            <td class="row-total">{{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                                            <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr class="item-row">
                                        <td class="row-num">1</td>
                                        <td><input type="text" name="items[0][item_name]" class="form-control" required placeholder="{{ __('รายการสินค้า') }}"></td>
                                        <td><input type="text" name="items[0][unit]" class="form-control" value="ชิ้น" style="width:80px" required></td>
                                        <td><input type="number" name="items[0][quantity]" class="form-control qty-input" min="0.01" step="0.01" value="1" required style="width:90px"></td>
                                        <td><input type="number" name="items[0][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" required style="width:100px"></td>
                                        <td class="row-total">0.00</td>
                                        <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 text-end">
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

            <div class="mb-3">
                <a href="{{ $pr ? route('purchase-order.create-from-pr') : route('purchase-order.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                {{ Form::submit(__('บันทึก'), ['class' => 'btn btn-secondary']) }}
            </div>
            {{ Form::close() }}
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
                $('#po-subtotal').text(sub.toFixed(2));
                $('#po-vat-amt').text(vat.toFixed(2));
                $('#po-net').text(net.toFixed(2));
                $('#po-vat-row').toggleClass('d-none', !vatOn);
            }
            $('#po_is_vat').on('change', recalcPoTotals);
            function updateRow($row) {
                var qty = parseFloat($row.find('.qty-input').val()) || 0;
                var price = parseFloat($row.find('.price-input').val()) || 0;
                $row.find('.row-total').text((qty * price).toFixed(2));
                recalcPoTotals();
            }
            $(document).on('change input', '.qty-input, .price-input', function(){ updateRow($(this).closest('tr')); });

            var rowIdx = {{ $pr && $pr->items->isNotEmpty() ? $pr->items->count() : 1 }};
            $('#add-item-row').on('click', function(){
                var html = '<tr class="item-row"><td class="row-num">' + (rowIdx+1) + '</td>';
                html += '<td><input type="text" name="items['+rowIdx+'][item_name]" class="form-control" required></td>';
                html += '<td><input type="text" name="items['+rowIdx+'][unit]" class="form-control" value="ชิ้น" style="width:80px" required></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][quantity]" class="form-control qty-input" min="0.01" step="0.01" value="1" required style="width:90px"></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" required style="width:100px"></td>';
                html += '<td class="row-total">0.00</td>';
                html += '<td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td></tr>';
                $('#items-tbody').append(html);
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
