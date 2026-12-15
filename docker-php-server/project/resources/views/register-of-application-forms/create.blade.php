@extends('layouts.app')
@section('page-title')
    {{ __('car corrective request log title') }} — {{ __('Create') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-application-forms.index') }}">{{ __('car corrective request log title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'register-of-application-forms.store', 'method' => 'POST']) }}
                    @include('register-of-application-forms.partials.form-fields')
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
