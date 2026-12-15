@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Create') }} {{ __('cvr_document_menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('central-vehicle-request.index') }}">{{ __('cvr_document_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-11">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create') }} {{ __('cvr_document_menu') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'central-vehicle-request.store', 'method' => 'POST']) }}
                    @include('request-cat.partials.form-fields', ['record' => $record])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('central-vehicle-request.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
