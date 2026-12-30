@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขใบขอสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-request.index') }}">{{ __('ใบขอสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('แก้ไข') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => ['purchase-request.update', encrypt($pr->id)], 'method' => 'put', 'id' => 'pr-form']) }}
            <div class="card">
                <div class="card-header"><h5>{{ __('ใบขอสั่งซื้อ') }} - {{ $pr->document_no }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('department', __('แผนกที่ขอซื้อ'), ['class' => 'form-label']) }}
                            {{ Form::text('department', $pr->department, ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('requester_id', __('ผู้ขอซื้อ'), ['class' => 'form-label']) }}
                            @php
                                $usersClean = collect($users ?? [])->reject(fn ($label, $key) => $key === '' || $key === null)->toArray();
                            @endphp
                            @include('partials.employee-select', [
                                'name' => 'requester_id',
                                'id' => 'requester_id',
                                'users' => $usersClean,
                                'selected' => old('requester_id', $pr->requester_id),
                                'required' => true,
                            ])
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('document_no', __('เลขเอกสาร'), ['class' => 'form-label']) }}
                            <input type="text" class="form-control" value="{{ $pr->document_no }}" readonly>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('reference_no', __('เลขที่'), ['class' => 'form-label']) }}
                            <input type="text" class="form-control" value="{{ $pr->reference_no ?? $pr->document_no }}" readonly>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('request_date', __('วันที่ขอซื้อ'), ['class' => 'form-label']) }}
                            {{ Form::date('request_date', $pr->request_date?->format('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="form-group col-12">
                            {{ Form::label('purchase_reason', __('เหตุผลในการจัดซื้อ'), ['class' => 'form-label']) }}
                            {{ Form::textarea('purchase_reason', old('purchase_reason', $pr->purchase_reason), ['class' => 'form-control', 'rows' => 2, 'maxlength' => 1000, 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-6">
                            <label class="form-label d-block">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}</label>
                            <input type="hidden" name="is_vat_applicable" value="0">
                            <div class="form-check form-switch">
                                <input type="checkbox" class="form-check-input" id="pr_is_vat" name="is_vat_applicable" value="1" @checked(old('is_vat_applicable', $pr->is_vat_applicable))>
                                <label class="form-check-label" for="pr_is_vat">{{ __('คิด VAT สำหรับใบนี้') }}</label>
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
                                    <th>{{ __('รหัสวัสดุ') }}</th>
                                    <th>{{ __('รายการ') }}</th>
                                    <th>{{ __('จำนวน') }}</th>
                                    <th>{{ __('หน่วย') }}</th>
                                    <th>{{ __('ราคา/หน่วย') }}</th>
                                    <th>{{ __('วันที่ต้องการ') }}</th>
                                    <th>{{ __('รวมเงิน') }}</th>
                                    <th width="40"></th>
                                </tr>
                            </thead>
                            <tbody id="items-tbody">
                                @foreach ($pr->items as $idx => $item)
                                    <tr class="item-row">
                                        <td class="row-num">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="d-flex gap-1 align-items-center">
                                                <select name="items[{{ $idx }}][stock_item_id]" class="form-control form-select item-select flex-grow-1 basic-select" required>
                                                    <option value="">{{ __('Select') }}</option>
                                                    @foreach ($stockItems as $si)
                                                        <option value="{{ $si->id }}" data-name="{{ $si->name }}@if($si->size) ({{ $si->size }})@endif" data-price="{{ $si->unit_price }}" {{ ($item->stock_item_id ?? 0) == $si->id ? 'selected' : '' }}>{{ $si->equipment_code }} - {{ $si->name }}@if($si->size) ({{ $si->size }})@endif</option>
                                                    @endforeach
                                                </select>
                                                @if(isset($canCreateStock) && $canCreateStock)
                                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-create-stock" title="{{ __('สร้างวัสดุใหม่') }}"><i class="ti ti-plus"></i></button>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="item-name">{{ $item->item_name }}</td>
                                        <td><input type="number" name="items[{{ $idx }}][quantity]" class="form-control qty-input" min="1" step="1" value="{{ (int) $item->quantity }}" required style="width:90px"></td>
                                        <td><input type="text" name="items[{{ $idx }}][unit]" class="form-control" value="{{ $item->unit ?? __('ชิ้น') }}" style="width:70px"></td>
                                        <td><input data-money-input type="number" name="items[{{ $idx }}][unit_price]" class="form-control price-input" min="0" step="0.01" value="{{ $item->unit_price }}" required style="width:140px"></td>
                                        <td><input type="date" name="items[{{ $idx }}][required_date]" class="form-control" value="{{ $item->required_date?->format('Y-m-d') }}" required style="width:150px"></td>
                                        <td class="row-total">{{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                                        <td><a href="#" class="text-danger remove-row"><i data-feather="trash-2"></i></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 text-end">
                        <div class="table-responsive">
                        <table class="table table-sm table-borderless ms-auto mb-0" style="width:auto;max-width:400px;">
                            <tbody>
                                <tr>
                                    <td class="text-end">{{ __('รวมเงิน (ก่อน VAT)') }}</td>
                                    <td class="text-end fw-medium" id="pr-subtotal">0.00</td>
                                </tr>
                                <tr id="pr-vat-row" class="d-none">
                                    <td class="text-end">{{ __('ภาษีมูลค่าเพิ่ม') }} (<span id="pr-vat-pct">{{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}</span>%)</td>
                                    <td class="text-end fw-medium" id="pr-vat-amt">0.00</td>
                                </tr>
                                <tr class="border-top">
                                    <td class="text-end fw-bold">{{ __('รวมสุทธิ') }}</td>
                                    <td class="text-end fw-bold" id="pr-grand">0.00</td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <a href="{{ route('purchase-request.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary">{{ __('บันทึกแบบร่าง') }}</button>
                    @can('edit purchase request')
                        <button type="submit" name="submit_action" value="submit" class="btn btn-primary">{{ __('บันทึกและส่งใบขอสั่งซื้อ') }}</button>
                    @endcan
                </div>
            </div>
            {{ Form::close() }}
        </div>
    </div>

    @if(isset($canCreateStock) && $canCreateStock)
    <div class="modal fade" id="stockQuickCreateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('สร้างวัสดุใหม่') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="stock-quick-create-form" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-2">
                            <label class="form-label">{{ __('ชื่ออุปกรณ์') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">{{ __('หมวดหมู่') }} <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-control form-select stock-modal-category basic-select" required>
                                    <option value="">{{ __('Select') }}</option>
                                    @foreach($categories ?? [] as $cid => $cname)
                                        <option value="{{ $cid }}">{{ $cname }}</option>
                                    @endforeach
                                </select>
                                @include('stock.partials.quick-category')
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">{{ __('ประเภท') }} <span class="text-danger">*</span></label>
                                <select name="type" class="form-control form-select basic-select">
                                    @foreach(\App\Models\StockItem::$types as $k => $v)
                                        <option value="{{ $k }}">{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-2 stock-modal-size-group" style="display:none">
                            <label class="form-label">{{ __('ขนาด') }}</label>
                            <input type="text" name="size" class="form-control" placeholder="{{ __('เช่น S, M, L') }}">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">{{ __('คลัง') }}</label>
                                <select name="warehouse_id" class="form-control form-select basic-select">
                                    <option value="">{{ __('Select') }}</option>
                                    @foreach($warehouses ?? [] as $wid => $wname)
                                        <option value="{{ $wid }}">{{ $wname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">{{ __('ราคาต่อหน่วย') }} <span class="text-danger">*</span></label>
                                <input data-money-input type="number" name="unit_price" class="form-control" min="0" step="0.01" value="0" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('ยี่ห้อ / รุ่น') }}</label>
                            <input type="text" name="brand_model" class="form-control" placeholder="{{ __('Enter brand/model') }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('รายละเอียด') }}</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="{{ __('Enter description') }}"></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('รูปภาพ') }}</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-secondary">{{ __('บันทึก') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @push('script-page')
    <script>
        var stockItems = {!! $stockItemsJson ?? '[]' !!};
        var categoryShowSize = {!! json_encode($categoryShowSize ?? []) !!};
        var quickCreateUrl = "{{ route('stock.quick-store') }}";
        var canCreateStock = {{ isset($canCreateStock) && $canCreateStock ? 'true' : 'false' }};
        var prVatRate = {{ (float) config('vat.rate', 0.07) }};
        $(function(){
            function recalcPrTotals() {
                var sub = 0;
                $('.item-row').each(function () {
                    var q = parseFloat($(this).find('.qty-input').val()) || 0;
                    var p = parseFloat($(this).find('.price-input').val()) || 0;
                    sub += q * p;
                });
                sub = Math.round(sub * 100) / 100;
                var vatOn = $('#pr_is_vat').is(':checked');
                var vat = vatOn ? Math.round(sub * prVatRate * 100) / 100 : 0;
                var grand = Math.round((sub + vat) * 100) / 100;
                $('#pr-subtotal').text(AnupolMoney.format(sub));
                $('#pr-vat-amt').text(AnupolMoney.format(vat));
                $('#pr-grand').text(AnupolMoney.format(grand));
                $('#pr-vat-row').toggleClass('d-none', !vatOn);
            }
            $('#pr_is_vat').on('change', recalcPrTotals);
            function updateRow($row) {
                var $opt = $row.find('.item-select option:selected');
                var qty = parseFloat($row.find('.qty-input').val()) || 0;
                var price = parseFloat($row.find('.price-input').val()) || 0;
                $row.find('.item-name').text($opt.data('name') || '-');
                $row.find('.row-total').text(AnupolMoney.format(qty * price));
                recalcPrTotals();
            }
            $(document).on('change', '.item-select', function(){
                var $row = $(this).closest('tr');
                $row.find('.price-input').val($(this).find('option:selected').data('price') || 0);
                updateRow($row);
            });
            $(document).on('input', '.qty-input, .price-input', function(){ updateRow($(this).closest('tr')); });

            var targetRowForNewStock = null;
            $(document).on('click', '.btn-create-stock', function(){
                targetRowForNewStock = $(this).closest('tr');
                new bootstrap.Modal(document.getElementById('stockQuickCreateModal')).show();
            });
            $('.stock-modal-category').on('change', function(){
                var cid = $(this).val();
                $('#stockQuickCreateModal .stock-modal-size-group').toggle(cid && categoryShowSize[cid]);
            });
            $('#stock-quick-create-form').on('submit', function(e){
                e.preventDefault();
                var $form = $(this);
                var $btn = $form.find('button[type="submit"]');
                $btn.prop('disabled', true);
                var formData = new FormData(this);
                $.ajax({
                    url: quickCreateUrl,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res){
                        var it = res.item || res;
                        var s = { id: it.id, name: it.name, code: it.code || it.equipment_code, unit_price: parseFloat(it.unit_price) || 0 };
                        stockItems.push(s);
                        $('.item-select').each(function(){
                            var $sel = $(this);
                            if ($sel.find('option[value="'+s.id+'"]').length === 0) {
                                $sel.append($('<option>', { value: s.id, 'data-name': s.name, 'data-code': s.code, 'data-price': s.unit_price }).text(s.code + ' - ' + s.name));
                            }
                        });
                        if (targetRowForNewStock) {
                            targetRowForNewStock.find('.item-select').val(s.id);
                            targetRowForNewStock.find('.price-input').val(s.unit_price);
                            updateRow(targetRowForNewStock);
                        }
                        bootstrap.Modal.getInstance(document.getElementById('stockQuickCreateModal')).hide();
                        $('#stock-quick-create-form')[0].reset();
                        $('.stock-modal-size-group').hide();
                    },
                    error: function(xhr){
                        alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("เกิดข้อผิดพลาด") }}');
                    },
                    complete: function(){ $btn.prop('disabled', false); }
                });
            });

            var rowIdx = {{ $pr->items->count() }};
            function itemSelectHtml(idx) {
                var h = '<td><div class="d-flex gap-1 align-items-center"><select name="items['+idx+'][stock_item_id]" class="form-control form-select item-select flex-grow-1 basic-select" required><option value="">Select</option>';
                stockItems.forEach(function(s){ h += '<option value="'+s.id+'" data-name="'+s.name+'" data-code="'+s.code+'" data-price="'+s.unit_price+'">'+s.code+' - '+s.name+'</option>'; });
                h += '</select>';
                if (canCreateStock) h += '<button type="button" class="btn btn-outline-secondary btn-sm btn-create-stock" title="{{ __('สร้างวัสดุใหม่') }}"><i class="ti ti-plus"></i></button>';
                h += '</div></td>';
                return h;
            }
            var defaultUnit = @json(__('ชิ้น'));
            $('#add-item-row').on('click', function(){
                var html = '<tr class="item-row"><td class="row-num">' + (rowIdx+1) + '</td>';
                html += itemSelectHtml(rowIdx);
                html += '<td class="item-name">-</td>';
                html += '<td><input type="number" name="items['+rowIdx+'][quantity]" class="form-control qty-input" min="1" step="1" value="1" required style="width:90px"></td>';
                html += '<td><input type="text" name="items['+rowIdx+'][unit]" class="form-control" value="'+defaultUnit+'" style="width:70px"></td>';
                html += '<td><input data-money-input type="number" name="items['+rowIdx+'][unit_price]" class="form-control price-input" min="0" step="0.01" value="0" required style="width:140px"></td>';
                html += '<td><input type="date" name="items['+rowIdx+'][required_date]" class="form-control" value="{{ date('Y-m-d') }}" required style="width:150px"></td>';
                html += '<td class="row-total">0.00</td>';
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
                recalcPrTotals();
            });

            $(document).on('click', '.remove-row', function(e){
                e.preventDefault();
                if ($('#items-tbody .item-row').length > 1) {
                    $(this).closest('tr').remove();
                    $('.row-num').each(function(i){ $(this).text(i+1); });
                    recalcPrTotals();
                }
            });
            recalcPrTotals();
        });
    </script>
    @endpush
@endsection
