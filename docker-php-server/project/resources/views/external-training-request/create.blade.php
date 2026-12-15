@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('external training create title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('external-training-request.index') }}">{{ __('ขออนุมัติอบรมภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-11">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('external training create title') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'external-training-request.store', 'method' => 'POST']) }}
                    @include('external-training-request.partials.form-fields', ['record' => $record, 'defaultObjectives' => $defaultObjectives, 'defaultParticipants' => $defaultParticipants])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('external-training-request.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
