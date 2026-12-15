@extends('layouts.app')
@section('page-title')
    {{ __('Training report') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Training report') }}</li>
    </ul>
@endsection
@section('content')
    @php
        /** @var \Illuminate\Pagination\LengthAwarePaginator<int, \App\Models\Training\TrainingEnrollment> $report */
        /** @var array{stats: object, average_score: float|null} $dashboard */
    @endphp
    
    <div class="row align-items-center mb-3">
        <div class="col-12">
            <a href="{{ route('training.courses.index') }}" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
            </a>
        </div>
    </div>

    <div class="row mb-4 g-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avtar avtar-lg bg-light-primary flex-shrink-0 me-3">
                        <i class="ti ti-users text-primary fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small">{{ __('Total') }}</div>
                        <div class="h4 mb-0">{{ $dashboard['stats']->total }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avtar avtar-lg bg-light-success flex-shrink-0 me-3">
                        <i class="ti ti-circle-check text-success fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small">{{ __('Passed') }}</div>
                        <div class="h4 mb-0">{{ $dashboard['stats']->passed }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avtar avtar-lg bg-light-danger flex-shrink-0 me-3">
                        <i class="ti ti-circle-x text-danger fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small">{{ __('Failed') }}</div>
                        <div class="h4 mb-0">{{ $dashboard['stats']->failed }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avtar avtar-lg bg-light-warning flex-shrink-0 me-3">
                        <i class="ti ti-chart-pie text-warning fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small">{{ __('Average score %') }}</div>
                        <div class="h4 mb-0">{{ $dashboard['average_score'] !== null ? number_format($dashboard['average_score'], 2) : '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header d-flex align-items-center">
            <i class="ph-duotone ph-list-numbers f-24 me-2 text-primary"></i>
            <h5 class="mb-0">{{ __('Enrollments') }}</h5>
        </div>
        <div class="card-body pt-0">
            <div class="dt-responsive table-responsive">
                <table class="table table-hover advance-datatable-laravel-page">
                    <thead>
                        <tr>
                            <th>{{ __('User') }}</th>
                            <th>{{ __('Course') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report as $row)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avtar avtar-xs bg-light-secondary flex-shrink-0 me-2">
                                            <i class="ti ti-user"></i>
                                        </div>
                                        <span class="fw-medium">{{ $row->user?->name ?? $row->user_id }}</span>
                                    </div>
                                </td>
                                <td>{{ $row->course?->name ?? '—' }}</td>
                                <td>
                                    @if(strtolower($row->status) == 'passed')
                                        <span class="badge bg-success">{{ $row->status }}</span>
                                    @elseif(strtolower($row->status) == 'failed')
                                        <span class="badge bg-danger">{{ $row->status }}</span>
                                    @else
                                        <span class="badge bg-primary">{{ $row->status }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('edit training')
                                        @if(isset($pendingManualByEnrollment[$row->id]))
                                            <a href="{{ route('training.manual-grading.show', $pendingManualByEnrollment[$row->id]) }}"
                                                class="btn btn-sm btn-primary">
                                                {{ __('Go to manual grading') }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endcan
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
        </div>
        @if ($report->hasPages())
            <div class="card-footer d-flex justify-content-end">{{ $report->withQueryString()->links() }}</div>
        @endif
    </div>
@endsection
