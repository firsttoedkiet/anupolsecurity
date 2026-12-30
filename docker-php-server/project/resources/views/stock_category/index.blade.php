@extends('layouts.app')
@section('page-title')
    {{ __('หมวดหมู่') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock.index') }}">{{ __('ระบบคลัง') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('หมวดหมู่') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('หมวดหมู่') }}</h5>
                        </div>
                        @if (Gate::check('create stock category'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('stock-category.create') }}" data-title="{{ __('เพิ่มหมวดหมู่') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('เพิ่มหมวดหมู่') }}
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
                                    <th>{{ __('ชื่อ') }}</th>
                                    <th>{{ __('รายละเอียด') }}</th>
                                    <th>{{ __('แสดง Size') }}</th>
                                    <th>{{ __('ใช้เบิกในใบประเภท') }}</th>
                                    <th>{{ __('เรียง') }}</th>
                                    @if (Gate::check('edit stock category') || Gate::check('delete stock category'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $cat)
                                    <tr>
                                        <td>{{ $cat->name }}</td>
                                        <td>{{ $cat->description ?? '-' }}</td>
                                        <td>{{ $cat->show_size ? __('Yes') : __('No') }}</td>
                                        <td>{{ __(\App\Models\StockCategory::$equipmentScopes[$cat->equipment_scope] ?? $cat->equipment_scope) }}</td>
                                        <td>{{ $cat->sort_order }}</td>
                                        @if (Gate::check('edit stock category') || Gate::check('delete stock category'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['stock-category.destroy', encrypt($cat->id)]]) !!}
                                                    @if (Gate::check('edit stock category') && ($cat->parent_id === parentId() || ($cat->parent_id === 0 && in_array(auth()->user()->type, ['super admin', 'owner', 'manager']))))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="#"
                                                            data-url="{{ route('stock-category.edit', encrypt($cat->id)) }}"
                                                            data-title="{{ __('แก้ไขหมวดหมู่') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete stock category') && $cat->parent_id !== 0 && $cat->parent_id === parentId())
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
                    @include('partials.pagination', ['paginator' => $categories])

                </div>
            </div>
        </div>
    </div>
@endsection
