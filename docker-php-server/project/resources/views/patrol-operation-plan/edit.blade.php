@extends('layouts.app')
@include('partials.flatpickr-dmy-form-assets')
@section('page-title')
    {{ __('patrol operation plan edit') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('patrol-operation-plan.index') }}">{{ __('patrol operation plan menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('patrol operation plan edit') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($plan, ['route' => ['patrol-operation-plan.update', encrypt($plan->id)], 'method' => 'PUT']) }}
                    @include('patrol-operation-plan.partials.form-fields', ['plan' => $plan])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('patrol-operation-plan.show', encrypt($plan->id)) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
