@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
@endphp
@section('page-title')
    {{ __('Incident') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('Incident') }}
            </a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Incident List') }}</h5>
                        </div>
                        @if (Gate::check('create incident'))
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('incident.create') }}"
                                    data-title="{{ __('Create Incident') }}"> <i
                                        class="ti ti-circle-plus align-text-bottom"></i>{{ __('Create Incident') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Client Name') }}</th>
                                    <th>{{ __('Reporter Name') }}</th>
                                    <th>{{ __('Guard Name') }}</th>
                                    <th>{{ __('Severity') }}</th>
                                    <th>{{ __('Date Time') }}</th>
                                    @if (Gate::check('show incident') || Gate::check('edit incident') || Gate::check('delete incident'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($incidents as $incident)
                                    <tr>
                                        <td>{{ $incident->name }}</td>
                                        <td>{{ $incident->client_name }}</td>
                                        <td>{{ $incident->reporter_institution_name }}</td>
                                        <td>{{ $incident->guard_name }}</td>
                                        <td>
                                            @php
                                                $severityLabels = ['general' => __('General'), 'urgent' => __('Urgent'), 'emergency' => __('Emergency')];
                                                $severityColors = ['general' => 'secondary', 'urgent' => 'warning', 'emergency' => 'danger'];
                                                $sv = $incident->severity ?? 'general';
                                            @endphp
                                            <span class="badge bg-{{ $severityColors[$sv] ?? 'secondary' }}">{{ $severityLabels[$sv] ?? ucfirst($sv) }}</span>
                                        </td>
                                        <td>{{ dateFormat($incident->date_time) . ' ' . timeFormat($incident->date_time) }}
                                        </td>
                                        @if (Gate::check('show incident') || Gate::check('edit incident') || Gate::check('delete incident'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['incident.destroy', encrypt($incident->id)]]) !!}
                                                    @can('show incident')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detail') }}"
                                                            href="{{ route('incident.show', encrypt($incident->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @can('edit incident')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('incident.edit', encrypt($incident->id)) }}">
                                                            <i data-feather="edit"></i></a>
                                                    @endcan
                                                    @can('delete incident')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif

                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $incidents])

                </div>
            </div>
        </div>
    </div>
@endsection
