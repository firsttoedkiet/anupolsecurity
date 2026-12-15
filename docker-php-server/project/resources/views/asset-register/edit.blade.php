@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('unit asset register edit title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('unit-asset-register.index') }}">{{ __('unit asset register menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('unit asset register edit title') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($register, ['route' => ['unit-asset-register.update', $register->id], 'method' => 'PUT', 'files' => true]) }}
                    @include('asset-register.partials.form-fields', ['record' => $register, 'defaultLines' => $defaultLines])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('unit-asset-register.show', $register->id) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
