@extends('layouts.app')

@section('page-title')
    {{ __('event participant list title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('list-of-event-participants.index') }}">{{ __('event participant list title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-11">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('event participant list title') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('list-of-event-participants.print', ['event_participant_list' => $eventParticipantList->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit list of event participants'))
                            <a href="{{ route('list-of-event-participants.edit', $eventParticipantList->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-3">{{ __('event participant list course name') }}</dt>
                        <dd class="col-sm-9">{{ $eventParticipantList->course_name }}</dd>
                        <dt class="col-sm-3">{{ __('event participant list event date') }}</dt>
                        <dd class="col-sm-9">{{ $eventParticipantList->event_date?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('event participant list event time') }}</dt>
                        <dd class="col-sm-9">{{ $eventParticipantList->event_time ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('event participant list location') }}</dt>
                        <dd class="col-sm-9">{{ $eventParticipantList->location ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('event participant list instructor') }}</dt>
                        <dd class="col-sm-9">{{ $eventParticipantList->instructor_name ?: '—' }}</dd>
                    </dl>

                    @php $line = 1; @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-4">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2" class="align-middle text-center">{{ __('event participant list col no') }}</th>
                                    <th rowspan="2" class="align-middle">{{ __('event participant list col name') }}</th>
                                    <th rowspan="2" class="align-middle">{{ __('event participant list col position') }}</th>
                                    <th colspan="2" class="text-center">{{ __('event participant list col signature') }}</th>
                                    <th rowspan="2" class="align-middle">{{ __('event participant list col evaluation') }}</th>
                                </tr>
                                <tr>
                                    <th class="text-center small">{{ __('event participant list morning') }}</th>
                                    <th class="text-center small">{{ __('event participant list afternoon') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($eventParticipantList->participants ?? [] as $r)
                                    @if (is_array($r))
                                        <tr>
                                            <td class="text-center">{{ $line++ }}</td>
                                            <td>{{ $r['full_name'] ?? '' }}</td>
                                            <td>{{ $r['position'] ?? '' }}</td>
                                            <td class="text-center">{{ ! empty($r['attendance_morning']) ? '✓' : '' }}</td>
                                            <td class="text-center">{{ ! empty($r['attendance_afternoon']) ? '✓' : '' }}</td>
                                            <td>{{ $r['evaluation_result'] ?? '' }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border rounded p-3 bg-light">
                        <div class="fw-semibold mb-2">{{ __('event participant list eval note title') }}</div>
                        <ul class="list-unstyled mb-0 small">
                            <li>{{ __('event participant list eval exam') }}: {{ $eventParticipantList->eval_method_exam ? '✓' : '—' }}</li>
                            <li>{{ __('event participant list eval practical') }}: {{ $eventParticipantList->eval_method_practical ? '✓' : '—' }}</li>
                            <li>{{ __('event participant list eval activity') }}: {{ $eventParticipantList->eval_method_activity ? '✓' : '—' }}</li>
                            <li>{{ __('event participant list eval other') }}: {{ $eventParticipantList->eval_method_other_detail ?: '—' }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
