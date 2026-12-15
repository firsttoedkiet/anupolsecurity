@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('Document registration') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('document-registration.index') }}">{{ __('Document registration') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($documentRegistration, ['route' => ['document-registration.update', $documentRegistration->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit') }} — {{ __('Document registration') }}</h5>
                </div>
                <div class="card-body">
                    @include('document-registration.partials.form-fields', ['documentRegistration' => $documentRegistration])
                </div>
                <div class="card-footer">
                    <a href="{{ route('document-registration.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
