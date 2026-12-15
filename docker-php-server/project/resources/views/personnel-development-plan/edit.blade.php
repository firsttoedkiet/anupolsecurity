@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('personnel development plan title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-development-plan.index') }}">{{ __('personnel development plan title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($plan, ['route' => ['personnel-development-plan.update', $plan->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('personnel development plan title') }}</h5>
                </div>
                <div class="card-body">
                    @include('personnel-development-plan.partials.form-fields', [
                        'rows' => $rows,
                        'plan' => $plan,
                    ])
                </div>
                <div class="card-footer">
                    <a href="{{ route('personnel-development-plan.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
