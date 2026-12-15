@extends('layouts.app')
@php
    use App\Support\SchedulingAsOf;
@endphp
@section('page-title')
    {{ __('Guard activity detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('parameter-zone.browse') }}">{{ __('Zone detail overview') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Guard activity detail') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $guardAvatar = ! empty($guard?->profile)
            ? asset(Storage::url('upload/profile/' . $guard->profile))
            : asset(Storage::url('upload/profile/avatar.jpg'));
        $clientAvatar = ! empty($clientUser?->profile)
            ? asset(Storage::url('upload/profile/' . $clientUser->profile))
            : asset(Storage::url('upload/profile/avatar.jpg'));
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="mb-3">{{ __('Guard activity detail') }}</h5>
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-8">
                            <div class="d-flex flex-wrap gap-3">
                                <div class="flex-shrink-0">
                                    <img src="{{ $guardAvatar }}" alt="{{ $guard?->name }}"
                                        class="rounded-circle border"
                                        style="width: 120px; height: 120px; object-fit: cover;">
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <h6 class="mb-2">{{ __('Guard Name') }}</h6>
                                    <p class="fw-semibold mb-3">{{ $guard?->name ?? '—' }}</p>
                                    <dl class="row mb-0 small">
                                        <dt class="col-sm-4 col-md-3 text-muted">{{ __('Email') }}</dt>
                                        <dd class="col-sm-8 col-md-9 mb-2 text-break">{{ $guard?->email ?? '—' }}</dd>
                                        <dt class="col-sm-4 col-md-3 text-muted">{{ __('Phone') }}</dt>
                                        <dd class="col-sm-8 col-md-9 mb-0">{{ $guard?->phone_number ?? '—' }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <h6 class="text-muted small text-uppercase mb-2">{{ __('Client') }}</h6>
                            <div class="d-flex gap-2 align-items-center">
                                <img src="{{ $clientAvatar }}" alt="{{ $clientUser?->name }}"
                                    class="rounded-circle border flex-shrink-0"
                                    style="width: 56px; height: 56px; object-fit: cover;">
                                <div class="small min-w-0">
                                    <p class="fw-semibold mb-1">{{ $clientUser?->name ?? '—' }}</p>
                                    <p class="mb-0 text-muted text-break">{{ $clientUser?->email ?? '—' }}</p>
                                    @if (! empty($clientUser?->phone_number))
                                        <p class="mb-0 text-muted">{{ $clientUser->phone_number }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @if ($dateFrom || $dateTo)
                        <hr class="my-3">
                        <p class="mb-0 text-muted small">
                            <strong>{{ __('Period') }}:</strong>
                            {{ $dateFrom ? dateFormat($dateFrom) : '—' }}
                            —
                            {{ $dateTo ? dateFormat($dateTo) : '—' }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Scheduling List') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <p class="small text-muted mb-2">{{ __('Guard activity scheduling list hint') }}</p>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Client Location') }}</th>
                                    <th>{{ __('Duty Time') }}</th>
                                    <th>{{ __('Start Date') }}</th>
                                    <th>{{ __('End Date') }}</th>
                                    <th class="text-nowrap">{{ __('Guard activity scheduling status column') }}</th>
                                    <th>{{ __('Notes') }}</th>
                                    @can('edit scheduling')
                                        <th class="text-end">{{ __('Action') }}</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($schedulings as $sch)
                                    @php
                                        $asOf = SchedulingAsOf::status($sch, $schedulingStatusAsOf);
                                        $loc = $sch->locationes;
                                        $locLabel = $loc
                                            ? ($loc->site_name ?: $loc->location ?: '—')
                                            : '—';
                                    @endphp
                                    <tr>
                                        <td>{{ $locLabel }}</td>
                                        <td>{{ $sch->dutys?->title ?? '—' }}</td>
                                        <td>{{ dateFormat($sch->start_date) }}</td>
                                        <td>{{ dateFormat($sch->end_date) }}</td>
                                        <td>
                                            @if ($asOf === SchedulingAsOf::STATUS_ACTIVE)
                                                <span class="badge text-bg-success">{{ __('Scheduling assignment status active') }}</span>
                                            @elseif ($asOf === SchedulingAsOf::STATUS_ENDED)
                                                <span class="badge text-bg-secondary">{{ __('Scheduling assignment status ended') }}</span>
                                            @elseif ($asOf === SchedulingAsOf::STATUS_UPCOMING)
                                                <span class="badge text-bg-info">{{ __('Scheduling assignment status upcoming') }}</span>
                                            @else
                                                <span class="badge text-bg-warning text-dark">{{ __('Scheduling assignment status legacy') }}</span>
                                            @endif
                                        </td>
                                        <td class="small">{{ \Illuminate\Support\Str::limit((string) ($sch->notes ?? ''), 80) ?: '—' }}</td>
                                        @can('edit scheduling')
                                            <td class="text-end">
                                                <a class="avtar avtar-xs btn-link-primary text-primary customModal"
                                                    href="#"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-html="false"
                                                    data-bs-original-title="{{ __('Edit Scheduling') }}"
                                                    data-size="lg"
                                                    data-url="{{ route('scheduling.edit', encrypt($sch->id)) }}"
                                                    data-title="{{ __('Edit Scheduling') }}">
                                                    <i data-feather="edit" width="18" height="18"></i>
                                                </a>
                                            </td>
                                        @endcan
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ Gate::check('edit scheduling') ? 7 : 6 }}"
                                            class="text-center text-muted py-3">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($schedulings->hasPages())
                        <div class="d-flex justify-content-end mt-3">{{ $schedulings->links() }}</div>
                    @endif
                </div>
            </div>

            @can('manage attendance')
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('attendance List') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Client Location') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Start Time') }}</th>
                                        <th>{{ __('End Time') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($attendances as $attendance)
                                        <tr>
                                            <td>{{ $attendance->locationes?->location ?? '—' }}</td>
                                            <td>{{ dateFormat($attendance->date) }}</td>
                                            <td>{{ ! empty($attendance->start_time) ? timeFormat($attendance->start_time) : '-' }}</td>
                                            <td>{{ ! empty($attendance->end_time) ? timeFormat($attendance->end_time) : '-' }}</td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="{{ route('attendance.show', encrypt($attendance->id)) }}"
                                                    target="_blank" rel="noopener noreferrer">
                                                    <i data-feather="eye" class="align-text-bottom" style="width:16px;height:16px;"></i>
                                                    {{ __('Detail') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">{{ __('No records found.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($attendances->hasPages())
                            <div class="d-flex justify-content-end mt-3">{{ $attendances->links() }}</div>
                        @endif
                    </div>
                </div>
            @endcan

            @if (Gate::check('manage spot check') || Gate::check('show spot check'))
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Spot Check Report') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Site') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Check In') }}</th>
                                        <th>{{ __('Progress') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th style="width: 140px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($spotGroups as $group)
                                        <tr>
                                            <td class="align-middle">{{ $group['site_name'] }}</td>
                                            <td class="align-middle">{{ $group['date_display'] }}</td>
                                            <td class="align-middle">{{ $group['shift_text'] }}</td>
                                            <td class="align-middle">
                                                <span class="badge bg-light text-dark">
                                                    {{ $group['checked_count'] }}/{{ $group['total_points'] }} {{ __('Points') }}
                                                    @if (($group['round_count'] ?? 0) > 1)
                                                        · {{ $group['round_count'] }} {{ __('Rounds') }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                @if ($group['has_abnormal'])
                                                    <span class="badge bg-danger">{{ __('Abnormal') }}</span>
                                                @else
                                                    <span class="badge bg-success">{{ __('Normal') }}</span>
                                                @endif
                                            </td>
                                            <td class="align-middle">
                                                <a href="{{ route('spot-check.show', ['guard_id' => $group['guard_id'], 'client_location_id' => $group['client_location_id'], 'date' => $group['date']]) }}"
                                                    target="_blank" rel="noopener noreferrer"
                                                    class="btn btn-outline-primary btn-sm">
                                                    <i class="ti ti-external-link align-text-bottom"></i>
                                                    {{ __('View Detail') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-3">{{ __('No records found.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($spotGroups->hasPages())
                            <div class="d-flex justify-content-end mt-3">{{ $spotGroups->links() }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
