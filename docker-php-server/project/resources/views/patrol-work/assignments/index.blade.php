@extends('layouts.app')
@section('page-title')
    {{ __('Patrol site assignments') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('patrol-work.index') }}">{{ __('Patrol work') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Patrol site assignments') }}</a>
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
                            <h5>{{ __('Patrol site assignments') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('patrol-work.index') }}" class="btn btn-outline-secondary">
                                <i class="ti ti-map-pin align-text-bottom"></i>
                                {{ __('Patrol visits') }}
                            </a>
                            @canany(['create patrol work', 'manage patrol work'])
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('patrol-work.assignments.create') }}"
                                    data-title="{{ __('Create patrol assignment') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create patrol assignment') }}
                                </a>
                            @endcanany
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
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
                    @can('manage patrol work')
                        <div class="alert alert-light border mb-3" role="alert">
                            <form action="{{ route('patrol-work.mobile-site-policy') }}" method="post">
                                @csrf
                                <p class="small text-muted mb-2">{{ __('Patrol mobile check-in/out') }}</p>
                                <div class="row align-items-center justify-content-center g-3">
                                    <div class="col-12 col-md-5 text-md-end">
                                        <div class="fw-semibold">{{ __('Patrol flexible mode') }}</div>
                                        <p class="text-muted small mb-0">{{ __('Patrol flexible mode hint') }}</p>
                                    </div>
                                    <div class="col-auto d-flex align-items-center justify-content-center py-1">
                                        <div class="form-check form-switch mb-0">
                                            <input type="hidden" name="patrol_strict_main_site" value="off">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                id="patrol_strict_main_site_switch"
                                                name="patrol_strict_main_site" value="on"
                                                style="width: 3rem; height: 1.5rem;"
                                                {{ $patrolStrictMainSite ? 'checked' : '' }}
                                                aria-label="{{ __('Patrol mobile strict or flexible mode') }}">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-5 text-md-start">
                                        <div class="fw-semibold">{{ __('Patrol strict mode') }}</div>
                                        <p class="text-muted small mb-0">{{ __('Patrol strict mode hint') }}</p>
                                    </div>
                                </div>
                                <div class="text-end mt-3">
                                    <button type="submit" class="btn btn-sm btn-secondary">{{ __('Save') }}</button>
                                </div>
                            </form>
                        </div>
                    @endcan
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Sites (patrol assignment)') }}</th>
                                    <th>{{ __('Start Date') }}</th>
                                    <th>{{ __('End Date') }}</th>
                                    <th>{{ __('notes') }}</th>
                                    <th>{{ __('สถานะรับงาน') }}</th>
                                    @canany(['edit patrol work', 'manage patrol work'])
                                        <th>{{ __('Action') }}</th>
                                    @endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assignments as $row)
                                    @php
                                        if ($row->applies_to_all_sites) {
                                            $siteLabel = __('All sites');
                                        } elseif ($row->sites->isNotEmpty()) {
                                            $siteLabel = $row->sites
                                                ->map(fn ($l) => \Illuminate\Support\Str::limit($l->mainSiteShortLabel(), 40))
                                                ->implode(', ');
                                        } else {
                                            $siteLabel = '—';
                                        }
                                    @endphp
                                    <tr>
                                        <td>{{ $row->assigneeUser?->name ?? '—' }}</td>
                                        <td class="text-break" style="max-width: 280px;">{{ $siteLabel }}</td>
                                        <td>{{ $row->start_date ? dateFormat($row->start_date) : '—' }}</td>
                                        <td>{{ $row->end_date ? dateFormat($row->end_date) : '—' }}</td>
                                        <td class="text-break" style="max-width: 240px;">{{ \Illuminate\Support\Str::limit($row->notes ?? '', 80) }}</td>
                                        <td class="text-nowrap">
                                            @if ($row->accepted_at)
                                                <span class="badge bg-light-success text-success">{{ __('รับงานแล้ว') }}</span>
                                                <small class="text-muted d-block">{{ btDate($row->accepted_at, 'd/m/Y H:i') }}</small>
                                            @elseif ($row->end_date && $row->end_date->lt(today()))
                                                <span class="text-muted">{{ __('ไม่ได้กดรับงาน') }}</span>
                                            @else
                                                <span class="badge bg-light-warning text-warning">{{ __('รอรับงาน') }}</span>
                                            @endif
                                        </td>
                                        @canany(['edit patrol work', 'manage patrol work'])
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['patrol-work.assignments.destroy', $row->id]]) !!}
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                        href="#"
                                                        data-size="lg"
                                                        data-url="{{ route('patrol-work.assignments.edit', $row->id) }}"
                                                        data-title="{{ __('Edit patrol assignment') }}">
                                                        <i data-feather="edit"></i>
                                                    </a>
                                                    @can('manage patrol work')
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Delete') }}" href="#">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endcanany
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->can('edit patrol work') || auth()->user()->can('manage patrol work') ? 7 : 6 }}" class="text-center text-muted">
                                            {{ __('No records found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $assignments])
                </div>
            </div>
        </div>
    </div>
@endsection
