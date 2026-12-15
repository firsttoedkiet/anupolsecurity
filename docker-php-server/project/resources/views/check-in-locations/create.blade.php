@extends('layouts.app')
@section('page-title')
    {{ __('Create Check-in Location') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('check-in-location.index') }}">{{ __('Check-in Locations') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Add Location') }}</h4>
                    <p class="text-muted mb-0">{{ __('Define latitude, longitude and radius for check-in validation') }}</p>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'check-in-location.store', 'method' => 'post']) }}
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}
                            {{ Form::text('name', old('name'), ['class' => 'form-control', 'placeholder' => __('e.g. จุดร่วมแถว 1'), 'required' => 'required']) }}
                        </div>
                        @if (googleMapsApiKey())
                        <div class="col-12 mt-2">
                            <div class="row js-gmap-scope" data-gmap-mode="check-in-location">
                                <div class="form-group col-md-4">
                                    {{ Form::label('radius', __('Radius (m)'), ['class' => 'form-label']) }}
                                    {{ Form::number('radius', old('radius', 100), ['class' => 'form-control', 'min' => 1, 'max' => 5000, 'required' => 'required']) }}
                                    <small class="form-text text-muted">{{ __('Check-in allowed within this radius in meters') }}</small>
                                </div>
                                <div class="form-group col-md-4">
                                    {{ Form::label('latitude', __('Latitude'), ['class' => 'form-label']) }}
                                    {{ Form::text('latitude', old('latitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563', 'required' => 'required']) }}
                                </div>
                                <div class="form-group col-md-4">
                                    {{ Form::label('longitude', __('Longitude'), ['class' => 'form-label']) }}
                                    {{ Form::text('longitude', old('longitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018', 'required' => 'required']) }}
                                </div>
                                <div class="col-12 mb-2">
                                    <button type="button" class="btn btn-outline-secondary btn-sm js-gmap-open">
                                        <i class="ti ti-map-pin"></i> {{ __('Pick on map') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="form-group col-md-6">
                            {{ Form::label('radius', __('Radius (m)'), ['class' => 'form-label']) }}
                            {{ Form::number('radius', old('radius', 100), ['class' => 'form-control', 'min' => 1, 'max' => 5000, 'required' => 'required']) }}
                            <small class="form-text text-muted">{{ __('Check-in allowed within this radius in meters') }}</small>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('latitude', __('Latitude'), ['class' => 'form-label']) }}
                            {{ Form::text('latitude', old('latitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('longitude', __('Longitude'), ['class' => 'form-label']) }}
                            {{ Form::text('longitude', old('longitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018', 'required' => 'required']) }}
                        </div>
                        @endif
                        <div class="form-group col-md-12">
                            {{ Form::label('instruction', __('Instruction'), ['class' => 'form-label']) }}
                            {{ Form::textarea('instruction', old('instruction'), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Optional instruction for this location')]) }}
                        </div>
                        <div class="form-group col-md-4">
                            <div class="form-check form-switch mt-4">
                                {{ Form::checkbox('is_active', 1, old('is_active', true), ['class' => 'form-check-input', 'id' => 'is_active']) }}
                                {{ Form::label('is_active', __('Active'), ['class' => 'form-check-label']) }}
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('sort_order', __('Sort Order'), ['class' => 'form-label']) }}
                            {{ Form::number('sort_order', old('sort_order', 0), ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('assigned_user_ids', __('Assign to (leave empty for all)'), ['class' => 'form-label']) }}
                            <select name="assigned_user_ids[]" id="assigned_user_ids" class="form-control basic-select" multiple>
                                @foreach ($assignableUsers as $u)
                                    <option value="{{ $u->id }}" {{ in_array($u->id, old('assigned_user_ids', [])) ? 'selected' : '' }}>
                                        {{ $u->name }} ({{ $u->type }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">{{ __('If no one is selected, everyone can check in here. If selected, only assigned users can.') }}</small>
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('responsible_user_ids', __('Responsible persons (view totals)'), ['class' => 'form-label']) }}
                            <select name="responsible_user_ids[]" id="responsible_user_ids" class="form-control basic-select" multiple>
                                @foreach ($assignableUsers as $u)
                                    <option value="{{ $u->id }}" {{ in_array($u->id, old('responsible_user_ids', [])) ? 'selected' : '' }}>
                                        {{ $u->name }} ({{ $u->type }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">{{ __('People who can view aggregate totals for this location (e.g. how many checked in / total, how many not checked in).') }}</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="team_leader_user_id" class="form-label">{{ __('Head of team') }}</label>
                            <select name="team_leader_user_id" id="team_leader_user_id" class="form-control basic-select">
                                <option value="">{{ __('— Not set —') }}</option>
                                @foreach ($assignableUsers as $u)
                                    <option value="{{ $u->id }}" {{ (string) old('team_leader_user_id', '') === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->name }} ({{ $u->type }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">{{ __('Optional. Unit / team leader for this check-in point.') }}</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="deputy_team_leader_user_id" class="form-label">{{ __('Deputy head of team') }}</label>
                            <select name="deputy_team_leader_user_id" id="deputy_team_leader_user_id" class="form-control basic-select">
                                <option value="">{{ __('— Not set —') }}</option>
                                @foreach ($assignableUsers as $u)
                                    <option value="{{ $u->id }}" {{ (string) old('deputy_team_leader_user_id', '') === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->name }} ({{ $u->type }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">{{ __('Optional. Must be a different person than the head of team.') }}</small>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="form-group">
                            <a class="btn btn-outline-secondary" href="{{ route('check-in-location.index') }}">{{ __('Cancel') }}</a>
                            {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary']) }}
                        </div>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
    @include('clients.partials.google-map-picker')
@endsection
