@extends('layouts.app')
@section('page-title')
    {{ __('car corrective request log title') }} — {{ __('Edit') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-application-forms.index') }}">{{ __('car corrective request log title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($correctiveActionRequestLog, ['route' => ['register-of-application-forms.update', $correctiveActionRequestLog->id], 'method' => 'PUT']) }}
                    @include('register-of-application-forms.partials.form-fields', ['correctiveActionRequestLog' => $correctiveActionRequestLog])
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('register-of-application-forms.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
