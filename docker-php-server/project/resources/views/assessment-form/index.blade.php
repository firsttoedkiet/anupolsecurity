@extends('layouts.app')
@section('page-title')
    {{ __('Assessment Form') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Assessment Form') }}</a>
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
                            <h5>{{ __('Assessment Form List') }}</h5>
                        </div>
                        @if (Gate::check('create assessment form'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('assessment-form.create') }}" data-title="{{ __('Create Assessment Form') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Assessment Form') }}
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
                                    @if (Gate::check('edit assessment form') || Gate::check('delete assessment form'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assessmentForms as $assessmentForm)
                                    <tr>
                                        <td>{{ $assessmentForm->name }}</td>
                                        <td>{{ $assessmentForm->items_count ?? 0 }}</td>
                                        <td>{{ $assessmentForm->rating_levels_count ?? 0 }}</td>
                                        <td>
                                            @if ($assessmentForm->is_active)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge bg-danger">{{ __('Inactive') }}</span>
                                            @endif
                                        </td>
                                        @if (Gate::check('edit assessment form') || Gate::check('delete assessment form'))
                                            <td>
                                                <div class="cart-action">
                                                    @if (Gate::check('edit assessment form'))
                                                        <a class="avtar avtar-xs btn-link-info text-info" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Preview') }}"
                                                            href="{{ route('assessment-form.show', encrypt($assessmentForm->id)) }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('assessment-form.edit', encrypt($assessmentForm->id)) }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete assessment form'))
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['assessment-form.destroy', encrypt($assessmentForm->id)], 'class' => 'd-inline']) !!}
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Delete') }}" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                        {!! Form::close() !!}
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $assessmentForms])

                </div>
            </div>
        </div>
    </div>
@endsection
