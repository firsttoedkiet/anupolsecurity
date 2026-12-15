@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('employee performance form title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employee-performance-form.index') }}">{{ __('employee performance form title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($form, ['route' => ['employee-performance-form.update', $form->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('employee performance form title') }}</h5>
                </div>
                <div class="card-body">
                    @include('employee-performance-form.partials.form-fields', ['form' => $form, 'd' => $d])
                </div>
                <div class="card-footer">
                    <a href="{{ route('employee-performance-form.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
