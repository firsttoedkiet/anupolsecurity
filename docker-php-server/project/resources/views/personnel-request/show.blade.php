@extends('layouts.app')

@section('page-title')
    {{ __('personnel request menu') }} #{{ $personnelRequest->id }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-request.index') }}">{{ __('personnel request menu') }}</a></li>
        <li class="breadcrumb-item active">#{{ $personnelRequest->id }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('personnel request menu') }} #{{ $personnelRequest->id }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-1">
                            <a href="{{ route('personnel-request.print', $personnelRequest->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @can('edit personnel request')
                                <a href="{{ route('personnel-request.edit', $personnelRequest->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <style>
                        .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.6; font-size: 15px; }
                        .paper-table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
                        .paper-table td { border: 1px solid #000; padding: 6px 10px; vertical-align: top; }
                        .dotted-line { border-bottom: 1px dotted #000; width: 100%; display: block; min-height: 1.6em; }
                        .inline-dotted { border-bottom: 1px dotted #000; display: inline-block; }
                        .text-center { text-align: center; }
                        .font-weight-bold { font-weight: bold; }
                        .empty-row td { height: 2em; }
                        .flex-row-form { display: flex; align-items: flex-end; width: 100%; }
                        .flex-row-form > div { padding-bottom: 2px; }
                        .flex-grow-dotted { border-bottom: 1px dotted #000; flex-grow: 1; padding-left: 10px; min-height: 1.5em; word-break: break-word; }
                    </style>
                    @include('personnel-request.partials.paper-document', ['personnelRequest' => $personnelRequest])
                </div>
            </div>
        </div>
    </div>
@endsection
