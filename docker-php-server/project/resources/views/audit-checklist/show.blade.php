@extends('layouts.app')
@section('page-title')
    {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a
                href="{{ route('audit-checklist.index') }}">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($checklist->id); @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</h5>
                    <div class="btn-group gap-2">
                        <a href="{{ route('audit-checklist.print', $encId) }}" target="_blank"
                            class="btn btn-primary btn-sm">{{ __('Print') }}</a>
                        @if (Gate::check('edit audit checklist'))
                            <a href="{{ route('audit-checklist.edit', $encId) }}"
                                class="btn btn-outline-secondary btn-sm">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @include('audit-checklist.partials.document-preview-readonly')
                </div>
            </div>
        </div>
    </div>
@endsection
