@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('permanent employee register title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-employee.index') }}">{{ __('permanent employee register title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($entry, ['route' => ['register-of-employee.update', $entry->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit') }} — {{ __('permanent employee register title') }}</h5>
                </div>
                <div class="card-body">
                    @include('register-of-employee.partials.form-fields', ['entry' => $entry])
                </div>
                <div class="card-footer">
                    <a href="{{ route('register-of-employee.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
