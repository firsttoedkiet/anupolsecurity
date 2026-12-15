@extends('layouts.app')
@section('page-title')
    {{ __('car corrective request log title') }} — {{ __('View') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-application-forms.index') }}">{{ __('car corrective request log title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">{{ __('car corrective request log title') }}</h5>
                        </div>
                        @if (Gate::check('manage corrective action request log'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-application-forms.print') }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-printer"></i> {{ __('car corrective request log print document') }}
                                </a>
                            </div>
                        @endif
                        @if (Gate::check('edit corrective action request log'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-application-forms.edit', $correctiveActionRequestLog->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('car corrective request log field car no') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->car_no }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field issue date') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->car_issue_date?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field issuer') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->car_issuer }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field details') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e($correctiveActionRequestLog->details)) !!}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field recipient') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->car_recipient ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field department') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->department ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field closure date') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->car_target_closure_date?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field status') }}</dt>
                        <dd class="col-sm-9">{{ $correctiveActionRequestLog->is_closed ? __('car corrective request log status closed') : __('car corrective request log status open') }}</dd>
                        <dt class="col-sm-3">{{ __('car corrective request log field remarks') }}</dt>
                        <dd class="col-sm-9">{!! $correctiveActionRequestLog->remarks ? nl2br(e($correctiveActionRequestLog->remarks)) : '—' !!}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
