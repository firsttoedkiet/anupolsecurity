@extends('layouts.app')
@section('page-title')
    {{ __('การเคลื่อนไหวสินค้า') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('การเคลื่อนไหวสินค้า') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $scWarehouseId = request()->filled('warehouse_id') ? request('warehouse_id') : null;
        $scYear = (int) now()->year;
        $scMonth = (int) now()->month;
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('การเคลื่อนไหวสินค้า') }}</h5>
                        </div>
                        @if (\Auth::user()->can('manage stock'))
                            <div class="col-auto">
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                    data-bs-target="#stockControlExportModal">
                                    <i class="ti ti-file-export align-text-bottom"></i>
                                    {{ __('ทะเบียนคุมสต๊อก') }}
                                </button>
                            </div>
                        @endif
                        @if (Gate::check('create stock movement'))
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('stock-movement.create') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('เพิ่มการเคลื่อนไหว') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="row mb-3">
                        <div class="col-12">
                            <form method="GET" action="{{ route('stock-movement.index') }}" class="border rounded-3 p-3 p-md-4 bg-light">
                                <p class="small text-muted mb-3 mb-md-2 fw-semibold">{{ __('Filter') }}</p>
                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <label for="stock-movement-filter-type" class="form-label mb-1">{{ __('ประเภท') }}</label>
                                        <select name="type" id="stock-movement-filter-type" class="form-select w-100 basic-select">
                                            <option value="" {{ request('type') === null || request('type') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                            @foreach (\App\Models\StockMovement::$types as $typeKey => $typeLabel)
                                                <option value="{{ $typeKey }}" {{ (string) request('type') === (string) $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <label for="stock-movement-filter-warehouse" class="form-label mb-1">{{ __('คลัง') }}</label>
                                        <select name="warehouse_id" id="stock-movement-filter-warehouse" class="form-select w-100 basic-select">
                                            <option value="" {{ request('warehouse_id') === null || request('warehouse_id') === '' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                            @foreach ($warehouses ?? [] as $wid => $wname)
                                                <option value="{{ $wid }}" {{ (string) request('warehouse_id') === (string) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <label for="stock-movement-filter-condition" class="form-label mb-1">{{ __('สภาพสินค้า') }}</label>
                                        <select name="stock_condition" id="stock-movement-filter-condition" class="form-select w-100">
                                            <option value="">{{ __('ทั้งหมด') }}</option>
                                            @foreach (\App\Models\StockItem::$conditions as $conditionKey => $conditionLabel)
                                                <option value="{{ $conditionKey }}" @selected(request('stock_condition') === $conditionKey)>{{ __($conditionLabel) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-xl-auto">
                                        <div class="d-grid gap-2 d-sm-flex flex-sm-row flex-sm-wrap">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="ti ti-filter align-text-bottom"></i>
                                                {{ __('Filter') }}
                                            </button>
                                            <a href="{{ route('stock-movement.index') }}" class="btn btn-light">{{ __('Reset') }}</a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th>{{ __('อุปกรณ์') }}</th>
                                    <th>{{ __('ต้นทาง') }}</th>
                                    <th>{{ __('ปลายทาง') }}</th>
                                    <th>{{ __('จำนวน') }}</th>
                                    <th>{{ __('ข้อมูลอ้างอิง') }}</th>
                                    @if (Gate::check('manage stock movement'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($movements as $m)
                                    <tr>
                                        <td>{{ btDate($m->created_at, 'd/m/Y H:i') }}</td>
                                        <td>
                                            <span class="badge {{ $m->badgeClass() }}">{{ __(\App\Models\StockMovement::$types[$m->type] ?? $m->type) }}</span>
                                        </td>
                                        <td>{{ $m->stockItem?->equipment_code }} — {{ $m->stockItem?->documentName() }}</td>
                                        <td>{{ $m->originLabel() }}</td>
                                        <td>{{ $m->destinationLabel() }}</td>
                                        <td>{{ number_format($m->quantity) }}@if ($m->type === 'sell')<div class="small text-muted">{{ priceFormat(formatDecimalDisplay($m->total_sale_amount)) }}</div>@endif</td>
                                        <td>
                                            @php $ref = $m->reference ?? $m->note; @endphp
                                            @if ($m->goods_receipt_id)
                                                <a href="{{ route('goods-receipt.show', encrypt($m->goods_receipt_id)) }}">{{ \Str::limit($ref, 50) }}</a>
                                            @elseif ($m->stock_requisition_id && $ref)
                                                <a href="{{ route('stock-requisition.show', encrypt($m->stock_requisition_id)) }}">{{ \Str::limit($ref, 50) }}</a>
                                            @else
                                                {{ $ref ? \Str::limit($ref, 50) : '—' }}
                                            @endif
                                        </td>
                                        @if (Gate::check('manage stock movement'))
                                            <td>
                                                <div class="cart-action d-flex align-items-center flex-nowrap gap-1">
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" href="{{ route('stock-movement.show', $m->id) }}"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('View') }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                    @if ($m->is_standalone_manual)
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['stock-movement.destroy', $m->id], 'class' => 'd-inline-flex align-items-center flex-nowrap gap-1']) !!}
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" href="{{ route('stock-movement.edit', $m->id) }}"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" href="#" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Delete') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                        {!! Form::close() !!}
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ Gate::check('manage stock movement') ? 8 : 7 }}" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($movements->hasPages())
                        <div class="d-flex justify-content-end mt-3">
                            {{ $movements->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (\Auth::user()->can('manage stock'))
        <div class="modal fade" id="stockControlExportModal" tabindex="-1" aria-labelledby="stockControlExportModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="stockControlExportModalLabel">{{ __('ทะเบียนคุมสต๊อก') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form method="GET" action="{{ route('stock-control.export-excel') }}">
                        <div class="modal-body">
                            <p class="text-muted small mb-3">{{ __('เลือกคลังและเดือนเพื่อส่งออก Excel ทะเบียนคุมสต๊อก (รับเข้าแยกวันที่ / เบิกแยกวันในเดือน)') }}</p>
                            <div class="mb-3">
                                <label class="form-label">{{ __('คลัง') }}</label>
                                <select name="warehouse_id" class="form-select basic-select">
                                    <option value="" {{ ($scWarehouseId === null || $scWarehouseId === '') ? 'selected' : '' }}>{{ __('ทุกคลัง') }}</option>
                                    @foreach ($warehouses ?? [] as $wid => $wname)
                                        <option value="{{ $wid }}" {{ (string) ($scWarehouseId ?? '') === (string) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('เดือน') }}</label>
                                    <select name="month" class="form-select basic-select">
                                        @foreach ([1=>__('มกราคม'),2=>__('กุมภาพันธ์'),3=>__('มีนาคม'),4=>__('เมษายน'),5=>__('พฤษภาคม'),6=>__('มิถุนายน'),7=>__('กรกฎาคม'),8=>__('สิงหาคม'),9=>__('กันยายน'),10=>__('ตุลาคม'),11=>__('พฤศจิกายน'),12=>__('ธันวาคม')] as $mn => $name)
                                            <option value="{{ $mn }}" {{ $scMonth === $mn ? 'selected' : '' }}>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('ปี (ค.ศ.)') }}</label>
                                    <select name="year" class="form-select basic-select">
                                        @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                                            <option value="{{ $y }}" {{ $scYear === $y ? 'selected' : '' }}>{{ $y }} ({{ __('พ.ศ.') }} {{ $y + 543 }})</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('ส่งออก Excel') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
