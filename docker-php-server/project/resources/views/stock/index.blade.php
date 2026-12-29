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
                                {{ Form::open(['method' => 'GET', 'url' => route('stock.index'), 'class' => 'wh-filter-form']) }}
                                <div class="wh-select-wrap" style="--wh-select-w: 210px;">
                                    {{ Form::select('warehouse_id', $warehouses ?? [], request('warehouse_id'), ['class' => 'form-control form-select form-select-sm basic-select', 'placeholder' => __('ทั้งหมด')]) }}
                                </div>
                                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('Filter') }}</button>
                                {{ Form::close() }}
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
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('รูป') }}</th>
                                    <th>{{ __('รหัส') }}</th>
                                    <th>{{ __('ชื่อ') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('หมวดหมู่') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th>{{ __('ขนาด') }}</th>
                                    <th>{{ __('ยี่ห้อ/รุ่น') }}</th>
                                    <th>{{ __('จำนวน') }}</th>
                                    @if ($canViewCost ?? false)
                                        <th>{{ __('ราคาต้นทุน/หน่วย') }}</th>
                                    @endif
                                    <th>{{ __('ราคาขาย') }}</th>
                                    <th>{{ __('ราคาหักค่าชุด') }}</th>
                                    <th>{{ __('ขั้นต่ำ') }}</th>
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
                                        <td>{{ $item->category?->name ?? '-' }}</td>
                                        <td>{{ __(\App\Models\StockItem::$types[$item->type] ?? $item->type) }}</td>
                                        <td>{{ $item->size ?? '-' }}</td>
                                        <td>{{ $item->brand_model ?? '-' }}</td>
                                        <td class="text-end wh-num">{{ formatDecimalDisplay($item->quantity, 0) }}</td>
                                        @if ($canViewCost ?? false)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->unit_price)) }}</td>
                                        @endif
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->selling_price ?? 0)) }}</td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->effectiveGuardDeductPrice())) }}</td>
                                        <td class="text-end wh-num">{{ formatDecimalDisplay($item->min_stock ?? 0, 0) }}</td>
                                        @if ($canViewCost ?? false)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay((float) ($item->selling_price ?? 0) - (float) $item->unit_price)) }}</td>
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->totalValue())) }}</td>
                                        @endif
                                        @if (Gate::check('edit stock') || Gate::check('delete stock'))
                                            <td>
                                                <div class="cart-action wh-actions">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['stock.destroy', encrypt($item->id)], 'class' => 'js-void-form']) !!}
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
