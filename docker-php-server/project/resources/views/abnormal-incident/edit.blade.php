@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('abnormal incident report menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('abnormal-incident.index') }}">{{ __('abnormal incident report menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($report, ['route' => ['abnormal-incident.update', $report->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('abnormal incident report menu') }} #{{ $report->id }}</h5>
                </div>
                <div class="card-body">
                    @include('abnormal-incident.partials.form-fields', [
                        'report' => $report,
                        'reporterTitleLabels' => $reporterTitleLabels,
                    ])
                </div>
                <div class="card-footer">
                    <a href="{{ route('abnormal-incident.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
