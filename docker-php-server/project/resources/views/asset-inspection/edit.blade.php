@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขใบตรวจอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-inspection.index') }}">{{ __('ใบตรวจอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('แก้ไข') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => ['asset-inspection.update', encrypt($ins->id)], 'method' => 'put', 'id' => 'inspection-form']) }}
            <div class="card">
                <div class="card-header"><h5>{{ __('แก้ไขใบตรวจอุปกรณ์') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-12 mb-2">
                            <strong>{{ __('สังกัด') }}:</strong> {{ $ins->requester_affiliation ?? '-' }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('inspected_at', __('วันที่ตรวจ'), ['class' => 'form-label']) }}
                            {{ Form::date('inspected_at', $ins->inspected_at?->format('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('inspector_id', __('ผู้ตรวจสอบ'), ['class' => 'form-label']) }}
                            {{ Form::select('inspector_id', $users, $ins->inspector_id, ['class' => 'form-control form-select', 'required' => true]) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('purchaser_id', __('ฝ่ายจัดซื้อ'), ['class' => 'form-label']) }}
                            {{ Form::select('purchaser_id', $users, $ins->purchaser_id, ['class' => 'form-control form-select']) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>{{ __('รายการอุปกรณ์ที่เบิกไป') }}</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th style="width:50px">{{ __('ลำดับ') }}</th>
                                    <th>{{ __('รายการ') }}</th>
                                    <th style="width:80px">{{ __('หน่วย') }}</th>
                                    <th style="width:80px" class="text-center">{{ __('จำนวน') }}</th>
                                    <th style="width:80px" class="text-center">{{ __('ปกติ') }}</th>
                                    <th style="width:80px" class="text-center">{{ __('ชำรุด') }}</th>
                                    <th style="width:80px" class="text-center">{{ __('ส่งซ่อม') }}</th>
                                    <th style="width:80px" class="text-center">{{ __('จำหน่าย') }}</th>
                                    <th style="width:80px" class="text-center">{{ __('คงเหลือ') }}</th>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                </tr>
                            </thead>
                            <tbody id="items-tbody">
                                @foreach ($ins->items as $idx => $it)
                                    @php
                                        $si = $it->stockItem;
                                        $total = $it->quantity_normal + $it->quantity_damaged + $it->quantity_repair + $it->quantity_disposed;
                                        $remaining = $it->quantity_normal + $it->quantity_damaged + $it->quantity_repair;
                                    @endphp
                                    <tr class="item-row">
                                        <td class="row-num">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="hidden" name="items[{{ $idx }}][stock_item_id]" value="{{ $si->id }}">
                                            {{ $si->equipment_code }} - {{ $si->name }}@if($si->size) ({{ $si->size }})@endif
                                        </td>
                                        <td>{{ $si->category?->name ?? __('ชิ้น') }}</td>
                                        <td class="text-center qty-total">{{ $total }}</td>
                                        <td><input type="number" name="items[{{ $idx }}][quantity_normal]" class="form-control form-control-sm qty-norm" min="0" value="{{ $it->quantity_normal }}" required></td>
                                        <td><input type="number" name="items[{{ $idx }}][quantity_damaged]" class="form-control form-control-sm qty-damaged" min="0" value="{{ $it->quantity_damaged }}" required></td>
                                        <td><input type="number" name="items[{{ $idx }}][quantity_repair]" class="form-control form-control-sm qty-repair" min="0" value="{{ $it->quantity_repair }}" required></td>
                                        <td><input type="number" name="items[{{ $idx }}][quantity_disposed]" class="form-control form-control-sm qty-disposed" min="0" value="{{ $it->quantity_disposed }}" required></td>
                                        <td class="text-center qty-remaining">{{ $remaining }}</td>
                                        <td><input type="text" name="items[{{ $idx }}][notes]" class="form-control form-control-sm" value="{{ $it->notes }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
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
                            @include('partials.signature-pad-inline', ['roleKey' => 'inspector', 'existingPath' => $ins->inspector_signature])
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('ฝ่ายจัดซื้อ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'purchaser', 'existingPath' => $ins->purchaser_signature])
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <a href="{{ route('asset-inspection.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                {{ Form::submit(__('บันทึก'), ['class' => 'btn btn-secondary']) }}
            </div>
            {{ Form::close() }}
        </div>
    </div>

    @push('script-page')
    <script>
        $(function(){
            function updateRow($row) {
                var norm = parseInt($row.find('.qty-norm').val()) || 0;
                var damaged = parseInt($row.find('.qty-damaged').val()) || 0;
                var repair = parseInt($row.find('.qty-repair').val()) || 0;
                var disposed = parseInt($row.find('.qty-disposed').val()) || 0;
                $row.find('.qty-total').text(norm + damaged + repair + disposed);
                $row.find('.qty-remaining').text(norm + damaged + repair);
            }
            $(document).on('input', '.qty-norm, .qty-damaged, .qty-repair, .qty-disposed', function(){
                updateRow($(this).closest('tr'));
            });
        });
    </script>
    @endpush
@endsection
