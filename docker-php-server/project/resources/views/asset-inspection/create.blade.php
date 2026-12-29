@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบตรวจอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-inspection.index') }}">{{ __('ใบตรวจอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้าง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => 'asset-inspection.store', 'method' => 'post', 'id' => 'inspection-form']) }}
            <div class="card">
                <div class="card-header"><h5>{{ __('ใบตรวจอุปกรณ์ประจำสำนักงาน') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('requester_affiliation', __('สังกัด'), ['class' => 'form-label']) }}
                            {{ Form::select('requester_affiliation', ['' => __('-- เลือกสังกัด --')] + ($affiliations ?? []), null, ['class' => 'form-control form-select', 'id' => 'affiliation-id', 'required' => true]) }}
                            <small class="text-muted">{{ __('เลือกสังกัด เพื่อดูอุปกรณ์ที่เบิกไปและทำการตรวจสอบ') }}</small>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('inspected_at', __('วันที่ตรวจ'), ['class' => 'form-label']) }}
                            {{ Form::date('inspected_at', date('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('inspector_id', __('ผู้ตรวจสอบ'), ['class' => 'form-label']) }}
                            {{ Form::select('inspector_id', $users ?? [], null, ['class' => 'form-control form-select', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('purchaser_id', __('ฝ่ายจัดซื้อ'), ['class' => 'form-label']) }}
                            {{ Form::select('purchaser_id', $users ?? [], null, ['class' => 'form-control form-select']) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>{{ __('รายการอุปกรณ์ที่เบิกไป') }}</h5></div>
                <div class="card-body">
                    <p id="select-affiliation-hint" class="text-muted">{{ __('กรุณาเลือกสังกัดก่อน') }}</p>
                    <div id="items-container" style="display: none;">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th style="width:50px">{{ __('ลำดับ') }}</th>
                                        <th>{{ __('รายการ') }}</th>
                                        <th style="width:80px">{{ __('หน่วยนับ') }}</th>
                                        <th style="width:80px">{{ __('จำนวนที่เบิก') }}</th>
                                        <th style="width:80px">{{ __('ปกติ') }}</th>
                                        <th style="width:80px">{{ __('ชำรุด') }}</th>
                                        <th style="width:80px">{{ __('ส่งซ่อม') }}</th>
                                        <th style="width:80px">{{ __('จำหน่าย') }}</th>
                                        <th style="width:80px">{{ __('คงเหลือ') }}</th>
                                        <th>{{ __('หมายเหตุ') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="items-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h5></div>
                <div class="card-body">
                    <p class="text-muted small mb-3">{{ __('ไม่ต้องเซ็นก็ได้') }} {{ __('ช่องที่เป็นชื่อคุณ ระบบใช้ลายเซ็นในโปรไฟล์ ช่องที่ไม่มีลายเซ็นจะแสดงชื่อแทน') }}</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ผู้ตรวจสอบ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'inspector', 'existingPath' => null])
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ฝ่ายจัดซื้อ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'purchaser', 'existingPath' => null])
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <a href="{{ route('asset-inspection.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                {{ Form::submit(__('บันทึก'), ['class' => 'btn btn-secondary', 'id' => 'submit-btn', 'disabled' => true]) }}
            </div>
            {{ Form::close() }}
        </div>
    </div>

    @push('script-page')
    <script>
        $(function(){
            var getItemsUrl = "{{ url('asset-inspection/stock-items-by-affiliation') }}";
            $('#affiliation-id').on('change', function(){
                var aff = $(this).val();
                if (!aff) {
                    $('#items-container').hide();
                    $('#select-affiliation-hint').show();
                    $('#submit-btn').prop('disabled', true);
                    return;
                }
                $.get(getItemsUrl, { affiliation: aff }, function(data){
                    var tbody = $('#items-tbody');
                    tbody.empty();
                    if (!data.items || data.items.length === 0) {
                        tbody.append('<tr><td colspan="10" class="text-center text-muted">{{ __("ไม่พบอุปกรณ์ที่สังกัดนี้เบิกไป") }}</td></tr>');
                        $('#items-container').show();
                        $('#select-affiliation-hint').hide();
                        $('#submit-btn').prop('disabled', true);
                        return;
                    }
                    data.items.forEach(function(it, idx){
                        var total = parseInt(it.quantity) || 0;
                        var row = '<tr class="item-row">';
                        row += '<td class="row-num">' + (idx+1) + '</td>';
                        row += '<td>' + it.name + '<input type="hidden" name="items['+idx+'][stock_item_id]" value="'+it.id+'"></td>';
                        row += '<td>' + (it.unit || @json(__('ชิ้น'))) + '</td>';
                        row += '<td class="qty-total">' + total + '</td>';
                        row += '<td><input type="number" name="items['+idx+'][quantity_normal]" class="form-control form-control-sm qty-normal" min="0" value="'+total+'" data-total="'+total+'"></td>';
                        row += '<td><input type="number" name="items['+idx+'][quantity_damaged]" class="form-control form-control-sm qty-damaged" min="0" value="0"></td>';
                        row += '<td><input type="number" name="items['+idx+'][quantity_repair]" class="form-control form-control-sm qty-repair" min="0" value="0"></td>';
                        row += '<td><input type="number" name="items['+idx+'][quantity_disposed]" class="form-control form-control-sm qty-disposed" min="0" value="0"></td>';
                        row += '<td class="qty-remaining">' + total + '</td>';
                        row += '<td><input type="text" name="items['+idx+'][notes]" class="form-control form-control-sm"></td>';
                        row += '</tr>';
                        tbody.append(row);
                    });
                    $('#items-container').show();
                    $('#select-affiliation-hint').hide();
                    $('#submit-btn').prop('disabled', false);
                    $(document).trigger('items-loaded');
                }).fail(function(){ alert('{{ __("เกิดข้อผิดพลาด") }}'); });
            });

            $(document).on('input', '.qty-normal, .qty-damaged, .qty-repair, .qty-disposed', function(){
                var $row = $(this).closest('tr');
                var total = parseInt($row.find('.qty-total').text()) || 0;
                var disposed = parseInt($row.find('.qty-disposed').val()) || 0;
                var remaining = Math.max(0, total - disposed);
                $row.find('.qty-remaining').text(remaining);
            });
        });
    </script>
    @endpush
@endsection
