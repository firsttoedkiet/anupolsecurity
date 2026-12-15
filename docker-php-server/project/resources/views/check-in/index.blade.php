@extends('layouts.app')
@section('page-title')
    {{ __('Check-in') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Check-in') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Check-in at Location') }}</h5>
                            <p class="text-muted mb-0">{{ __('Select a location and tap Check-in. Your GPS position will be verified.') }}</p>
                        </div>
                        @if (Gate::check('manage check-in location'))
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('check-in-location.index') }}">
                                    <i class="ti ti-settings align-text-bottom"></i>
                                    {{ __('Manage Locations') }}
                                </a>
                                <a class="btn btn-outline-secondary" href="{{ route('check-in.records') }}">
                                    <i class="ti ti-list align-text-bottom"></i>
                                    {{ __('Records') }}
                                </a>
                                <a class="btn btn-outline-secondary" href="{{ route('check-in.tracking') }}">
                                    <i class="ti ti-user-search align-text-bottom"></i>
                                    {{ __('Tracking') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if ($locations->isEmpty())
                        <div class="text-center py-5">
                            <i class="ti ti-map-pin-off f-48 text-muted"></i>
                            <p class="mt-3 text-muted">{{ __('No check-in locations available.') }}</p>
                            @if (Gate::check('manage check-in location'))
                                <a class="btn btn-secondary" href="{{ route('check-in-location.create') }}">{{ __('Create location') }}</a>
                            @endif
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($locations as $loc)
                                @php
                                    $hasCheckedIn = auth()->user()->type === 'security guard'
                                        ? $todayRecords->where('check_in_location_id', $loc->id)->where('user_id', auth()->id())->isNotEmpty()
                                        : false;
                                @endphp
                                <div class="col-md-6 col-lg-4">
                                    <div class="card border h-100 {{ $hasCheckedIn ? 'border-success' : '' }}">
                                        <div class="card-body">
                                            <h6 class="card-title">{{ $loc->name }}</h6>
                                            @if ($loc->instruction)
                                                <p class="card-text text-muted small">{{ Str::limit($loc->instruction, 80) }}</p>
                                            @endif
                                            <p class="small mb-2">
                                                <i class="ti ti-map-pin me-1"></i>
                                                {{ $loc->latitude }}, {{ $loc->longitude }}
                                                <span class="text-muted">({{ $loc->radius }}m)</span>
                                            </p>
                                            @if (auth()->user()->type === 'security guard' || auth()->user()->type === 'owner' || auth()->user()->type === 'manager')
                                                @if ($hasCheckedIn)
                                                    <span class="badge bg-success"><i class="ti ti-check me-1"></i>{{ __('Checked in') }}</span>
                                                @else
                                                    {{ Form::open(['route' => 'check-in.store', 'method' => 'post', 'class' => 'check-in-form']) }}
                                                    {{ Form::hidden('location_id', $loc->id) }}
                                                    {{ Form::hidden('latitude', '', ['id' => 'lat_' . $loc->id]) }}
                                                    {{ Form::hidden('longitude', '', ['id' => 'lng_' . $loc->id]) }}
                                                    <div class="mb-2">
                                                        {{ Form::text('notes', null, ['class' => 'form-control form-control-sm', 'placeholder' => __('Notes (optional)'), 'maxlength' => 500]) }}
                                                    </div>
                                                    <button type="button" class="btn btn-primary btn-sm check-in-btn" data-loc-id="{{ $loc->id }}">
                                                        <i class="ti ti-map-pin me-1"></i>{{ __('Check-in') }}
                                                    </button>
                                                    {{ Form::close() }}
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($todayRecords->isNotEmpty())
            <div class="col-12 mt-4">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ __('Today\'s Check-ins') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>{{ __('Location') }}</th>
                                        <th>{{ __('User') }}</th>
                                        <th>{{ __('Time') }}</th>
                                        <th>{{ __('Position') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($todayRecords->take(20) as $rec)
                                        <tr>
                                            <td>{{ $rec->checkInLocation->name ?? '-' }}</td>
                                            <td>{{ $rec->user->name ?? '-' }}</td>
                                            <td>{{ $rec->check_in_time ? \Carbon\Carbon::parse($rec->check_in_time)->format('H:i') : '-' }}</td>
                                            <td class="small text-muted">{{ $rec->latitude }}, {{ $rec->longitude }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.check-in-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var locId = this.getAttribute('data-loc-id');
            var form = this.closest('.check-in-form');
            var latInput = form.querySelector('#lat_' + locId);
            var lngInput = form.querySelector('#lng_' + locId);

            if (!navigator.geolocation) {
                alert('{{ __("Geolocation is not supported by your browser.") }}');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>{{ __("Getting location...") }}';

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    latInput.value = position.coords.latitude;
                    lngInput.value = position.coords.longitude;
                    form.submit();
                },
                function(error) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="ti ti-map-pin me-1"></i>{{ __("Check-in") }}';
                    var msg = '{{ __("Unable to get your location.") }}';
                    if (error.code === 1) msg = '{{ __("Location permission denied.") }}';
                    else if (error.code === 2) msg = '{{ __("Location unavailable.") }}';
                    else if (error.code === 3) msg = '{{ __("Location request timed out.") }}';
                    alert(msg);
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        });
    });
});
</script>
@endpush
