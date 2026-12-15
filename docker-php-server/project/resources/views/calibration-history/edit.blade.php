@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('Calibration history record') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('calibration-history.index') }}">{{ __('Calibration history record') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($calibrationHistory, ['route' => ['calibration-history.update', $calibrationHistory->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('Calibration history record') }}</h5>
                </div>
                <div class="card-body">
                    @include('calibration-history.partials.form-fields', [
                        'rows' => $rows,
                        'calibrationHistory' => $calibrationHistory,
                        'departmentOptions' => $departmentOptions,
                    ])
                </div>
                <div class="card-footer">
                    <a href="{{ route('calibration-history.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
