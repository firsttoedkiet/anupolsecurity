@extends('layouts.app')
@section('page-title')
    {{ __('Document registration') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('document-registration.index') }}">{{ __('Document registration') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Document registration') }}</h5>
                    <div>
                        <a href="{{ route('document-registration.print', ['document_type' => [$documentRegistration->document_type]]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit document registration'))
                            <a href="{{ route('document-registration.edit', $documentRegistration->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('document registration field type') }}</dt>
                        <dd class="col-sm-8">{{ $documentRegistration->displayTypeLabel() }}</dd>
                        <dt class="col-sm-4">{{ __('document registration field code') }}</dt>
                        <dd class="col-sm-8">{{ $documentRegistration->document_code ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('document registration field title') }}</dt>
                        <dd class="col-sm-8">{{ $documentRegistration->title }}</dd>
                        <dt class="col-sm-4">{{ __('document registration field revision no') }}</dt>
                        <dd class="col-sm-8">{{ $documentRegistration->revision_no ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('document registration field revision date') }}</dt>
                        <dd class="col-sm-8">{{ $documentRegistration->revision_date?->format('d/m/Y') ?? '-' }}</dd>
                        <dt class="col-sm-4">{{ __('document registration field effective date') }}</dt>
                        <dd class="col-sm-8">{{ $documentRegistration->effective_date?->format('d/m/Y') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
