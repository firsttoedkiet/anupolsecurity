@extends('layouts.app')
@section('page-title')
    {{ __('register of purpose title') }} — {{ __('Edit') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-purpose.index') }}">{{ __('register of purpose title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($registerOfPurpose, ['route' => ['register-of-purpose.update', $registerOfPurpose->id], 'method' => 'PUT']) }}
                    @include('register-of-purpose.partials.form-fields', ['registerOfPurpose' => $registerOfPurpose])
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('register-of-purpose.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
