@extends('layouts.app')
@section('page-title')
    {{ __('dar_menu_title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('document-request.index') }}">{{ __('dar_menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($documentRequest->id); @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('dar_menu_title') }}</h5>
                    <div class="btn-group gap-2">
                        <a href="{{ route('document-request.print', $encId) }}" target="_blank" class="btn btn-primary btn-sm">{{ __('Print') }}</a>
                        @if (Gate::check('edit document request'))
                            <a href="{{ route('document-request.edit', $encId) }}" class="btn btn-outline-secondary btn-sm">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body" style="overflow: visible;">
                    <div class="document-preview"
                        style="max-width: 980px; margin: 0 auto; background: #fff; padding: 28px 32px 40px; box-shadow: 0 0 10px rgba(0,0,0,0.08); overflow: visible;">
                        @include('partials.print-company-letterhead', [
                            'letterheadRowClass' => 'row align-items-start mb-3 pb-3 border-bottom',
                        ])
                        @include('document-request.partials.dar-document', ['documentRequest' => $documentRequest])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
