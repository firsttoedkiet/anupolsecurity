@extends('layouts.app')
@section('page-title')
    {{ __('Satisfaction Assessment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Satisfaction Assessment') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Satisfaction Assessment List') }}</h5>
                        </div>
                        @if (Gate::check('create satisfaction assessment') || Gate::check('manage satisfaction assessment form'))
                            <div class="col-auto">
                                @if (Gate::check('create satisfaction assessment'))
                                    <a href="{{ route('satisfaction-assessment.create') }}" class="btn btn-secondary">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        {{ __('Create') }}
                                    </a>
                                @endif
                                @if (Gate::check('manage satisfaction assessment form'))
                                    <a href="{{ route('satisfaction-assessment-settings.index') }}" class="btn btn-outline-secondary">
                                        <i class="ti ti-settings align-text-bottom"></i>
                                        {{ __('Form Settings') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Customer Name') }}</th>
                                    <th>{{ __('Assessment Date') }}</th>
                                    <th>{{ __('Form') }}</th>
                                    <th>{{ __('Total Score') }}</th>
                                    <th>{{ __('Satisfaction Rate') }}</th>
                                    <th>{{ __('Grade') }}</th>
                                    @if (Gate::check('manage satisfaction assessment'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assessments as $assessment)
                                    <tr>
                                        <td>{{ $assessment->customer_name_display }}</td>
                                        <td>{{ $assessment->assessment_date?->format('d/m/Y') }}</td>
                                        <td>{{ $assessment->form?->name }}</td>
                                        <td>{{ $assessment->total_score }}</td>
                                        <td>{{ $assessment->satisfaction_rate ? number_format($assessment->satisfaction_rate, 1) . '%' : '-' }}</td>
                                        <td>
                                            @if ($assessment->grade)
                                                <span class="badge bg-{{ $assessment->grade === 'A' ? 'success' : ($assessment->grade === 'B' ? 'info' : ($assessment->grade === 'C' ? 'warning' : 'secondary')) }}">{{ $assessment->grade }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        @if (Gate::check('manage satisfaction assessment') || Gate::check('edit satisfaction assessment') || Gate::check('delete satisfaction assessment'))
                                            <td>
                                                <div class="cart-action">
                                                    <a class="avtar avtar-xs btn-link-info text-info" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('View') }}"
                                                        href="{{ route('satisfaction-assessment.show', encrypt($assessment->id)) }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                    @if (Gate::check('edit satisfaction assessment'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('satisfaction-assessment.edit', encrypt($assessment->id)) }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete satisfaction assessment'))
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['satisfaction-assessment.destroy', encrypt($assessment->id)], 'class' => 'd-inline']) !!}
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
                                @empty
                                    <tr>
                                        <td colspan="{{ (Gate::check('manage satisfaction assessment') || Gate::check('edit satisfaction assessment') || Gate::check('delete satisfaction assessment')) ? 7 : 6 }}" class="text-center text-muted py-4">
                                            {{ __('No satisfaction assessments yet.') }}
                                            @if (Gate::check('create satisfaction assessment'))
                                                <a href="{{ route('satisfaction-assessment.create') }}">{{ __('Create one') }}</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($assessments->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $assessments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
