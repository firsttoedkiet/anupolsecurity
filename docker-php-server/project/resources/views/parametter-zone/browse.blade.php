@extends('layouts.app')
@section('page-title')
    {{ __('Zone detail overview') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Zone detail overview') }}</a>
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
                            <h5 class="mb-0">{{ __('Zone detail overview') }}</h5>
                            <p class="text-muted small mb-0 mt-1">{{ __('Choose a zone to see organizations and sites') }}</p>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('parameter-zone.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="ti ti-settings align-text-bottom"></i>
                                {{ __('Define Zone') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Title') }}</th>
                                    <th class="text-end">{{ __('Organizations in this zone') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($parameterZones as $parameterZone)
                                    <tr>
                                        <td>
                                            <a href="{{ route('parameter-zone.show', encrypt($parameterZone->id)) }}"
                                                class="fw-medium">{{ $parameterZone->name }}</a>
                                        </td>
                                        <td class="text-end">{{ (int) ($parameterZone->clients_count ?? 0) }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('parameter-zone.show', encrypt($parameterZone->id)) }}"
                                                class="btn btn-sm btn-primary">
                                                <i class="ti ti-eye align-text-bottom"></i>
                                                {{ __('Detail') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">{{ __('No records found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $parameterZones])

                </div>
            </div>
        </div>
    </div>
@endsection
