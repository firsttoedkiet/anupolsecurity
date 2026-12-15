@extends('layouts.app')

@section('page-title')
    {{ __('Spot Check') }} — {{ __('Site daily timeline') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('spot-check.index', array_filter(['date_from' => $filters['date_from'] ?? $date, 'date_to' => $filters['date_to'] ?? $date])) }}">{{ __('Spot Check') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Site daily timeline') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
        $subSiteLabel = function (int $idx) use ($subSites) {
            $sub = $subSites[$idx] ?? null;
            return !empty($sub['sub_site_name']) ? $sub['sub_site_name'] : __('Point no').' '.($idx + 1);
        };
        $clientName = trim((string) ($location->client?->users?->name ?? ''));
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('Site daily timeline') }}</h5>
                    <a href="{{ route('spot-check.index', array_filter(['date_from' => $date, 'date_to' => $date])) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-arrow-left align-text-bottom"></i> {{ __('Back') }}
                    </a>
                </div>
                <div class="card-body">
                    <p class="text-muted small">{{ __('Summary and timeline use scheduling (duty time) per guard and scan date. Open a row from the report to filter the log by shift.') }}</p>

                    <div class="row mb-4">
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Client') }}</label>
                            <p class="fw-semibold mb-0">{{ $clientName !== '' ? $clientName : '—' }}</p>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Site') }}</label>
                            <p class="fw-semibold mb-0">{{ $location->site_name ?? '—' }}</p>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Date') }}</label>
                            <p class="fw-semibold mb-0">{{ $dateDisplay }}</p>
                        </div>
                        @if ($summaryRow && !empty($summaryRow['duty_time_label']))
                            <div class="col-md-6 col-lg-4 mb-3">
                                <label class="text-muted small text-uppercase">{{ __('Shift') }}</label>
                                <p class="fw-semibold mb-0">{{ $summaryRow['duty_time_label'] }}</p>
                            </div>
                        @endif
                        @if ($summaryRow)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <label class="text-muted small text-uppercase">{{ __('Distinct checkpoints scanned') }}</label>
                                <p class="fw-semibold mb-0">
                                    {{ $summaryRow['distinct_points_checked'] }}/{{ $summaryRow['total_points_on_site'] }}
                                    <span class="text-muted small">({{ __('Total records') }}: {{ $summaryRow['total_records'] }})</span>
                                </p>
                            </div>
                            @if (($summaryRow['max_round_count'] ?? 0) > 0)
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <label class="text-muted small text-uppercase">{{ __('Max rounds') }}</label>
                                    <p class="fw-semibold mb-0">{{ $summaryRow['max_round_count'] }} {{ __('Rounds') }}</p>
                                </div>
                            @endif
                            <div class="col-md-6 col-lg-4 mb-3">
                                <label class="text-muted small text-uppercase">{{ __('Guards who recorded checks') }}</label>
                                <p class="fw-semibold mb-0">{{ implode(', ', $summaryRow['guard_names'] ?? []) }}</p>
                            </div>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <label class="text-muted small text-uppercase">{{ __('Activity time span') }}</label>
                                <p class="fw-semibold mb-0">{{ $summaryRow['time_range_display'] }}</p>
                            </div>
                        @endif
                    </div>

                    <hr class="my-4">

                    <h6 class="mb-3">{{ __('Chronological log') }}</h6>
                    @if ($timeline->total() > 0)
                        <p class="text-muted small mb-2">
                            {{ __('Showing :from–:to of :total records', ['from' => $timeline->firstItem(), 'to' => $timeline->lastItem(), 'total' => $timeline->total()]) }}
                        </p>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Date and time') }}</th>
                                    <th>{{ __('Round') }}</th>
                                    <th>{{ __('Recorded by') }}</th>
                                    <th>{{ __('Checkpoint') }}</th>
                                    <th>{{ __('Notes') }}</th>
                                    <th style="min-width: 120px;">{{ __('Photo') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($timeline as $c)
                                    <tr>
                                        <td>{{ $c->checked_at ? $c->checked_at->format('d/m/Y H:i:s') : '—' }}</td>
                                        <td class="text-center">{{ $roundByCheckId[$c->id] ?? '—' }}</td>
                                        <td>{{ $c->guardUser?->name ?? '—' }}</td>
                                        <td>{{ $subSiteLabel((int) $c->sub_site_index) }}</td>
                                        <td>{{ trim((string) ($c->notes ?? '')) !== '' ? $c->notes : '—' }}</td>
                                        <td>
                                            @if ($c->photo)
                                                <a href="{{ asset('storage/upload/spot-check/'.$c->photo) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block">
                                                    <img src="{{ asset('storage/upload/spot-check/'.$c->photo) }}" alt="{{ __('Photo') }}" class="rounded img-thumbnail" style="max-width: 80px; max-height: 80px; object-fit: cover;">
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($timeline->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $timeline->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
