@extends('layouts.app')
@section('page-title')
    {{ __('Spot Check') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Spot Check') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php $scImportResult = session('spot_check_import_result'); @endphp
    <div class="row">
        <div class="col-12">
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="card">
                {{ Form::open(['route' => 'spot-check.index', 'method' => 'get']) }}
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('Spot Check Report') }}</h5>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <!-- @can('manage spot check')
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#spotCheckImportModal">
                                <i class="ti ti-file-import align-text-bottom"></i>
                                {{ __('Import') }}
                            </button>
                        @endcan -->
                        <div class="dropdown">
                            <button type="button" class="btn btn-outline-success btn-sm dropdown-toggle"
                                data-bs-toggle="dropdown" aria-expanded="false"
                                aria-label="{{ __('Export Excel') }}">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <button type="submit" class="dropdown-item"
                                        formaction="{{ route('spot-check.export') }}" name="export_format" value="default">
                                        {{ __('Excel format (standard)') }}
                                    </button>
                                </li>
                                <li>
                                    <button type="submit" class="dropdown-item"
                                        formaction="{{ route('spot-check.export') }}" name="export_format" value="cp">
                                        {{ __('Excel format CP (Sikhiu)') }}
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                    <div class="card-body pt-0">
                    <div class="row g-3 align-items-end mb-4">
                        <div class="col-md-2">
                            <label class="form-label">{{ __('Start Date') }}</label>
                            {{ Form::date('date_from', request('date_from'), ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('End Date') }}</label>
                            {{ Form::date('date_to', request('date_to'), ['class' => 'form-control']) }}
                        </div>
                        @if ($clients->isNotEmpty())
                            <div class="col-md-2">
                                <label class="form-label" for="spot_check_filter_client">{{ __('Client') }}</label>
                                <select name="client" id="spot_check_filter_client" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($clients as $c)
                                        <option value="{{ $c->id }}" {{ request('client') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        @if ($guards->isNotEmpty())
                            <div class="col-md-2">
                                <label class="form-label" for="spot_check_filter_guard_id">{{ __('Guard Name') }}</label>
                                <select name="guard_id" id="spot_check_filter_guard_id" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($guards as $g)
                                        <option value="{{ $g->id }}" {{ request('guard_id') == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('Filter') }}
                            </button>
                            <a href="{{ route('spot-check.index') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <h6 class="mt-2 mb-3">{{ __('Summary by site and day') }}</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Shift') }}</th>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Site') }}</th>
                                    <th>{{ __('Checkpoints scanned') }}</th>
                                    <th>{{ __('Total records') }}</th>
                                    <th>{{ __('Max rounds') }}</th>
                                    <th>{{ __('Guards') }}</th>
                                    <th>{{ __('Activity time span') }}</th>
                                    <th style="width: 140px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($siteDaySummaries as $row)
                                    <tr>
                                        <td class="align-middle">{{ $row['date_display'] }}</td>
                                        <td class="align-middle">{{ $row['duty_time_label'] ?? '—' }}</td>
                                        <td class="align-middle">{{ $row['client_name'] }}</td>
                                        <td class="align-middle">{{ $row['site_name'] }}</td>
                                        <td class="align-middle">
                                            {{ $row['distinct_points_checked'] }}/{{ $row['total_points_on_site'] }}
                                        </td>
                                        <td class="align-middle">{{ $row['total_records'] }}</td>
                                        <td class="align-middle">
                                            @if (($row['max_round_count'] ?? 0) > 0)
                                                {{ $row['max_round_count'] }} {{ __('Rounds') }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="align-middle small" title="{{ implode(', ', $row['guard_names'] ?? []) }}">
                                            {{ $row['guard_count'] }} {{ __('guards') }}
                                            @if ($row['guard_count'] > 0)
                                                <span class="text-muted d-block text-truncate" style="max-width: 220px;">{{ implode(', ', $row['guard_names'] ?? []) }}</span>
                                            @endif
                                        </td>
                                        <td class="align-middle">{{ $row['time_range_display'] }}</td>
                                        <td class="align-middle">
                                            <a href="{{ route('spot-check.site-day', array_filter(['client_location_id' => $row['client_location_id'], 'date' => $row['date'], 'duty_time_id' => array_key_exists('duty_time_id', $row) ? $row['duty_time_id'] : null], fn ($v) => $v !== null && $v !== '')) }}" class="btn btn-outline-primary btn-sm" rel="noopener noreferrer">
                                                <i class="ti ti-list-details align-text-bottom"></i>
                                                {{ __('Timeline') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-3">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($siteDaySummaries->hasPages())
                        <div class="d-flex justify-content-center mb-4">{{ $siteDaySummaries->withQueryString()->links() }}</div>
                    @endif

                    <h6 class="mb-3">{{ __('Per guard detail') }}</h6>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Guard') }}</th>
                                    <th>{{ __('Site') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Check In') }}</th>
                                    <th>{{ __('Progress') }}</th>
                                    <th style="width: 140px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($groupedReport as $group)
                                    <tr>
                                        <td class="align-middle">
                                            <strong>{{ $group['guard_name'] }}</strong>
                                        </td>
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
                                            @if (($group['contributing_guard_count'] ?? 0) > 1)
                                                @php
                                                    $names = $group['contributing_guard_names'] ?? [];
                                                    $title = implode(', ', $names);
                                                @endphp
                                                <span class="badge bg-info bg-opacity-25 text-dark border border-info ms-1"
                                                    title="{{ $title }}">
                                                    {{ __('Collaborative patrol') }}: {{ $group['contributing_guard_count'] }} {{ __('guards') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="align-middle">
                                            <a href="{{ route('spot-check.show', ['guard_id' => $group['guard_id'], 'client_location_id' => $group['client_location_id'], 'date' => $group['date']]) }}" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                                                <i class="ti ti-external-link align-text-bottom"></i>
                                                {{ __('View Detail') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-center text-muted py-4" colspan="6">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($groupedReport->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $groupedReport->withQueryString()->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('manage spot check')
        <div class="modal fade" id="spotCheckImportModal" tabindex="-1" aria-labelledby="spotCheckImportModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    {{ Form::open(['route' => 'spot-check.import', 'method' => 'post', 'files' => true]) }}
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="spotCheckImportModalLabel">{{ __('Import spot checks') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">
                            {{ __('Upload Excel (.xlsx) or tab-separated text. Columns must include site (Residence), checkpoint name, and created date/time. Site and checkpoint names must match those in client locations.') }}
                        </p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('File') }}</label>
                            <input type="file" name="import_file" class="form-control" accept=".xlsx,.xls,.csv,.txt"
                                required>
                        </div>
                        @if ($guards->isNotEmpty())
                            <div class="mb-3">
                                <label class="form-label" for="spot_check_import_default_guard">{{ __('Default guard (if staff name in file does not match a user)') }}</label>
                                <select name="default_guard_id" id="spot_check_import_default_guard" class="form-control form-select">
                                    <option value="">{{ __('None') }}</option>
                                    @foreach ($guards as $g)
                                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="form-check mb-2">
                            <input type="hidden" name="skip_duplicate_import" value="0">
                            <input type="checkbox" class="form-check-input" name="skip_duplicate_import" id="skipDupImport"
                                value="1" checked>
                            <label class="form-check-label" for="skipDupImport">{{ __('Skip rows that already exist (same guard, site, checkpoint, and check time)') }}</label>
                        </div>
                        <p class="text-muted small mb-0">{{ __('If the file uses device names instead of guard names, choose a default guard above.') }}</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-file-import align-text-bottom"></i> {{ __('Import') }}
                        </button>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>

        @if (!empty($scImportResult) && is_array($scImportResult))
            <div class="modal fade" id="spotCheckImportResultModal" tabindex="-1"
                aria-labelledby="spotCheckImportResultModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="spotCheckImportResultModalLabel">{{ __('Import result') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">
                                <strong>{{ __('Created') }}:</strong> {{ $scImportResult['created_count'] ?? 0 }}
                                · <strong>{{ __('Skipped') }}:</strong> {{ $scImportResult['skipped_count'] ?? 0 }}
                                · <strong>{{ __('Failed') }}:</strong> {{ $scImportResult['failed_count'] ?? 0 }}
                            </p>
                            @if (!empty($scImportResult['failed_list']))
                                <h6 class="mt-3 text-danger">{{ __('Failed rows') }}</h6>
                                <ul class="small mb-0">
                                    @foreach ($scImportResult['failed_list'] as $f)
                                        <li>{{ ($f['detail'] ?? '') }} — {{ $f['reason'] ?? '' }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if (!empty($scImportResult['skipped_list']))
                                <h6 class="mt-3 text-warning">{{ __('Skipped') }}</h6>
                                <ul class="small mb-0">
                                    @foreach (array_slice($scImportResult['skipped_list'], 0, 50) as $s)
                                        <li>{{ ($s['detail'] ?? '') }} — {{ $s['reason'] ?? '' }}</li>
                                    @endforeach
                                    @if (count($scImportResult['skipped_list']) > 50)
                                        <li>…</li>
                                    @endif
                                </ul>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{{ __('OK') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endcan
@endsection

@push('script-page')
    @php $scImportResultModal = session('spot_check_import_result'); @endphp
    <script>
        (function() {
            function initSpotCheckSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $client = $('#spot_check_filter_client');
                if ($client.length) {
                    if ($client.hasClass('select2-hidden-accessible')) {
                        $client.select2('destroy');
                    }
                    $client.select2({
                        width: '100%',
                        placeholder: @json(__('All')),
                        allowClear: true,
                        dropdownParent: $client.closest('form'),
                    });
                }
                var $guard = $('#spot_check_filter_guard_id');
                if ($guard.length) {
                    if ($guard.hasClass('select2-hidden-accessible')) {
                        $guard.select2('destroy');
                    }
                    $guard.select2({
                        width: '100%',
                        placeholder: @json(__('All')),
                        allowClear: true,
                        dropdownParent: $guard.closest('form'),
                    });
                }
                var $defGuard = $('#spot_check_import_default_guard');
                if ($defGuard.length) {
                    if ($defGuard.hasClass('select2-hidden-accessible')) {
                        $defGuard.select2('destroy');
                    }
                    $defGuard.select2({
                        width: '100%',
                        placeholder: @json(__('None')),
                        allowClear: true,
                        dropdownParent: $('#spotCheckImportModal'),
                    });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSpotCheckSelect2);
            } else {
                initSpotCheckSelect2();
            }
        })();
    </script>
    @can('manage spot check')
        @if (!empty($scImportResultModal) && is_array($scImportResultModal))
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var el = document.getElementById('spotCheckImportResultModal');
                    if (el && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        new bootstrap.Modal(el).show();
                    }
                });
            </script>
        @endif
    @endcan
@endpush
