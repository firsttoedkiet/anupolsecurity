@extends('layouts.app')
@section('page-title')
    {{ __('Contract Clause Settings') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Contract Clause Settings') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Contract Clause Settings') }}</h5>
                        </div>
                        @can('create contract template')
                            <div class="col-auto">
                                <a href="{{ route('contract-settings.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('Template Name') }}</th>
                                    <th>{{ __('Clauses') }}</th>
                                    <th>{{ __('Default') }}</th>
                                    <th>{{ __('Last Updated') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $item)
                                    <tr>
                                        <td>{{ $item->name ?: __('(No name)') }}</td>
                                        <td>{{ $item->clause_items_count ?? 0 }} {{ __('clauses') }}</td>
                                        <td>
                                            @if($item->is_default)
                                                <span class="badge bg-success">{{ __('Yes') }}</span>
                                            @else
                                                @can('edit contract template')
                                                    {!! Form::open(['method' => 'POST', 'route' => ['contract-settings.set-default', encrypt($item->id)], 'class' => 'd-inline']) !!}
                                                    <button type="submit" class="btn btn-link btn-sm p-0 text-primary" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Set as Default') }}">
                                                        {{ __('Set as Default') }}
                                                    </button>
                                                    {!! Form::close() !!}
                                                @else
                                                    <span class="badge bg-secondary">{{ __('No') }}</span>
                                                @endcan
                                            @endif
                                        </td>
                                        <td>{{ $item->updated_at ? $item->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                @canany(['show contract template', 'edit contract template', 'delete contract template'])
                                                    @can('show contract template')
                                                    <a class="avtar avtar-xs btn-link-info text-info" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Show') }}"
                                                        href="{{ route('contract-settings.show', encrypt($item->id)) }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                    @endcan
                                                    @can('edit contract template')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('contract-settings.edit', encrypt($item->id)) }}">
                                                        <i data-feather="edit"></i>
                                                    </a>
                                                    @endcan
                                                    @can('delete contract template')
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['contract-settings.destroy', encrypt($item->id)], 'class' => 'd-inline']) !!}
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}" href="#">
                                                        <i data-feather="trash-2"></i>
                                                    </a>
                                                    {!! Form::close() !!}
                                                    @endcan
                                                @endcanany
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">{{ __('No data available') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $items])

                </div>
            </div>
        </div>
    </div>
@endsection
