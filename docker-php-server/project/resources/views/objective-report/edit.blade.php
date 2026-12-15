@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('obj_report menu_title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('objective-report.index') }}">{{ __('obj_report menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($report->id); @endphp
    {{ Form::model($report, ['route' => ['objective-report.update', $encId], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('obj_report menu_title') }}</h5>
                </div>
                <div class="card-body">
                    @include('objective-report._form')
                </div>
                <div class="card-footer">
                    <a href="{{ route('objective-report.show', $encId) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-primary']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
