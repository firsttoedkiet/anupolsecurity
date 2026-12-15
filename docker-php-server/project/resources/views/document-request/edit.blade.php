@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('dar_menu_title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('document-request.index') }}">{{ __('dar_menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($documentRequest->id); @endphp
    {{ Form::model($documentRequest, ['route' => ['document-request.update', $encId], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('dar_menu_title') }}</h5>
                </div>
                <div class="card-body">
                    @include('document-request._form')
                </div>
                <div class="card-footer">
                    <a href="{{ route('document-request.show', $encId) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-primary']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
