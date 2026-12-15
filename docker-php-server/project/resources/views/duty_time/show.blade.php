@extends('layouts.app')
@section('page-title')
    {{ __('Duty Detail') }}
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
            <a href="#"> {{ __('Duty Detail') }}</a>
        </li>
    </ul>
@endsection

@section('card-action-btn')
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Duty Details') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        
                        <div class="col-md-3 col-lg-3">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Title') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $dutyTime->title }} </p>
                            </div>
                        </div>
                        <div class="col-md-3 col-lg-3">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Company') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $dutyTime->company }} </p>
                            </div>
                        </div>
                        <div class="col-md-3 col-lg-3">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Average Hour Per Day') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $dutyTime->average_hour_per_day }} </p>
                            </div>
                        </div>
                        <div class="col-md-3 col-lg-3">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Notes') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $dutyTime->notes }} </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12 col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Working Time') }}</h4>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Duty Type') }}</th>
                                    <th>{{ __('Day') }}</th>
                                    <th>{{ __('From Time') }}</th>
                                    <th>{{ __('To Time') }}</th>
                                </tr>
                            </thead>
                            <tbody>

                                @foreach ($dutyTime->workingTime as $key => $item)
                                    @if ($item)
                                        <tr>
                                            <td>{{ $item->dutyType->type }}</td>
                                            <td>{{ $item->day }}</td>
                                            <td>{{ $item->from_time }}</td>
                                            <td>{{ $item->to_time }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- @foreach ($client->clients->location as $key => $item)

                    @if ($item)
                        <div class="card-header">
                            <h4> {{ __('Location') .' '. $key + 1 }}</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 col-lg-4">
                                    <div class="detail-group">
                                        <h6>{{ __('Site Name') }}</h6>
                                        <p class="mb-20">{{ $item->site_name }} </p>
                                    </div>
                                </div>
                                <div class="col-md-4 col-lg-4">
                                    <div class="detail-group">
                                        <h6>{{ __('Location') }}</h6>
                                        <p class="mb-20">{{ $item->location }} </p>
                                    </div>
                                </div>
                                <div class="col-md-4 col-lg-4">
                                    <div class="detail-group">
                                        <h6>{{ __('Site Instruction') }}</h6>
                                        <p class="mb-20">{{ $item->site_instruction }} </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach --}}

                </div>
            </div>
        </div>
    </div>
@endsection
