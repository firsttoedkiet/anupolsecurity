@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('internal audit schedule title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('internal-audit-schedule.index') }}">{{ __('internal audit schedule title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($schedule, ['route' => ['internal-audit-schedule.update', $schedule->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('internal audit schedule title') }}</h5>
                </div>
                <div class="card-body">
                    @include('internal-audit-schedule.partials.form-fields', [
                        'scheduleRows' => $scheduleRows,
                        'schedule' => $schedule,
                    ])
                </div>
                <div class="card-footer">
                    <a href="{{ route('internal-audit-schedule.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
