@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('audit_checklist manage questions') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a
                href="{{ route('audit-checklist-question.index') }}">{{ __('audit_checklist manage questions') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($question->id); @endphp
    {{ Form::model($question, ['route' => ['audit-checklist-question.update', $encId], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-10">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }}</h5>
                </div>
                <div class="card-body">
                    @include('audit-checklist-question.partials.form-fields')
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('audit-checklist-question.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-primary']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
