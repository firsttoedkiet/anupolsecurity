@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบสั่งซื้อจากใบขอสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-order.index') }}">{{ __('ใบสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้างจาก PR') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5>{{ __('เลือกใบขอสั่งซื้อ (PR) ที่ส่งแล้ว') }}</h5>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('purchase-order.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    @include('purchase-order.partials.pr-picker-table')
                </div>
            </div>
        </div>
    </div>
    @include('purchase-order.partials.pr-preview-modal')
@endsection
