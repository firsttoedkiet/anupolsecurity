@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบรับของ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('goods-receipt.index') }}">{{ __('ใบรับของ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้าง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => 'goods-receipt.store', 'method' => 'post', 'id' => 'gr-form', 'files' => true]) }}
            @php
                $resolvedParentGrId = old('parent_gr_id', $parentGrId ?? request('parent_gr_id'));
            @endphp
            @if (!empty($resolvedParentGrId))
                <input type="hidden" name="parent_gr_id" value="{{ (int) $resolvedParentGrId }}">
                <div class="alert alert-warning mb-3">
                    <i class="ti ti-truck-return me-1"></i>
                    {{ __('ใบรับของทดแทน อ้างอิงใบรับของเดิม') }}: #{{ (int) $resolvedParentGrId }}
                </div>
            @endif
            @if ($po)
                {{ Form::hidden('purchase_order_id', encrypt($po->id)) }}
                <div class="alert alert-info mb-3">
                    <i class="ti ti-info-circle"></i>
                    {{ __('อ้างอิงจากใบสั่งซื้อ') }}: {{ $po->reference_no ?? $po->document_no }}
                    <a href="{{ route('goods-receipt.create') }}" class="btn btn-sm btn-outline-secondary ms-2">{{ __('สร้างแบบปกติ') }}</a>
                </div>
            @endif
            <div class="card">
                <div class="card-header"><h5>{{ __('ใบรับของ') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            {{ Form::label('receipt_date', __('วันที่รับของ'), ['class' => 'form-label']) }}
                            {{ Form::date('receipt_date', date('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('received_by', __('ผู้รับของ'), ['class' => 'form-label']) }}
                            {{ Form::select('received_by', $users ?? [], null, ['class' => 'form-control form-select basic-select']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('warehouse_id', __('คลัง'), ['class' => 'form-label']) }}
                            {{ Form::select('warehouse_id', ['' => __('-- เลือก --')] + ($warehouses ?? []), null, ['class' => 'form-control form-select basic-select']) }}
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('notes', __('หมายเหตุ'), ['class' => 'form-label']) }}
                            {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('discrepancy_reason', __('เหตุผลรับของไม่ครบ/ผิดรายการ'), ['class' => 'form-label']) }}
                            {{ Form::textarea('discrepancy_reason', old('discrepancy_reason'), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('ระบุหากจำนวนรับจริงไม่ตรงกับยอดสั่ง')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('claim_note', __('บันทึกแจ้งเคลม'), ['class' => 'form-label']) }}
                            {{ Form::textarea('claim_note', old('claim_note'), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('ระบุรายละเอียดการเคลม (ถ้ามี)')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            <label for="invoice_no" class="form-label">{{ __('เลขที่ใบแจ้งหนี้ผู้ขาย') }}</label>
                            <input type="text" id="invoice_no" name="invoice_no" class="form-control" maxlength="100" value="{{ old('invoice_no') }}" placeholder="{{ __('เช่น INV-2026-001') }}">
                        </div>
                        <div class="form-group col-md-6">
                            @include('goods-receipt.partials.vendor-invoice-input', ['gr' => null, 'inputId' => 'vendor_invoice_attachment'])
                        </div>
                        <div class="form-group col-md-12">
                            <input type="hidden" name="is_claim_required" value="0">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" id="is_claim_required" name="is_claim_required" value="1" @checked(old('is_claim_required'))>
                                <label class="form-check-label" for="is_claim_required">{{ __('ต้องแจ้งเคลมสินค้า') }}</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col"><h4 class="card-title mb-0">{{ __('รายการสินค้าที่รับ') }}</h4></div>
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
                                    <th>{{ __('จำนวนที่สั่ง') }}</th>
                                    @if ($po)
                                    <th class="text-info">{{ __('จำนวนที่รับแล้ว') }}</th>
                                    <th class="text-primary">{{ __('คงเหลือ') }}</th>
                                    @endif
                                    <th>{{ __('จำนวนที่รับ') }}</th>
                                    <th>{{ __('เคลม') }}</th>
                                    <th>{{ __('พักตรวจสอบ (ไม่ผ่าน)') }}</th>
                                    <th>{{ __('ราคา/หน่วย') }}</th>
                                    <th>{{ __('จำนวนเงิน') }}</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-tbody">
                                @if ($po && $po->items->isNotEmpty())
                                    @foreach ($po->items as $idx => $item)
                                        @php
                                            $receivedSoFar = $receivedByPoItem[$item->id] ?? 0;
                                            $remaining = max(0, $item->quantity - $receivedSoFar);
                                        @endphp
                                        <tr class="item-row">
                                            <td class="row-num">{{ $idx + 1 }}</td>
                                            <td>
                                                <input type="hidden" name="items[{{ $idx }}][purchase_order_item_id]" value="{{ $item->id }}">
                                                <input type="text" name="items[{{ $idx }}][item_name]" class="form-control" required value="{{ $item->item_name }}">
                                            </td>
                                            <td><input type="text" name="items[{{ $idx }}][unit]" class="form-control" value="{{ $item->unit ?? __('ชิ้น') }}" style="width:80px" required></td>
                                            <td><input type="number" name="items[{{ $idx }}][order_quantity]" class="form-control" min="0" step="1" value="{{ (int) $item->quantity }}" style="width:90px" readonly></td>
                                            @if ($po)
                                            <td class="text-center align-middle">{{ number_format($receivedSoFar, 0) }}</td>
                                            <td class="text-center align-middle text-primary fw-bold">{{ number_format($remaining, 0) }}</td>
                                            @endif
                                            <td><input type="number" name="items[{{ $idx }}][received_quantity]" class="form-control qty-input" min="0" step="1" max="{{ (int) $remaining }}" value="{{ (int) $remaining }}" required style="width:90px" data-max="{{ (int) $remaining }}"></td>
                                            <td><input type="number" name="items[{{ $idx }}][claim_qty]" class="form-control" min="0" step="1" value="0" style="width:75px"></td>
                                            <td><input type="number" name="items[{{ $idx }}][quarantine_qty]" class="form-control" min="0" step="1" value="0" style="width:75px"></td>
                                            <td><input data-money-input type="number" name="items[{{ $idx }}][unit_price]" class="form-control price-input" min="0" step="0.01" value="{{ $item->unit_price }}" style="width:140px"></td>
                                            <td class="row-total">{{ number_format($remaining * $item->unit_price, 2) }}</td>
                                            <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr class="item-row">
                                        <td class="row-num">1</td>
                                        <td><input type="text" name="items[0][item_name]" class="form-control" required placeholder="{{ __('รายการสินค้า') }}"></td>
                                        <td><input type="text" name="items[0][unit]" class="form-control" value="{{ __('ชิ้น') }}" style="width:80px" required></td>
                                        <td><input type="number" name="items[0][order_quantity]" class="form-control" min="0" step="1" value="0" style="width:90px"></td>
                                        <td><input type="number" name="items[0][received_quantity]" class="form-control qty-input" min="0" step="1" value="1" required style="width:90px"></td>
                                        <td><input type="number" name="items[0][claim_qty]" class="form-control" min="0" step="1" value="0" style="width:75px"></td>
                                        <td><input type="number" name="items[0][quarantine_qty]" class="form-control" min="0" step="1" value="0" style="width:75px"></td>
                                        <td><input data-money-input type="number" name="items[0][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" style="width:140px"></td>
                                        <td class="row-total">0.00</td>
                                        <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h5></div>
                <div class="card-body">
                    <p class="text-muted small mb-3">{{ __('ไม่ต้องเซ็นก็ได้') }} {{ __('ถ้าผู้รับของกดยืนยันเอง ระบบใช้ลายเซ็นในโปรไฟล์ ถ้าไม่มีลายเซ็นจะแสดงชื่อแทน') }}</p>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">{{ __('ลงชื่อผู้รับของ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'receiver', 'existingPath' => null])
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <a href="{{ $po ? route('goods-receipt.create-from-po') : route('goods-receipt.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">{{ __('บันทึกแบบร่าง') }}</button>
                    @can('edit goods receipt')
                        <button type="submit" name="submit_action" value="confirm" class="btn btn-primary">{{ __('บันทึกและยืนยันรับของ') }}</button>
                    @endcan
                </div>
            </div>
            {{ Form::close() }}
        </div>
    </div>

    @push('script-page')
    <script>
        $(function(){
            function updateRow($row) {
                var qty = parseFloat($row.find('.qty-input').val()) || 0;
                var price = parseFloat($row.find('.price-input').val()) || 0;
                $row.find('.row-total').text(AnupolMoney.format(qty * price));
            }
            $(document).on('change input', '.qty-input, .price-input', function(){ updateRow($(this).closest('tr')); });

            var rowIdx = {{ $po && $po->items->isNotEmpty() ? $po->items->count() : 1 }};
            var defaultUnit = @json(__('ชิ้น'));
            $('#add-item-row').on('click', function(){
                var html = '<tr class="item-row"><td class="row-num">' + (rowIdx+1) + '</td>';
                html += '<td><input type="text" name="items['+rowIdx+'][item_name]" class="form-control" required></td>';
                html += '<td><input type="text" name="items['+rowIdx+'][unit]" class="form-control" value="'+defaultUnit+'" style="width:80px" required></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][order_quantity]" class="form-control" min="0" step="1" value="0" style="width:90px"></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][received_quantity]" class="form-control qty-input" min="0" step="1" value="1" required style="width:90px"></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][claim_qty]" class="form-control" min="0" step="1" value="0" style="width:75px"></td>';
                html += '<td><input type="number" name="items['+rowIdx+'][quarantine_qty]" class="form-control" min="0" step="1" value="0" style="width:75px"></td>';
                html += '<td><input data-money-input type="number" name="items['+rowIdx+'][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" style="width:140px"></td>';
                html += '<td class="row-total">0.00</td>';
                html += '<td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td></tr>';
                $('#items-tbody').append(html);
                rowIdx++;
                $('.row-num').each(function(i){ $(this).text(i+1); });
            });

            $(document).on('click', '.remove-row', function(e){
                e.preventDefault();
                if ($('#items-tbody .item-row').length > 1) {
                    $(this).closest('tr').remove();
                    $('.row-num').each(function(i){ $(this).text(i+1); });
                }
            });
        });
    </script>
    @endpush
@endsection
