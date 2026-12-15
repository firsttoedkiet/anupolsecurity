@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('external training edit title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('external-training-request.index') }}">{{ __('ขออนุมัติอบรมภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-11">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('external training edit title') }} — {{ $record->document_no }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($record, ['route' => ['external-training-request.update', encrypt($record->id)], 'method' => 'PUT']) }}
                    @include('external-training-request.partials.form-fields', ['record' => $record, 'defaultObjectives' => $defaultObjectives, 'defaultParticipants' => $defaultParticipants])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('external-training-request.show', encrypt($record->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
