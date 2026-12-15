@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('vendor_eval_edit_title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor-evaluation-record.index') }}">{{ __('vendor_eval_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('vendor_eval_edit_title') }} — {{ $record->document_no }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => ['vendor-evaluation-record.update', encrypt($record->id)], 'method' => 'PUT']) }}
                    @include('vendor-evaluation-record.partials.form-fields', [
                        'record' => $record,
                        'defaultLines' => $defaultLines,
                        'vendorOptions' => $vendorOptions,
                    ])
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('vendor-evaluation-record.show', encrypt($record->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
