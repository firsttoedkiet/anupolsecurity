@extends('layouts.app')
@section('page-title')
    {{ __('Training courses') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('Training') }}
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
                            <h5>{{ __('Training courses') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                            @can('show training')
                                <a href="{{ route('training.report.index') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-file-analytics align-text-bottom"></i> {{ __('Report') }}
                                </a>
                            @endcan
                            @can('create training')
                                <a href="{{ route('training.courses.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Code') }}</th>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($courses as $c)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-s bg-light-primary me-2">
                                                    <i class="ti ti-book text-primary fs-5"></i>
                                                </div>
                                                <span class="fw-medium">{{ $c->code }}</span>
                                            </div>
                                        </td>
                                        <td>{{ $c->name }}</td>
                                        <td>
                                            @if(strtolower($c->status) == 'active' || $c->status == 1)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @elseif(strtolower($c->status) == 'inactive' || $c->status == 0)
                                                <span class="badge bg-danger">{{ __('Inactive') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ $c->status }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="cart-action">
                                                <form method="post" action="{{ route('training.courses.destroy', $c->id) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    @can('show training')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('View') }}"
                                                            href="{{ route('training.courses.show', $c->id) }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit training')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('training.courses.edit', $c->id) }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endcan
                                                    @can('delete training')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}"
                                                            href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">
                                            <div class="d-flex flex-column align-items-center justify-content-center">
                                                <i class="ti ti-folder-x display-4 text-muted mb-2"></i>
                                                <p class="mb-0">{{ __('No data.') }}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $courses])

                </div>
            </div>
        </div>
    </div>
@endsection
