@extends('layouts.app')
@section('page-title')
    {{ __('Duty Time') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Duty Time') }}</a>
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
                            <h5>{{ __('Duty Time List') }}</h5>
                        </div>
                        @if (Gate::check('create duty time'))
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('duty-time.create') }}"
                                    data-title="{{ __('Create Duty Time') }}"> <i
                                        class="ti ti-circle-plus align-text-bottom"></i>{{ __('Create Duty Time') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Title') }}</th>
                                    <th>{{ __('Company') }}</th>
                                    <th>{{ __('Average Hour Per Day') }}</th>
                                    @if (Gate::check('edit duty time') || Gate::check('delete duty time'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($dutyTimes as $dutyTime)
                                    <tr>
                                        <td>{{ $dutyTime->title }} </td>
                                        <td>{{ $dutyTime->company }} </td>
                                        <td>{{ $dutyTime->average_hour_per_day }} </td>
                                        @if (Gate::check('edit duty time') || Gate::check('delete duty time'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['duty-time.destroy', encrypt($dutyTime->id)]]) !!}
                                                    @can('show duty time')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detail') }}"
                                                            href="{{ route('duty-time.show', encrypt($dutyTime->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @if (Gate::check('edit duty time'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('duty-time.edit', encrypt($dutyTime->id)) }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete duty time'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endif
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $dutyTimes])

                </div>
            </div>
        </div>
    </div>
@endsection
