@extends('layouts.app')
@include('partials.flatpickr-dmy-form-assets')
@section('page-title')
    {{ __('สร้างรายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('safect-stock.index') }}">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('สร้างรายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'safect-stock.store', 'method' => 'POST', 'id' => 'safect-stock-form']) }}
                    @include('safect-stock.partials.form-fields', ['report' => null, 'requisitionDefaults' => $requisitionDefaults ?? null])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('safect-stock.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
