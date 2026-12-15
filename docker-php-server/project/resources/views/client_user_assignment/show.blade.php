@extends('layouts.app')
@section('page-title')
    {{ __('Client user assignment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('client-user-assignment.index') }}">{{ __('Client user assignment') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Detail') }}</a>
        </li>
    </ul>
@endsection
@section('content')
    <div class="row">
        <div class="col-xl-12 col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Client user assignment') }}</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('User') }}</dt>
                        <dd class="col-sm-9">{{ $assignment->assigneeUser?->name }}</dd>
                        <dt class="col-sm-3">{{ __('Client') }}</dt>
                        <dd class="col-sm-9">{{ $assignment->clientUser?->name }}</dd>
                        <dt class="col-sm-3">{{ __('location') }}</dt>
                        <dd class="col-sm-9">
                            @if ($assignment->clientLocation)
                                {{ $assignment->clientLocation->site_name ?: $assignment->clientLocation->location }}
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('duty time') }}</dt>
                        <dd class="col-sm-9">{{ $assignment->dutys?->title }}</dd>
                        <dt class="col-sm-3">{{ __('start date') }}</dt>
                        <dd class="col-sm-9">{{ $assignment->start_date ? dateFormat($assignment->start_date) : '' }}</dd>
                        <dt class="col-sm-3">{{ __('end date') }}</dt>
                        <dd class="col-sm-9">{{ $assignment->end_date ? dateFormat($assignment->end_date) : '' }}</dd>
                        <dt class="col-sm-3">{{ __('notes') }}</dt>
                        <dd class="col-sm-9">{{ $assignment->notes }}</dd>
                    </dl>
                </div>
                <div class="card-footer">
                    <a href="{{ route('client-user-assignment.index') }}" class="btn btn-light">{{ __('Back') }}</a>
                    @can('edit client user assignment')
                        <a href="#" class="btn btn-primary customModal" data-size="lg"
                            data-url="{{ route('client-user-assignment.edit', encrypt($assignment->id)) }}"
                            data-title="{{ __('Edit client user assignment') }}">{{ __('Edit') }}</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
