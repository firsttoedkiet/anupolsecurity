@extends('layouts.app')
@section('page-title')
    {{ __('Define Zone') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Define Zone') }}</a>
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
                            <h5>{{ __('Parameter Zone List') }}</h5>
                        </div>
                        @if (Gate::check('create parameter zone'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('parameter-zone.create') }}" data-title="{{ __('Create Parameter Zone') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Parameter Zone') }}
                                </a>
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
                                    @if (Gate::check('edit parameter zone') || Gate::check('delete parameter zone'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($parameterZones as $parameterZone)
                                    <tr>
                                        <td>
                                            <a href="{{ route('parameter-zone.show', encrypt($parameterZone->id)) }}">{{ $parameterZone->name }}</a>
                                        </td>
                                        @if (Gate::check('edit parameter zone') || Gate::check('delete parameter zone'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['parameter-zone.destroy', encrypt($parameterZone->id)]]) !!}
                                                    @if (Gate::check('edit parameter zone'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}" href="#"
                                                            data-url="{{ route('parameter-zone.edit', encrypt($parameterZone->id)) }}"
                                                            data-title="{{ __('Edit Parameter Zone') }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete parameter zone'))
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
                    @include('partials.pagination', ['paginator' => $parameterZones])

                </div>
            </div>
        </div>
    </div>
@endsection
