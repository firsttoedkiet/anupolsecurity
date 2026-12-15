@extends('layouts.app')
@section('page-title')
    {{ __('register of purpose title') }} — {{ __('View') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-purpose.index') }}">{{ __('register of purpose title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('register of purpose title') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @if (Gate::check('manage register of purpose'))
                            <a href="{{ route('register-of-purpose.print') }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                        @endif
                        @if (Gate::check('edit register of purpose'))
                            <a href="{{ route('register-of-purpose.edit', $registerOfPurpose->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('register of purpose field sort order') }}</dt>
                        <dd class="col-sm-9">{{ $registerOfPurpose->sort_order }}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field policy objective risk') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e($registerOfPurpose->policy_objective_risk)) !!}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field kpi indicator') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e($registerOfPurpose->kpi_indicator)) !!}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field target') }}</dt>
                        <dd class="col-sm-9">{{ $registerOfPurpose->target ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field measurement period') }}</dt>
                        <dd class="col-sm-9">{{ $registerOfPurpose->measurement_period ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field responsible department') }}</dt>
                        <dd class="col-sm-9">{{ $registerOfPurpose->responsible_department ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field action plan') }}</dt>
                        <dd class="col-sm-9">{!! $registerOfPurpose->action_plan ? nl2br(e($registerOfPurpose->action_plan)) : '—' !!}</dd>
                        <dt class="col-sm-3">{{ __('register of purpose field performance') }}</dt>
                        <dd class="col-sm-9">{!! $registerOfPurpose->performance ? nl2br(e($registerOfPurpose->performance)) : '—' !!}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
