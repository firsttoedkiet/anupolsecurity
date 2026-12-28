@extends('layouts.app')
@section('page-title')
    {{ __('Assignment attendance tracking') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('client-user-assignment.index') }}">{{ __('User assignment') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Assignment attendance tracking') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Assignment attendance tracking') }}</h5>
                            <p class="text-muted mb-0">{{ __('Track late and absent users by assignment (late_notify / absent_notify).') }}</p>
                        </div>
                        <div class="col-auto">
                            <a class="btn btn-outline-secondary" href="{{ route('client-user-assignment.index') }}">
                                <i class="ti ti-arrow-left align-text-bottom"></i>
                                {{ __('Assign client to user') }}
                            </a>
                        </div>
                    </div>
                </div>
                @if (! empty($holidayName))
                    <div class="alert alert-info py-2 mb-0">
                        <i class="ti ti-calendar-off align-text-bottom"></i>
                        {{ __('วันหยุด:') }} {{ $holidayName }} — {{ __('รายชื่อข้างล่างตัดคนที่ไม่ต้องเข้างานวันนี้แล้ว') }}
                    </div>
                @endif
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'assignment-attendance-tracking.index', 'method' => 'get', 'class' => 'mb-4']) }}
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Date') }}</label>
                            {{ Form::date('date', $selectedDate, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('Filter') }}
                            </button>
                            <a href="{{ route('assignment-attendance-tracking.index') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <h6 class="text-warning mt-4 mb-2">
                        <i class="ti ti-clock-exclamation me-1"></i>
                        {{ __('Users late (assignment attendance)') }}
                        <span class="badge bg-warning text-dark ms-1">{{ $lateRows->count() }}</span>
                    </h6>
                    <div class="dt-responsive table-responsive mb-4">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Phone') }}</th>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Location') }}</th>
                                    <th>{{ __('Duty') }}</th>
                                    <th>{{ __('Shift start') }}</th>
                                    <th>{{ __('Late notify time') }}</th>
                                    <th>{{ __('Absent notify time') }}</th>
                                    <th>{{ __('Remark') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lateRows as $row)
                                    <tr>
                                        <td>{{ $row->user_name }}</td>
                                        <td>{{ $row->user_phone }}</td>
                                        <td>{{ $row->client_name }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->location_label, 40) }}</td>
                                        <td>{{ $row->duty_title }}</td>
                                        <td>{{ $row->time_start }}</td>
                                        <td>{{ $row->late_notify }}</td>
                                        <td>{{ $row->absent_notify }}</td>
                                        <td>{{ $row->remark }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">{{ __('No records found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h6 class="text-danger mt-2 mb-2">
                        <i class="ti ti-user-off me-1"></i>
                        {{ __('Users absent (assignment attendance)') }}
                        <span class="badge bg-danger ms-1">{{ $absentRows->count() }}</span>
                    </h6>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Phone') }}</th>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Location') }}</th>
                                    <th>{{ __('Duty') }}</th>
                                    <th>{{ __('Shift start') }}</th>
                                    <th>{{ __('Late notify time') }}</th>
                                    <th>{{ __('Absent notify time') }}</th>
                                    <th>{{ __('Remark') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($absentRows as $row)
                                    <tr>
                                        <td>{{ $row->user_name }}</td>
                                        <td>{{ $row->user_phone }}</td>
                                        <td>{{ $row->client_name }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->location_label, 40) }}</td>
                                        <td>{{ $row->duty_title }}</td>
                                        <td>{{ $row->time_start }}</td>
                                        <td>{{ $row->late_notify }}</td>
                                        <td>{{ $row->absent_notify }}</td>
                                        <td>{{ $row->remark }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">{{ __('No records found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
