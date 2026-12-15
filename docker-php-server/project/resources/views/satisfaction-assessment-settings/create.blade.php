@extends('layouts.app')
@section('page-title')
    {{ __('Create Satisfaction Assessment Form') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment-settings.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Create') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create Satisfaction Assessment Form') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'satisfaction-assessment-settings.store', 'method' => 'post']) }}
                    <div class="row">
                        <div class="form-group col-md-12 mb-3">
                            {{ Form::label('name', __('Form Name'), ['class' => 'form-label']) }}
                            {{ Form::text('name', __('Satisfaction Assessment Form'), ['class' => 'form-control', 'placeholder' => __('e.g. Satisfaction Assessment Form'), 'required']) }}
                        </div>
                        <div class="form-group col-md-12 mb-3">
                            {{ Form::label('description', __('Description'), ['class' => 'form-label']) }}
                            {{ Form::textarea('description', null, ['class' => 'form-control', 'placeholder' => __('Enter description'), 'rows' => 2]) }}
                        </div>
                        <div class="form-group col-md-12 mb-4">
                            <div class="form-check form-switch">
                                {{ Form::checkbox('is_active', 1, true, ['class' => 'form-check-input', 'id' => 'is_active']) }}
                                {{ Form::label('is_active', __('Active'), ['class' => 'form-check-label']) }}
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('satisfaction-assessment-settings.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
