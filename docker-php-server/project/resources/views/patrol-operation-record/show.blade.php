@extends('layouts.app')

@push('css-page')
    <style>
        .patrol-record-show .card-header h5 { font-size: 1.2rem; }
        .patrol-record-show .card-body { font-size: 1.0625rem; }
        .patrol-record-show dl.row dt { font-size: 1rem; font-weight: 600; }
        .patrol-record-show dl.row dd { font-size: 1.0625rem; }
        .patrol-readonly-shell {
            background: #fff;
            color: #212529;
        }
        .patrol-readonly-shell .table {
            --bs-table-color: #212529;
            --bs-table-bg: #fff;
            margin-bottom: 0;
        }
    </style>
@endpush

@section('page-title')
    {{ __('patrol operation record menu') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('patrol-operation-record.index') }}">{{ __('patrol operation record menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card patrol-record-show">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ $record->periodLine() }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-1">
                            <a href="{{ route('patrol-operation-record.print', encrypt($record->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @if (Gate::check('edit patrol operation record'))
                                <a href="{{ route('patrol-operation-record.edit', encrypt($record->id)) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                            @endif
                            <a href="{{ route('patrol-operation-record.index') }}" class="btn btn-sm btn-secondary">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('patrol operation record prepared by name') }}</dt>
                        <dd class="col-sm-9">{{ $record->prepared_by_name ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation record prepared at') }}</dt>
                        <dd class="col-sm-9">{{ $record->prepared_at?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation record signature') }} — {{ __('patrol operation record preparer role') }}</dt>
                        <dd class="col-sm-9">
                            @if ($record->prepared_signature)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->prepared_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 96px;">
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('patrol operation record approved by name') }}</dt>
                        <dd class="col-sm-9">{{ $record->approved_by_name ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation record approved at') }}</dt>
                        <dd class="col-sm-9">{{ $record->approved_at?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation record signature') }} — {{ __('patrol operation record approver role') }}</dt>
                        <dd class="col-sm-9">
                            @if ($record->approved_signature)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->approved_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 96px;">
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                    <hr>
                    <div class="patrol-readonly-shell rounded border text-dark p-2">
                        @include('patrol-operation-record.partials.readonly-grid', ['record' => $record])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
