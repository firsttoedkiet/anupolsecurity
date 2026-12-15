@extends('layouts.app')

@section('page-title')
    {{ __('สร้างใบลาออก') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('resignation-form.index') }}">{{ __('ใบลาออก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('สร้างใบลาออก') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'resignation-form.store', 'method' => 'POST']) }}
                        @include('resignation-form.partials.form-fields')
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <a href="{{ route('resignation-form.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
