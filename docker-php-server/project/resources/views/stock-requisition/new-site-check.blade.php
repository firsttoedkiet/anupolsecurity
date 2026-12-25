@extends('layouts.app')
@section('page-title')
    {{ __('ตรวจสอบสต็อกเปิดหน่วยงานใหม่') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-requisition.index') }}">{{ __('ใบเบิก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ตรวจสอบสต็อกเปิดหน่วยงานใหม่') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ตรวจสอบรายการอุปกรณ์เทียบสต็อกคงเหลือ') }}</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('stock-requisition.new-site-check') }}" id="new-site-check-form">
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">{{ __('คลังสินค้า') }}</label>
                                <select name="warehouse_id" class="form-select basic-select">
                                    <option value="">{{ __('ทุกคลัง') }}</option>
                                    @foreach ($warehouses ?? [] as $wid => $wname)
                                        <option value="{{ $wid }}" {{ (int) ($warehouseId ?? 0) === (int) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th style="min-width: 280px;">{{ __('สินค้า / อุปกรณ์') }}</th>
                                        <th width="160">{{ __('จำนวนที่ต้องการ') }}</th>
                                        <th width="60"></th>
                                    </tr>
                                </thead>
                                <tbody id="check-items-tbody">
                                    <tr class="check-row">
                                        <td>
                                            <select name="items[0][stock_item_id]" class="form-select basic-select" required>
                                                <option value="">{{ __('Select') }}</option>
                                                @foreach ($stockItems as $si)
                                                    <option value="{{ $si->id }}">{{ $si->equipment_code }} - {{ $si->name }}{{ $si->size ? ' (' . $si->size . ')' : '' }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="number" name="items[0][quantity]" class="form-control" min="1" value="1" required></td>
                                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-check-row">&times;</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" id="add-check-row">+ {{ __('เพิ่มรายการ') }}</button>
                            <button type="submit" class="btn btn-primary btn-sm text-nowrap">{{ __('ตรวจสอบสต็อก') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if (!empty($results))
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">{{ __('ผลการตรวจสอบ') }}</h5>
                        @if ($hasShortage)
                            <span class="badge bg-danger">{{ __('พบรายการสต็อกไม่เพียงพอ') }}</span>
                        @else
                            <span class="badge bg-success">{{ __('สต็อกเพียงพอทุกรายการ') }}</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('stock-requisition.create-shortage-pr') }}">
                            @csrf
                            <input type="hidden" name="warehouse_id" value="{{ $warehouseId }}">
                            <div class="row g-3 mb-3">
                                <div class="col-md-5">
                                    <label class="form-label">{{ __('แผนก / หน่วยงานใหม่') }}</label>
                                    <input type="text" name="department" class="form-control" value="เปิดหน่วยงานใหม่">
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('รหัสสินค้า') }}</th>
                                            <th>{{ __('ชื่อสินค้า') }}</th>
                                            <th class="text-end">{{ __('ต้องการ') }}</th>
                                            @if ($canManageStock)
                                                <th class="text-end">{{ __('คงเหลือ') }}</th>
                                            @endif
                                            <th class="text-end">{{ __('ส่วนที่ขาด (PR)') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($results as $idx => $r)
                                            <tr>
                                                <td>
                                                    {{ $r['stock_item']->equipment_code }}
                                                    <input type="hidden" name="items[{{ $idx }}][stock_item_id]" value="{{ $r['stock_item']->id }}">
                                                    <input type="hidden" name="items[{{ $idx }}][quantity]" value="{{ $r['required'] }}">
                                                </td>
                                                <td>{{ $r['stock_item']->name }}{{ $r['stock_item']->size ? ' (' . $r['stock_item']->size . ')' : '' }}</td>
                                                <td class="text-end">{{ number_format($r['required']) }}</td>
                                                @if ($canManageStock)
                                                    <td class="text-end">{{ number_format($r['available']) }}</td>
                                                @endif
                                                <td class="text-end {{ $r['shortage'] > 0 ? 'text-danger fw-bold' : 'text-success' }}">
                                                    {{ number_format($r['shortage']) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($hasShortage)
                                <button type="submit" class="btn btn-warning">
                                    <i class="ti ti-file-plus align-text-bottom"></i>
                                    {{ __('สร้างใบขอซื้อ (PR) เฉพาะส่วนที่ขาด') }}
                                </button>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @push('script-page')
    <script>
        $(function () {
            var idx = 1;
            var optionsHtml = $('#check-items-tbody select:first').html();
            $('#add-check-row').on('click', function () {
                var html = '<tr class="check-row"><td><select name="items[' + idx + '][stock_item_id]" class="form-select basic-select" required>' + optionsHtml + '</select></td>'
                    + '<td><input type="number" name="items[' + idx + '][quantity]" class="form-control" min="1" value="1" required></td>'
                    + '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-check-row">&times;</button></td></tr>';
                var $row = $(html);
                $('#check-items-tbody').append($row);
                $row.find('select.basic-select').each(function () {
                    if (typeof refreshBasicSelectElement === 'function') {
                        refreshBasicSelectElement(this);
                    }
                });
                idx++;
            });
            $(document).on('click', '.remove-check-row', function () {
                if ($('#check-items-tbody .check-row').length > 1) {
                    $(this).closest('tr').remove();
                }
            });
        });
    </script>
    @endpush
@endsection
