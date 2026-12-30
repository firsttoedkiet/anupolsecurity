@extends('layouts.app')
@section('page-title')
    {{ __('ข้อมูลคลัง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock.index') }}">{{ __('ระบบคลัง') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('ข้อมูลคลัง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ข้อมูลคลัง') }}</h5>
                        </div>
                        @if (Gate::check('create warehouse'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('warehouse.create') }}" data-title="{{ __('เพิ่มข้อมูลคลัง') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('เพิ่มข้อมูลคลัง') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    @unless (\App\Support\WarehousePolicySettings::defaultSecondHandWarehouseId(parentId()))
                        <div class="alert alert-warning">{{ __('ยังไม่มีคลังสินค้ามือสอง ชุดที่รับคืนจะเข้าคลังเดิมของสินค้า กรุณาเพิ่มคลังมือสองเพื่อแยกยอด') }}</div>
                    @endunless
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('ชื่อคลัง') }}</th>
                                    <th>{{ __('รหัสคลัง') }}</th>
                                    <th>{{ __('ประเภทคลัง') }}</th>
                                    <th>{{ __('สภาพสินค้า') }}</th>
                                    <th>{{ __('ที่อยู่') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    @if (Gate::check('edit warehouse') || Gate::check('delete warehouse'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($warehouses as $wh)
                                    <tr>
                                        <td>{{ $wh->name }}</td>
                                        <td>{{ $wh->code }}</td>
                                        <td>{{ __(\App\Models\Warehouse::$types[$wh->type] ?? $wh->type) }}</td>
                                        <td><span class="badge {{ ['new' => 'bg-primary', 'second_hand' => 'bg-warning text-dark'][$wh->stock_condition] ?? 'bg-secondary' }}">{{ __(\App\Models\Warehouse::$stockConditions[$wh->stock_condition] ?? $wh->stock_condition) }}</span></td>
                                        <td>{{ $wh->address ? \Str::limit($wh->address, 50) : '-' }}</td>
                                        <td>
                                            @if ($wh->is_active)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                            @endif
                                        </td>
                                        @if (Gate::check('edit warehouse') || Gate::check('delete warehouse'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['warehouse.destroy', encrypt($wh->id)]]) !!}
                                                    @if (Gate::check('edit warehouse'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="#"
                                                            data-url="{{ route('warehouse.edit', encrypt($wh->id)) }}"
                                                            data-title="{{ __('แก้ไขข้อมูลคลัง') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete warehouse'))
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
                    @include('partials.pagination', ['paginator' => $warehouses])

                </div>
            </div>
        </div>
    </div>
@endsection
