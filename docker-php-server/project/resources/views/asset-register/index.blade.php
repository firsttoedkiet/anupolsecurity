@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('unit asset register menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('unit asset register menu') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('unit asset register menu') }}</h5>
                            <p class="small text-muted mb-0">{{ __('unit asset register index hint') }}</p>
                        </div>
                        @if (Gate::check('create unit asset register'))
                            <div class="col-auto">
                                <a href="{{ route('unit-asset-register.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('unit asset register field company') }}</th>
                                    <th>{{ __('unit asset register field unit') }}</th>
                                    <th>{{ __('unit asset register field check date') }}</th>
                                    <th>{{ __('unit asset register field inspector') }}</th>
                                    <th width="260">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($registers as $r)
                                    <tr>
                                        <td>{{ $r->company_name }}</td>
                                        <td>{{ $r->unit_name }}</td>
                                        <td>{{ $r->check_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ $r->inspector_name ?: '—' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                <a href="{{ route('unit-asset-register.show', $r->id) }}"
                                                    class="avtar avtar-xs btn-link bg-light-success text-success rounded-3 text-decoration-none"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('unit-asset-register.print', $r->id) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                                @if (Gate::check('edit unit asset register'))
                                                    <a href="{{ route('unit-asset-register.edit', $r->id) }}"
                                                        class="avtar avtar-xs btn-link-secondary text-info" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete unit asset register'))
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['unit-asset-register.destroy', $r->id], 'class' => 'd-inline']) !!}
                                                    <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                    {!! Form::close() !!}
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2">
                        {{ $registers->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
