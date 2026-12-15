@extends('layouts.app')
@section('page-title')
    {{ __('Satisfaction Assessment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Satisfaction Assessment') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Satisfaction Assessment Form List') }}</h5>
                        </div>
                        @if (Gate::check('manage satisfaction assessment form'))
                            <div class="col-auto">
                                <a href="{{ route('satisfaction-assessment-settings.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Satisfaction Assessment Form') }}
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
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Evaluation Items') }}</th>
                                    <th>{{ __('Rating Levels') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    @if (Gate::check('manage satisfaction assessment form'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($forms as $form)
                                    <tr>
                                        <td>{{ $form->name }}</td>
                                        <td>{{ $form->items_count ?? 0 }}</td>
                                        <td>{{ $form->rating_levels_count ?? 0 }}</td>
                                        <td>
                                            @if ($form->is_active)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge bg-danger">{{ __('Inactive') }}</span>
                                            @endif
                                        </td>
                                        @if (Gate::check('manage satisfaction assessment form'))
                                            <td>
                                                <div class="cart-action">
                                                    <a class="avtar avtar-xs btn-link-info text-info" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Preview') }}"
                                                        href="{{ route('satisfaction-assessment-settings.show', encrypt($form->id)) }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('satisfaction-assessment-settings.edit', encrypt($form->id)) }}">
                                                        <i data-feather="edit"></i>
                                                    </a>
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['satisfaction-assessment-settings.destroy', encrypt($form->id)], 'class' => 'd-inline']) !!}
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Delete') }}" href="#">
                                                        <i data-feather="trash-2"></i>
                                                    </a>
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ Gate::check('manage satisfaction assessment form') ? 5 : 4 }}" class="text-center text-muted py-4">
                                            {{ __('No satisfaction assessment forms yet.') }} {{ __('Create one to get started.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $forms])

                </div>
            </div>
        </div>
    </div>
@endsection
