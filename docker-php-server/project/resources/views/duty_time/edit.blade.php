@extends('layouts.app')
@section('page-title')
    {{ __('Duty Time Edit') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('duty-time.index') }}">{{ __('Duty Time') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Edit') }}</a>
        </li>
    </ul>
@endsection
@section('content')
    <div class="row">
        {{ Form::model($dutyTime, ['route' => ['duty-time.update', encrypt($dutyTime->id)], 'method' => 'PUT']) }}
        <div class="row">
            <div class="col-xl-12 col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group  col-md-3">
                                {{ Form::label('title', __('title'), ['class' => 'form-label']) }}
                                {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('Enter Title')]) }}
                            </div>
                            <div class="form-group  col-md-3">
                                {{ Form::label('company', __('Company'), ['class' => 'form-label']) }}
                                {{ Form::text('company', null, ['class' => 'form-control', 'placeholder' => __('Enter Company')]) }}
                            </div>
                            <div class="form-group  col-md-3">
                                {{ Form::label('average_hour_per_day', __('average hour per day'), ['class' => 'form-label']) }}
                                {{ Form::number('average_hour_per_day', null, ['class' => 'form-control', 'placeholder' => __('Enter Average Hour Per Day')]) }}
                            </div>
                            <div class="form-group  col-md-3">
                                {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
                                {{ Form::textarea('notes', null, ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => '1']) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-12 col-md-12 time">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ __('Working Time') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="time_list_wrapper">
                            @forelse ($dutyTime->workingTime as $key => $time)
                                <div class="row time_list align-items-end mb-2">
                                    <input type="hidden" name="id[]" value="{{ $time->id }}">
                                    <div class="form-group col">
                                        {{ Form::label('duty_type', __('Duty Type'), ['class' => 'form-label']) }}
                                        {!! Form::select('duty_type[]', $duty_type, $time->duty_type, ['class' => 'form-control']) !!}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('day', __('Day'), ['class' => 'form-label']) }}
                                        {!! Form::select('day[]', $day, $time->day, ['class' => 'form-control']) !!}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('from_time', __('From Time'), ['class' => 'form-label']) }}
                                        {{ Form::text('from_time[]', old('from_time.'.$key, \Illuminate\Support\Str::substr((string) ($time->from_time ?? ''), 0, 5)), ['class' => 'form-control fp-duty-time', 'autocomplete' => 'off', 'placeholder' => '00:00']) }}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('to_time', __('To Time'), ['class' => 'form-label']) }}
                                        {{ Form::text('to_time[]', old('to_time.'.$key, \Illuminate\Support\Str::substr((string) ($time->to_time ?? ''), 0, 5)), ['class' => 'form-control fp-duty-time', 'autocomplete' => 'off', 'placeholder' => '00:00']) }}
                                    </div>
                                    <a href="javascript:void(0)" class="col-auto text-danger time_list_remove f-20">
                                        <i class="ti ti-trash"></i>
                                    </a>
                                </div>
                            @empty
                                <div class="row time_list align-items-end mb-2">
                                    <div class="form-group col">
                                        {{ Form::label('duty_type', __('Duty Type'), ['class' => 'form-label']) }}
                                        {!! Form::select('duty_type[]', $duty_type, old('duty_type'), ['class' => 'form-control']) !!}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('day', __('Day'), ['class' => 'form-label']) }}
                                        {!! Form::select('day[]', $day, old('day'), ['class' => 'form-control']) !!}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('from_time', __('From Time'), ['class' => 'form-label']) }}
                                        {{ Form::text('from_time[]', old('from_time.0'), ['class' => 'form-control fp-duty-time', 'autocomplete' => 'off', 'placeholder' => '00:00']) }}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('to_time', __('To Time'), ['class' => 'form-label']) }}
                                        {{ Form::text('to_time[]', old('to_time.0'), ['class' => 'form-control fp-duty-time', 'autocomplete' => 'off', 'placeholder' => '00:00']) }}
                                    </div>
                                    <a href="javascript:void(0)" class="col-auto text-danger time_list_remove f-20">
                                        <i class="ti ti-trash"></i>
                                    </a>
                                </div>
                            @endforelse
                        </div>

                        <div class="row mt-3">
                            <div class="col-sm-12">
                                <a href="javascript:void(0)" class="btn btn-secondary btn-xs time_clone">
                                    <i class="ti ti-plus"></i> {{ __('Add Time') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>        </div>
        <div class="row ">
            <div class="form-group text-end">
                {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary ml-10']) }}
            </div>
        </div>
        {{ Form::close() }}
    </div>
@endsection
@include('duty_time.partials.flatpickr-24h-time')




