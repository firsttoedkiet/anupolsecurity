@extends('layouts.app')
@section('page-title')
    {{ __('Check-in Records') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('check-in.index') }}">{{ __('Check-in') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Records') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Check-in Records') }}</h5>
                        </div>
                        <div class="col-auto">
                            <a class="btn btn-secondary" href="{{ route('check-in.index') }}">
                                <i class="ti ti-map-pin align-text-bottom"></i>
                                {{ __('Check-in') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('check-in.tracking') }}">
                                <i class="ti ti-user-search align-text-bottom"></i>
                                {{ __('Tracking') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('check-in-location.index') }}">
                                <i class="ti ti-settings align-text-bottom"></i>
                                {{ __('Locations') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'check-in.records', 'method' => 'get', 'class' => 'mb-4']) }}
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Start Date') }}</label>
                            {{ Form::date('date_from', $dateFrom, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('End Date') }}</label>
                            {{ Form::date('date_to', $dateTo, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">{{ __('Filter') }}</button>
                        </div>
                    </div>
                    {{ Form::close() }}

                    @if ($records->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="ti ti-list-check f-48"></i>
                            <p class="mt-3">{{ __('No records found.') }}</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Time') }}</th>
                                        <th>{{ __('Location') }}</th>
                                        <th>{{ __('User') }}</th>
                                        <th>{{ __('Position') }}</th>
                                        <th>{{ __('Notes') }}</th>
                                        <th width="80">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($records as $rec)
                                        <tr>
                                            <td>{{ $rec->check_in_date ? $rec->check_in_date->format('d/m/Y') : '-' }}</td>
                                            <td>{{ $rec->check_in_time ? \Carbon\Carbon::parse($rec->check_in_time)->format('H:i') : '-' }}</td>
                                            <td>{{ $rec->checkInLocation->name ?? '-' }}</td>
                                            <td>{{ $rec->user->name ?? '-' }}</td>
                                            <td class="small">{{ $rec->latitude }}, {{ $rec->longitude }}</td>
                                            <td>{{ Str::limit($rec->notes, 30) }}</td>
                                            <td>
                                                {{ Form::open(['route' => ['check-in.records.destroy', $rec->id], 'method' => 'delete', 'class' => 'd-inline', 'onsubmit' => 'return confirm("' . __('Are you sure?') . '")']) }}
                                                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                                                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Delete') }}">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                                {{ Form::close() }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
