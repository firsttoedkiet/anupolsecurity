@extends('layouts.app')
@section('page-title')
    {{ __('ข้อมูลอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('ข้อมูลอุปกรณ์') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('ข้อมูลอุปกรณ์') }}</h5>
                        </div>
                        <div class="col-12 col-lg-auto">
                            <div class="wh-toolbar">
                                @can('manage stock category')
                                    <a class="btn btn-sm btn-outline-secondary text-nowrap" href="{{ route('stock-category.index') }}">{{ __('จัดการหมวดหมู่') }}</a>
                                @endcan
                                @if (Gate::check('create stock'))
                                    <a class="btn btn-sm btn-secondary customModal text-nowrap" href="#" data-size="lg"
                                        data-url="{{ route('stock.create') }}" data-title="{{ __('เพิ่มข้อมูลอุปกรณ์') }}">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        {{ __('เพิ่มข้อมูลอุปกรณ์') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <form method="GET" action="{{ route('stock.index') }}" class="list-filter row g-2 align-items-end mb-3">
                        <input type="hidden" name="item_condition" value="{{ request('item_condition') }}">
                        <div class="col-12 col-md-6 col-xl-4">
                            <label class="form-label" for="stock-filter-search">{{ __('ค้นหา') }}</label>
                            <input type="search" id="stock-filter-search" name="search" class="form-control" value="{{ request('search') }}" placeholder="{{ __('รหัส ชื่อ หรือยี่ห้อ') }}">
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <label class="form-label" for="stock-filter-warehouse">{{ __('คลัง') }}</label>
                            {{ Form::select('warehouse_id', $warehouses ?? [], request('warehouse_id'), ['id' => 'stock-filter-warehouse', 'class' => 'form-control form-select basic-select', 'placeholder' => __('ทั้งหมด')]) }}
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <label class="form-label" for="stock-filter-category">{{ __('หมวดหมู่') }}</label>
                            {{ Form::select('category_id', $categories ?? [], request('category_id'), ['id' => 'stock-filter-category', 'class' => 'form-control form-select basic-select', 'placeholder' => __('ทั้งหมด')]) }}
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
                            <a href="{{ route('stock.index') }}" class="btn btn-light">{{ __('ล้าง') }}</a>
                        </div>
                    </form>
                    @include('stock.partials.condition-summary')
                    <ul class="nav nav-tabs mb-3">
                        @foreach (['' => 'ทั้งหมด', 'new' => 'คลังมือหนึ่ง', 'second_hand' => 'คลังมือสอง'] as $tabKey => $tabLabel)
                            <li class="nav-item">
                                <a class="nav-link {{ (string) request('item_condition') === $tabKey ? 'active' : '' }}"
                                    href="{{ route('stock.index', array_filter(['item_condition' => $tabKey] + request()->only(['search', 'warehouse_id', 'category_id']))) }}">{{ __($tabLabel) }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('รูป') }}</th>
                                    <th>{{ __('รหัส') }}</th>
                                    <th>{{ __('ชื่อ') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('สภาพสินค้า') }}</th>
                                    <th>{{ __('หมวดหมู่') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th>{{ __('ใช้เบิกในใบประเภท') }}</th>
                                    <th>{{ __('ขนาด') }}</th>
                                    <th>{{ __('ยี่ห้อ/รุ่น') }}</th>
                                    <th>{{ __('จำนวน') }}</th>
                                    @if ($canViewCost ?? false)
                                        <th>{{ __('ราคาต้นทุน/หน่วย') }}</th>
                                    @endif
                                    <th>{{ __('ราคาขาย') }}</th>
                                    <th>{{ __('ราคาหักค่าชุด') }}</th>
                                    <th>{{ __('ขั้นต่ำ') }}</th>
                                    <th>{{ __('เตือนล่วงหน้า') }}</th>
                                    @if ($canViewCost ?? false)
                                        <th>{{ __('กำไร/หน่วย') }}</th>
                                        <th>{{ __('รวม (ต้นทุน)') }}</th>
                                    @endif
                                    @if (Gate::check('edit stock') || Gate::check('delete stock'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stockItems as $item)
                                    <tr>
                                        <td>
                                            @if ($item->image)
                                                <img src="{{ Storage::url('upload/stock/' . $item->image) }}" alt="{{ $item->name }}" class="img-thumbnail" style="max-height: 40px;">
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $item->equipment_code }}</td>
                                        <td>{{ $item->name }}</td>
                                        <td>{{ $item->warehouse?->name ?? '-' }}</td>
                                        <td><span class="badge {{ $item->isSecondHand() ? 'bg-warning text-dark' : 'bg-primary' }}">{{ $item->conditionLabel() }}</span></td>
                                        <td>{{ $item->category?->name ?? '-' }}</td>
                                        <td>{{ __(\App\Models\StockItem::$types[$item->type] ?? $item->type) }}</td>
                                        <td>{{ __(\App\Models\StockCategory::$equipmentScopes[$item->effectiveEquipmentScope()] ?? '-') }}</td>
                                        <td>{{ $item->size ?? '-' }}</td>
                                        <td>{{ $item->brand_model ?? '-' }}</td>
                                        <td class="text-end wh-num">{{ formatDecimalDisplay($item->quantity, 0) }}</td>
                                        @if ($canViewCost ?? false)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->unit_price)) }}</td>
                                        @endif
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->selling_price ?? 0)) }}</td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->effectiveGuardDeductPrice())) }}</td>
                                        <td class="text-end wh-num">{{ formatDecimalDisplay($item->min_stock ?? 0, 0) }}</td>
                                        <td class="text-end wh-num">{{ formatDecimalDisplay($item->pre_reorder_qty ?? 0, 0) }}</td>
                                        @if ($canViewCost ?? false)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay((float) ($item->selling_price ?? 0) - (float) $item->unit_price)) }}</td>
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->totalValue())) }}</td>
                                        @endif
                                        @if (Gate::check('edit stock') || Gate::check('delete stock'))
                                            <td>
                                                <div class="cart-action wh-actions">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['stock.destroy', encrypt($item->id)], 'class' => 'js-void-form']) !!}
                                                    @if (($canViewCost ?? false) && !$item->isSecondHand())
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('เปรียบเทียบราคาผู้ขาย') }}" aria-label="{{ __('เปรียบเทียบราคาผู้ขาย') }}"
                                                            href="{{ route('vendor.price-comparison', ['stock_item_id' => $item->id]) }}">
                                                            <i data-feather="trending-up"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('edit stock'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="#"
                                                            data-url="{{ route('stock.edit', encrypt($item->id)) }}"
                                                            data-title="{{ __('แก้ไขข้อมูลอุปกรณ์') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete stock'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Delete') }}" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endif
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $stockItems])

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        // ฟอร์มสินค้าเปิดใน modal จึงผูกที่ document
        function syncItemCondition() {
            var $condition = $('.js-item-condition');
            if (!$condition.length) { return; }
            var fixed = ($condition.data('warehouse-conditions') || {})[$condition.closest('form').find('[name="warehouse_id"]').val()];
            var locked = fixed === 'new' || fixed === 'second_hand';
            if (locked) { $condition.val(fixed); }
            $condition.css('pointer-events', locked ? 'none' : '').toggleClass('bg-light', locked).attr('tabindex', locked ? -1 : null);
        }
        $(document).on('change', '[name="warehouse_id"]', syncItemCondition);
        $(document).on('shown.bs.modal', syncItemCondition);
    </script>
@endpush
