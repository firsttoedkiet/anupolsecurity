@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือสัญญาจ้างพนักงาน') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('หนังสือสัญญาจ้างพนักงาน') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('หนังสือสัญญาจ้างพนักงาน') }}</h5>
                        </div>
                        @can('create employee contract')
                            <div class="col-auto">
                                <a href="{{ route('contract-user.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            </div>
                        @endcan
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Document Number') }}</th>
                                    <th>{{ __('Full Name') }}</th>
                                    <th>{{ __('Position') }}</th>
                                    <th>{{ __('Assigned Unit') }}</th>
                                    <th>{{ __('Contract Duration') }}</th>
                                    <th class="text-end">{{ __('Hourly Rate (Baht/8hrs)') }}</th>
                                    @if (Gate::check('edit employee contract') || Gate::check('delete employee contract') || Gate::check('show employee contract'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contractUsers as $item)
                                    <tr>
                                        <td>{{ $item->contract_number ?? '-' }}</td>
                                        <td>{{ $item->title_prefix }} {{ optional($item->user)->name ?? '-' }}</td>
                                        <td>{{ $item->position_label }}</td>
                                        <td>{{ $item->unit_name ?? '-' }}</td>
                                        <td>
                                            @php $d = $item->duration; @endphp
                                            {{ $d['years'] }} {{ __('years') }} {{ $d['months'] }} {{ __('months') }} {{ $d['days'] }} {{ __('days') }}
                                        </td>
                                        <td class="text-end wh-num">{{ moneyFormat($item->hourly_rate) }} {{ __('Baht/8hrs') }}</td>
                                        @if (Gate::check('edit employee contract') || Gate::check('delete employee contract') || Gate::check('show employee contract'))
                                            <td>
                                                <div class="cart-action">
                                                    @can('show employee contract')
                                                        <a class="avtar avtar-xs btn-link-info text-info" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Show') }}"
                                                            href="{{ route('contract-user.show', encrypt($item->id)) }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit employee contract')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('contract-user.edit', encrypt($item->id)) }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit employee contract')
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['contract-user.destroy', encrypt($item->id)], 'class' => 'd-inline js-void-form']) !!}
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                        {!! Form::close() !!}
                                                    @endcan
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $contractUsers])

                </div>
            </div>
        </div>
    </div>
@endsection
