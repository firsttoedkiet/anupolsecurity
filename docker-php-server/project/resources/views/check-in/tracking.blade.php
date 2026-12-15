@extends('layouts.app')
@section('page-title')
    {{ __('Check-in Tracking') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('check-in.index') }}">{{ __('Check-in') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Tracking') }}</li>
    </ul>
@endsection

@section('content')
    @php
        $missingIssueCount = $trackingRows->where('status', 'missing')->count();
        $lateIssueCount = $trackingRows->where('status', 'late')->count();
        $issueTotal = $missingIssueCount + $lateIssueCount;
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-1">{{ __('Check-in Tracking') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Shows assigned guards who have not checked in, or checked in after lineup time (from shift notifications).') }}
                            </p>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                            <a class="btn btn-secondary btn-sm" href="{{ route('check-in.index') }}">
                                <i class="ti ti-map-pin align-text-bottom"></i>
                                {{ __('Check-in') }}
                            </a>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('check-in.records') }}">
                                <i class="ti ti-list align-text-bottom"></i>
                                {{ __('Records') }}
                            </a>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('check-in-location.index') }}">
                                <i class="ti ti-settings align-text-bottom"></i>
                                {{ __('Locations') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="card border mb-4 bg-light bg-opacity-50">
                        <div class="card-body py-3">
                            <form method="get" action="{{ route('check-in.tracking') }}" class="row g-3 align-items-end">
                                <div class="col-md-4 col-lg-3">
                                    <label class="form-label fw-semibold mb-1" for="tracking_date">{{ __('Date') }}</label>
                                    <input type="date" name="date" id="tracking_date" value="{{ $date }}" class="form-control">
                                </div>
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="ti ti-filter me-1"></i>{{ __('Filter') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    @if ($issueTotal > 0)
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="border rounded-3 p-3 h-100 bg-warning bg-opacity-10 border-warning border-opacity-25">
                                    <div class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Not checked in') }}</div>
                                    <div class="fs-3 fw-bold text-warning">{{ $missingIssueCount }}</div>
                                    <div class="small text-muted">{{ __('Assigned but no check-in record for this date') }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded-3 p-3 h-100 bg-danger bg-opacity-10 border-danger border-opacity-25">
                                    <div class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Late check-in') }}</div>
                                    <div class="fs-3 fw-bold text-danger">{{ $lateIssueCount }}</div>
                                    <div class="small text-muted">{{ __('Checked in after lineup notify time') }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded-3 p-3 h-100 bg-body-secondary border">
                                    <div class="text-muted small text-uppercase fw-semibold mb-1">{{ __('Total issues') }}</div>
                                    <div class="fs-3 fw-bold">{{ $issueTotal }}</div>
                                    <div class="small text-muted">{{ __('Rows listed below by location') }}</div>
                                </div>
                            </div>
                        </div>
                    @elseif ($trackingRows->isEmpty())
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                            <i class="ti ti-circle-check fs-4"></i>
                            <div>
                                <strong>{{ __('All clear') }}</strong> — {{ __('No missing or late check-ins for assigned locations on this date.') }}
                            </div>
                        </div>
                    @endif

                    @if ($locationTotals->isNotEmpty())
                        <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
                            <i class="ti ti-chart-bar text-primary"></i>{{ __('Totals by location') }}
                        </h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-hover align-middle mb-0 border rounded overflow-hidden">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Location') }}</th>
                                        <th class="text-center">{{ __('Lineup photo') }}</th>
                                        <th class="text-center">{{ __('Checked in') }}</th>
                                        <th class="text-center">{{ __('Not checked in') }}</th>
                                        <th class="text-center">{{ __('Late check-in') }}</th>
                                        <th class="text-center">{{ __('Total assigned') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($locationTotals as $tot)
                                        @php
                                            $lineup = $lineupPhotosByLocation->get($tot->location_id);
                                        @endphp
                                        <tr>
                                            <td class="fw-medium">{{ $tot->location_name }}</td>
                                            <td class="text-center">
                                                @if ($lineup)
                                                    <a href="{{ $lineup->photo_url }}" target="_blank" rel="noopener noreferrer" class="d-inline-block">
                                                        <img src="{{ $lineup->photo_url }}" alt="{{ __('Lineup photo') }}" class="rounded border" style="max-height: 52px; max-width: 80px; object-fit: cover;">
                                                    </a>
                                                    @if (!empty($lineup->uploaded_by_name))
                                                        <div class="small text-muted mt-1">{{ Str::limit($lineup->uploaded_by_name, 24) }}</div>
                                                    @endif
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($tot->total_assigned > 0)
                                                    <span class="text-success fw-semibold">{{ $tot->checked_in_count }} / {{ $tot->total_assigned }}</span>
                                                @else
                                                    <span class="text-muted">{{ $tot->checked_in_count }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($tot->total_assigned > 0)
                                                    @if ($tot->missing_count > 0)
                                                        <span class="badge bg-warning text-dark">{{ $tot->missing_count }}</span>
                                                    @else
                                                        <span class="text-muted">0</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($tot->total_assigned > 0)
                                                    @if (($tot->late_count ?? 0) > 0)
                                                        <span class="badge bg-danger">{{ $tot->late_count }}</span>
                                                    @else
                                                        <span class="text-muted">0</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($tot->total_assigned > 0)
                                                    {{ $tot->total_assigned }}
                                                @else
                                                    <span class="text-muted">{{ __('All') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($trackingRows->isEmpty())
                        @if ($locationTotals->isEmpty())
                            <div class="text-center py-5 text-muted">
                                <i class="ti ti-map-pin-off f-48 opacity-50"></i>
                                <p class="mt-3 mb-0">{{ __('No active check-in locations.') }}</p>
                            </div>
                        @endif
                    @else
                        <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
                            <i class="ti ti-users text-primary"></i>{{ __('Detail by location') }}
                        </h6>
                        @foreach ($trackingRows->groupBy('location_name') as $locationName => $rows)
                            <div class="card border mb-3 shadow-sm">
                                <div class="card-header bg-white py-2 d-flex align-items-center gap-2">
                                    <i class="ti ti-map-pin text-primary"></i>
                                    <span class="fw-semibold">{{ $locationName }}</span>
                                    <span class="badge bg-secondary ms-1">{{ $rows->count() }}</span>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-3">{{ __('User') }}</th>
                                                    <th>{{ __('Status') }}</th>
                                                    <th class="pe-3">{{ __('Check-in time') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($rows as $row)
                                                    <tr>
                                                        <td class="ps-3">{{ $row->user_name }}</td>
                                                        <td>
                                                            @if ($row->status === 'late')
                                                                <span class="badge bg-danger">
                                                                    <i class="ti ti-clock-exclamation me-1"></i>{{ __('Late check-in') }}
                                                                </span>
                                                                @if (!empty($row->lineup_cutoff))
                                                                    <small class="text-muted ms-1 d-inline-block">({{ __('Lineup notify cutoff') }} {{ $row->lineup_cutoff }})</small>
                                                                @endif
                                                            @else
                                                                <span class="badge bg-warning text-dark">
                                                                    <i class="ti ti-alert-circle me-1"></i>{{ __('Not checked in') }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="pe-3">
                                                            @if ($row->status === 'late' && !empty($row->check_in_time))
                                                                <span class="font-monospace">{{ $row->check_in_time }}</span>
                                                            @else
                                                                <span class="text-muted">—</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
