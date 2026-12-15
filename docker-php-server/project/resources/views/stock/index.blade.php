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
                            <h5>{{ __('ข้อมูลอุปกรณ์') }}</h5>
                        </div>
                        <div class="col-auto">
                            {{ Form::open(['method' => 'GET', 'url' => route('stock.index'), 'class' => 'd-inline-flex gap-2 align-items-center']) }}
                            {{ Form::select('warehouse_id', $warehouses ?? [], request('warehouse_id'), ['class' => 'form-control form-select form-select-sm', 'style' => 'width: auto;', 'placeholder' => __('ทั้งหมด')]) }}
                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Filter') }}</button>
                            {{ Form::close() }}
                        </div>
                        @if (Gate::check('create stock'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('stock.create') }}" data-title="{{ __('เพิ่มข้อมูลอุปกรณ์') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('เพิ่มข้อมูลอุปกรณ์') }}
                                </a>
                            </div>
                        @endif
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
                                    <th>{{ __('ราคา/หน่วย') }}</th>
                                    <th>{{ __('ราคาขาย') }}</th>
                                    <th>{{ __('รวม') }}</th>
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
                                        <td>{{ \App\Models\StockItem::$types[$item->type] ?? $item->type }}</td>
                                        <td>{{ $item->size ?? '-' }}</td>
                                        <td>{{ $item->brand_model ?? '-' }}</td>
                                        <td>{{ formatDecimalDisplay($item->quantity, 0) }}</td>
                                        <td>{{ priceFormat(formatDecimalDisplay($item->unit_price)) }}</td>
                                        <td>{{ priceFormat(formatDecimalDisplay($item->selling_price ?? 0)) }}</td>
                                        <td>{{ priceFormat(formatDecimalDisplay($item->totalValue())) }}</td>
                                        @if (Gate::check('edit stock') || Gate::check('delete stock'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['stock.destroy', encrypt($item->id)]]) !!}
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
