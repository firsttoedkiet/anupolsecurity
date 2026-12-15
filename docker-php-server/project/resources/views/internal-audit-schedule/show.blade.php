@php use App\Models\InternalAuditSchedule as Ias;
    use App\Services\InternalAuditScheduleService as IasService;
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('internal audit schedule title') }} — {{ __('View') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('internal-audit-schedule.index') }}">{{ __('internal audit schedule title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">{{ __('internal audit schedule title') }}</h5>
                        </div>
                        @if (Gate::check('manage internal audit schedule'))
                            <div class="col-auto">
                                <a href="{{ route('internal-audit-schedule.print', ['internal_audit_schedule' => $schedule->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-printer"></i> {{ __('Print') }}
                                </a>
                            </div>
                        @endif
                        @if (Gate::check('edit internal audit schedule'))
                            <div class="col-auto">
                                <a href="{{ route('internal-audit-schedule.edit', $schedule->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>{{ __('internal audit schedule type label') }}:</strong>
                        @if ($schedule->audit_type === Ias::AUDIT_TYPE_SPECIAL)
                            {{ __('internal audit schedule type special') }}
                        @else
                            {{ __('internal audit schedule type annual') }}
                        @endif
                    </p>
                    <div class="row g-3 mb-4">
                        <div class="col-md-3"><strong>{{ __('internal auditor list prepared by') }}</strong><br>{{ $schedule->prepared_by ?: '—' }}</div>
                        <div class="col-md-3"><strong>{{ __('internal audit schedule footer date prepared') }}</strong><br>{{ $schedule->prepared_date?->format('d/m/Y') ?? '—' }}</div>
                        <div class="col-md-3"><strong>{{ __('internal auditor list approved by') }}</strong><br>{{ $schedule->approved_by ?: '—' }}</div>
                        <div class="col-md-3"><strong>{{ __('internal audit schedule footer date approved') }}</strong><br>{{ $schedule->approval_date?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('internal audit schedule col no') }}</th>
                                    <th>{{ __('internal audit schedule col audit date') }}</th>
                                    <th>{{ __('internal audit schedule col time') }}</th>
                                    <th>{{ __('internal audit schedule col department') }}</th>
                                    <th>{{ __('internal audit schedule col audit topics') }}</th>
                                    <th>{{ __('internal audit schedule col related docs') }}</th>
                                    <th>{{ __('internal audit schedule col auditee') }}</th>
                                    <th>{{ __('internal audit schedule col auditor') }}</th>
                                    <th>{{ __('internal audit schedule col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $emptyScheduleBody = true;
                                    $scheduleRowDisplayNo = 0;
                                @endphp
                                @foreach ($schedule->schedule_rows ?? [] as $r)
                                    @if (! is_array($r))
                                        @continue
                                    @endif
                                    @php $row = array_merge(IasService::emptyScheduleRow(), array_intersect_key($r, IasService::emptyScheduleRow())); @endphp
                                    @if (! collect($row)->filter(fn ($v) => is_string($v) && $v !== '')->isEmpty())
                                        @php $emptyScheduleBody = false;
                                            $scheduleRowDisplayNo++;
                                        @endphp
                                        @php
                                            $dDisp = '';
                                            if (! empty($row['audit_date'])) {
                                                try {
                                                    $dDisp = \Carbon\Carbon::parse($row['audit_date'])->format('d/m/Y');
                                                } catch (\Throwable $e) {
                                                    $dDisp = (string) $row['audit_date'];
                                                }
                                            }
                                        @endphp
                                        <tr>
                                            <td>{{ $scheduleRowDisplayNo }}</td>
                                            <td>{{ $dDisp ?: '—' }}</td>
                                            <td>{{ $row['time_range'] ?: '—' }}</td>
                                            <td>{{ $row['department'] ?: '—' }}</td>
                                            <td>{!! $row['audit_topics'] ? nl2br(e($row['audit_topics'])) : '—' !!}</td>
                                            <td>{!! $row['related_documents'] ? nl2br(e($row['related_documents'])) : '—' !!}</td>
                                            <td>{!! $row['auditee'] ? nl2br(e($row['auditee'])) : '—' !!}</td>
                                            <td>{!! $row['auditor'] ? nl2br(e($row['auditor'])) : '—' !!}</td>
                                            <td>{!! $row['remarks'] ? nl2br(e($row['remarks'])) : '—' !!}</td>
                                        </tr>
                                    @endif
                                @endforeach
                                @if ($emptyScheduleBody)
                                    <tr>
                                        <td colspan="9" class="text-center">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
