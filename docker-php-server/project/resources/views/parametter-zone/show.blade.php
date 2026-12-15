@extends('layouts.app')
@php
    use App\Support\SchedulingAsOf;
@endphp
@section('page-title')
    {{ __('Zone detail') }} — {{ $parameterZone->name }}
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
            <a href="#">{{ $parameterZone->name }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row align-items-center g-3">
                        <div class="col">
                            <h5 class="mb-1">{{ $parameterZone->name }}</h5>
                            <p class="text-muted mb-0">
                                {{ __('Organizations in this zone') }}:
                                <strong>{{ $clients->total() }}</strong>
                            </p>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 align-items-center">
                            <form method="get" class="d-flex flex-wrap align-items-center gap-2"
                                action="{{ route('parameter-zone.show', encrypt($parameterZone->id)) }}">
                                <label class="form-label mb-0 text-nowrap" for="assignment_view_date">{{ __('Assignment view date') }}</label>
                                <input type="date" name="assignment_date" id="assignment_view_date"
                                    class="form-control form-control-sm" style="width: auto;"
                                    value="{{ $assignmentViewDate }}">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="ti ti-filter align-text-bottom"></i>
                                    {{ __('Filter') }}
                                </button>
                            </form>
                            <a href="{{ route('parameter-zone.browse') }}" class="btn btn-outline-secondary">
                                <i class="ti ti-arrow-left align-text-bottom"></i>
                                {{ __('Back') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Client List') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table id="parameter-zone-clients-table" class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Phone Number') }}</th>
                                    <th>{{ __('Contract Start Date') }}</th>
                                    <th>{{ __('Contract End Date') }}</th>
                                    <th>{{ __('Contract Status') }}</th>
                                    <th class="text-nowrap">{{ __('Site list') }}</th>
                                    <th class="text-nowrap">{{ __('Assigned officers') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($clients as $client)
                                    @php
                                        $schedCount = $client->schedulingsAsClient->count();
                                        $locCount = $client->clients?->location?->count() ?? 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-inline-block align-middle">
                                                <div class="overflow-hidden rounded-circle d-inline-block align-top m-r-15"
                                                    style="width: 40px; height: 40px;">
                                                    <img src="{{ !empty($client->profile) ? asset(Storage::url('upload/profile')) . '/' . $client->profile : asset(Storage::url('upload/profile')) . '/avatar.jpg' }}"
                                                        alt="" class="w-100 h-100"
                                                        style="object-fit: cover; object-position: center;">
                                                </div>
                                                <div class="d-inline-block">
                                                    <h6 class="mb-0">{{ $client->name }}</h6>
                                                    <div class="text-muted m-b-0">
                                                        {{ !empty($client->clients) ? clientPrefix() . $client->clients->client_id : '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $client->email }}</td>
                                        <td>{{ !empty($client->phone_number) ? $client->phone_number : '-' }}</td>
                                        <td>{{ $client->clients ? dateFormat($client->clients->contract_start_date) : '-' }}</td>
                                        <td>{{ $client->clients ? dateFormat($client->clients->contract_end_date) : '-' }}</td>
                                        <td>
                                            @php
                                                $status = $client->clients?->contract_status ?? '-';
                                                if ($status == 'Completed') {
                                                    $color = 'badge text-bg-danger';
                                                } elseif ($status == 'Runing') {
                                                    $color = 'badge text-bg-success';
                                                } else {
                                                    $color = 'badge text-bg-info';
                                                }
                                            @endphp
                                            <span class="{{ $color }}">{{ $status }}</span>
                                        </td>
                                        <td>
                                            @if ($locCount > 0)
                                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#zone-sites-{{ $client->id }}"
                                                    aria-expanded="false"
                                                    aria-controls="zone-sites-{{ $client->id }}">
                                                    <i class="ti ti-map-pin align-text-bottom"></i>
                                                    {{ __('Site list') }} ({{ $locCount }})
                                                </button>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($schedCount > 0)
                                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#zone-schedulings-{{ $client->id }}"
                                                    aria-expanded="false"
                                                    aria-controls="zone-schedulings-{{ $client->id }}">
                                                    <i class="ti ti-calendar-event align-text-bottom"></i>
                                                    {{ __('Assigned officers') }} ({{ $schedCount }})
                                                </button>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="cart-action">
                                                @can('edit client')
                                                    <a class="avtar avtar-xs btn-link-warning text-warning"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detail') }}"
                                                        href="{{ route('client.show', \Illuminate\Support\Facades\Crypt::encrypt($client->id)) }}">
                                                        <i data-feather="eye"></i></a>
                                                @endcan
                                                @can('edit client')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('client.edit', \Illuminate\Support\Facades\Crypt::encrypt($client->id)) }}">
                                                        <i data-feather="edit"></i></a>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                    @if ($locCount > 0)
                                        <tr class="collapse" id="zone-sites-{{ $client->id }}">
                                            <td colspan="9" class="p-0 border-0">
                                                <div class="px-3 py-3 mx-3 mb-3 bg-light rounded border">
                                                    <h6 class="small text-uppercase text-muted mb-2">{{ __('Site list') }}
                                                    </h6>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered mb-0 bg-white">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>{{ __('Site') }}</th>
                                                                    <th>{{ __('Location') }}</th>
                                                                    <th>{{ __('Site Instruction') }}</th>
                                                                    <th class="text-end">{{ __('Action') }}</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($client->clients->location as $loc)
                                                                    <tr>
                                                                        <td>{{ $loc->site_name ?: '—' }}</td>
                                                                        <td>{{ $loc->location ?: '—' }}</td>
                                                                        <td>{{ \Illuminate\Support\Str::limit(strip_tags((string) ($loc->site_instruction ?? '')), 120) ?: '—' }}
                                                                        </td>
                                                                        <td class="text-end">
                                                                            <a class="avtar avtar-xs btn-link-warning text-warning"
                                                                                href="{{ route('parameter-zone.client-location.show', encrypt($loc->id)) }}"
                                                                                target="_blank" rel="noopener noreferrer"
                                                                                data-bs-toggle="tooltip"
                                                                                data-bs-original-title="{{ __('Parameter zone site detail open') }}">
                                                                                <i data-feather="eye" width="18" height="18"></i>
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                    @if ($schedCount > 0)
                                        <tr class="collapse" id="zone-schedulings-{{ $client->id }}">
                                            <td colspan="9" class="p-0 border-0">
                                                <div class="px-3 py-3 mx-3 mb-3 bg-light rounded border">
                                                    <h6 class="small text-uppercase text-muted mb-2">
                                                        {{ __('Scheduling List') }}</h6>
                                                    <p class="small text-muted mb-2">{{ __('Zone schedulings as of date hint') }}
                                                    </p>
                                                    <div class="table-responsive">
                                                        @php
                                                            $schedLinkFrom = \Illuminate\Support\Carbon::parse($assignmentViewDate)->startOfMonth()->format('Y-m-d');
                                                            $schedLinkTo = \Illuminate\Support\Carbon::parse($assignmentViewDate)->endOfMonth()->format('Y-m-d');
                                                        @endphp
                                                        <table class="table table-sm table-bordered mb-0 bg-white">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>{{ __('Guard Name') }}</th>
                                                                    <th>{{ __('Client Location') }}</th>
                                                                    <th class="text-nowrap">{{ __('Assignment status on date') }}</th>
                                                                    <th class="text-end">{{ __('Action') }}</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($client->schedulingsAsClient as $sch)
                                                                    @php
                                                                        $asOf = SchedulingAsOf::status($sch, $assignmentViewDate);
                                                                        $schedGuardId = (int) ($sch->guard_id ?? 0);
                                                                        $activityQuery = array_filter([
                                                                            'guard_id' => $schedGuardId > 0 ? $schedGuardId : null,
                                                                            'client' => $client->id,
                                                                            'date_from' => $schedLinkFrom,
                                                                            'date_to' => $schedLinkTo,
                                                                        ]);
                                                                    @endphp
                                                                    <tr>
                                                                        <td>{{ $sch->guards?->name ?? '—' }}</td>
                                                                        <td>
                                                                            @if ($sch->locationes)
                                                                                {{ $sch->locationes->site_name ?: $sch->locationes->location }}
                                                                            @else
                                                                                —
                                                                            @endif
                                                                        </td>
                                                                        <td>
                                                                            @if ($asOf === SchedulingAsOf::STATUS_ACTIVE)
                                                                                <span
                                                                                    class="badge text-bg-success">{{ __('Scheduling assignment status active') }}</span>
                                                                            @elseif ($asOf === SchedulingAsOf::STATUS_ENDED)
                                                                                <span
                                                                                    class="badge text-bg-secondary">{{ __('Scheduling assignment status ended') }}</span>
                                                                            @elseif ($asOf === SchedulingAsOf::STATUS_UPCOMING)
                                                                                <span
                                                                                    class="badge text-bg-info">{{ __('Scheduling assignment status upcoming') }}</span>
                                                                            @else
                                                                                <span
                                                                                    class="badge text-bg-warning text-dark">{{ __('Scheduling assignment status legacy') }}</span>
                                                                            @endif
                                                                        </td>
                                                                        @php
                                                                            $canZoneActivity = Gate::check('manage attendance')
                                                                                || Gate::check('manage spot check')
                                                                                || Gate::check('show spot check');
                                                                        @endphp
                                                                        <td class="text-end">
                                                                            <div class="d-inline-flex align-items-center justify-content-end flex-wrap gap-2">
                                                                                @if ($schedGuardId > 0 && $canZoneActivity)
                                                                                    <a class="avtar avtar-xs btn-link-warning text-warning"
                                                                                        href="{{ route('parameter-zone.guard-activity', $activityQuery) }}"
                                                                                        target="_blank" rel="noopener noreferrer"
                                                                                        data-bs-toggle="tooltip"
                                                                                        data-bs-html="false"
                                                                                        data-bs-original-title="{{ __('View guard activity detail') }}">
                                                                                        <i data-feather="eye" width="18" height="18"></i>
                                                                                    </a>
                                                                                @endif
                                                                                @can('edit scheduling')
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
                                                                                @endcan
                                                                                @if (! (($schedGuardId > 0 && $canZoneActivity) || \Auth::user()->can('edit scheduling')))
                                                                                    <span class="text-muted small">—</span>
                                                                                @endif
                                                                            </div>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">{{ __('No records found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($clients->hasPages())
                        <div class="d-flex justify-content-end mt-3">
                            {{ $clients->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var table = document.getElementById('parameter-zone-clients-table');
            if (!table || typeof bootstrap === 'undefined' || !bootstrap.Collapse) {
                return;
            }
            table.querySelectorAll('tr.collapse[id^="zone-sites-"], tr.collapse[id^="zone-schedulings-"]').forEach(function (row) {
                row.addEventListener('show.bs.collapse', function () {
                    var id = this.id;
                    var clientId;
                    var otherId;
                    if (id.indexOf('zone-sites-') === 0) {
                        clientId = id.slice('zone-sites-'.length);
                        otherId = 'zone-schedulings-' + clientId;
                    } else if (id.indexOf('zone-schedulings-') === 0) {
                        clientId = id.slice('zone-schedulings-'.length);
                        otherId = 'zone-sites-' + clientId;
                    } else {
                        return;
                    }
                    var other = document.getElementById(otherId);
                    if (other && other.classList.contains('show')) {
                        bootstrap.Collapse.getOrCreateInstance(other).hide();
                    }
                });
            });
        });
    </script>
@endpush
