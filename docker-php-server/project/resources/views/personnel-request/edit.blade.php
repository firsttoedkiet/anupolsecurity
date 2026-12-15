@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('personnel request menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-request.index') }}">{{ __('personnel request menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }} #{{ $personnelRequest->id }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($personnelRequest, ['route' => ['personnel-request.update', $personnelRequest->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('personnel request menu') }} #{{ $personnelRequest->id }}</h5>
                </div>
                <div class="card-body">
                    @include('personnel-request.partials.form-fields', ['personnelRequest' => $personnelRequest])
                </div>
                <div class="card-footer">
                    <a href="{{ route('personnel-request.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
