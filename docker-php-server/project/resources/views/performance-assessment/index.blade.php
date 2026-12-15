@extends('layouts.app')
@section('page-title')
    {{ __('Performance Assessment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Performance Assessment') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Performance Assessment List') }}</h5>
                        </div>
                        @if (Gate::check('create performance assessment'))
                            <div class="col-auto">
                                <a href="{{ route('performance-assessment.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Assessment') }}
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
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Appraisee') }}</th>
                                    <th>{{ __('Appraiser') }}</th>
                                    <th>{{ __('Form') }}</th>
                                    @if (Gate::check('edit performance assessment') || Gate::check('delete performance assessment'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assessments as $assessment)
                                    <tr>
                                        <td>{{ $assessment->assessment_date->format('d/m/Y') }}</td>
                                        <td>{{ $assessment->appraisee->name ?? '-' }}</td>
                                        <td>{{ $assessment->appraiser->name ?? '-' }}</td>
                                        <td>{{ $assessment->assessmentForm->name ?? '-' }}</td>
                                        @if (Gate::check('edit performance assessment') || Gate::check('delete performance assessment'))
                                            <td>
                                                <div class="cart-action">
                                                    <a class="avtar avtar-xs btn-link-info text-info" href="{{ route('performance-assessment.show', encrypt($assessment->id)) }}"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Show') }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" href="{{ route('performance-assessment.print', encrypt($assessment->id)) }}" target="_blank"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                                        <i data-feather="printer"></i>
                                                    </a>
                                                    @if (Gate::check('edit performance assessment'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" href="{{ route('performance-assessment.edit', encrypt($assessment->id)) }}"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete performance assessment'))
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['performance-assessment.destroy', encrypt($assessment->id)], 'class' => 'd-inline']) !!}
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" href="#" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}">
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
                                        <td colspan="{{ (Gate::check('edit performance assessment') || Gate::check('delete performance assessment')) ? 5 : 4 }}" class="text-center text-muted py-4">{{ __('No data available') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end mt-2">
                        {{ $assessments->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
