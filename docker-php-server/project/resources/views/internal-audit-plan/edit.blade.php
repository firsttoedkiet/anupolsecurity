@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('internal audit plan title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('internal-audit-plan.index') }}">{{ __('internal audit plan title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($record, ['route' => ['internal-audit-plan.update', $record->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('internal audit plan title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="submit" class="btn btn-secondary">{{ __('Save') }}</button>
                        <a href="{{ route('internal-audit-plan.index') }}" class="btn btn-light border">{{ __('Cancel') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    @include('internal-audit-plan.partials.form-fields', ['formGroups' => $formGroups])
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
