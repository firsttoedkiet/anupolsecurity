@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Create') }} — {{ __('disciplinary action title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('disciplinary-action.index') }}">{{ __('disciplinary action title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'disciplinary-action.store', 'method' => 'POST']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Create') }} — {{ __('disciplinary action title') }}</h5>
                </div>
                <div class="card-body">
                    @include('disciplinary-action.partials.form-fields', ['record' => null])
                </div>
                <div class="card-footer">
                    <a href="{{ route('disciplinary-action.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
