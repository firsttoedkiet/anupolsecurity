@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบรายงานการตรวจ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard-inspection-report.index') }}">{{ __('ใบรายงานการตรวจ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'guard-inspection-report.store', 'method' => 'POST', 'id' => 'guard-inspection-report-form', 'files' => true]) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ใบรายงานการตรวจ') }}</h5>
                </div>
                <div class="card-body">
                    @include('guard-inspection-report.partials.form-fields')
                </div>
                <div class="card-footer">
                    <a href="{{ route('guard-inspection-report.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
