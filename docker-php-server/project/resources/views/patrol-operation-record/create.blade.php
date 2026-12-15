@extends('layouts.app')
@include('partials.flatpickr-dmy-form-assets')
@section('page-title')
    {{ __('patrol operation record create') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('patrol-operation-record.index') }}">{{ __('patrol operation record menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('patrol operation record create') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'patrol-operation-record.store', 'method' => 'POST']) }}
                    @include('patrol-operation-record.partials.form-fields', [
                        'record' => null,
                        'prefillRows' => $prefillRows ?? [],
                        'patrolStaffUsers' => $patrolStaffUsers,
                        'patrolRoleName' => $patrolRoleName,
                    ])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('patrol-operation-record.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
