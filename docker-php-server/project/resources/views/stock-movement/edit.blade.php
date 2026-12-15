@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขการเคลื่อนไหวสินค้า') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock-movement.index') }}">{{ __('การเคลื่อนไหวสินค้า') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock-movement.show', $movement->id) }}">#{{ $movement->id }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('แก้ไข') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แก้ไขการเคลื่อนไหวสินค้า') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => ['stock-movement.update', $movement->id], 'method' => 'put', 'id' => 'stock-movement-form', 'class' => 'js-stock-movement-form']) }}
                    @include('stock-movement.partials.form-fields', ['movement' => $movement])
                    <div class="form-group mt-3">
                        <a href="{{ route('stock-movement.show', $movement->id) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('บันทึก'), ['class' => 'btn btn-secondary']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>

    @include('stock-movement.partials.form-scripts')
@endsection
