@extends('layouts.app')
@section('page-title')
    @if (request()->is('attendances/today'))
        {{ __('Today attendances') }}
    @else
        {{ __('attendances') }}
    @endif
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('attendances') }}
            </a>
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
                            <h5>{{ __('attendance List') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap">
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning btn-sm dropdown-toggle"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="ti ti-file-certificate align-text-bottom"></i>
                                    {{ __('เอกสารที่เซ็น') }}
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                            data-bs-target="#uploadSignedModal">
                                            <i class="ti ti-upload me-2"></i>
                                            {{ __('แนบเอกสารที่เซ็นแล้ว') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                            data-bs-target="#signedListModal">
                                            <i class="ti ti-file-text me-2"></i>
                                            {{ __('รายการเอกสารที่แนบแล้ว') }}
                                            @if ($signedList->isNotEmpty())
                                                <span class="badge bg-primary rounded-pill ms-1">{{ $signedList->count() }}</span>
                                            @endif
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            <a href="{{ route('attendance.export-excel', array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to'), 'client' => request('client'), 'guard_id' => request('guard_id')])) }}"
                                class="btn btn-outline-success" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            @if (Gate::check('manage attendance'))
                                <form method="POST" action="{{ route('exports.start', 'attendance') }}" class="d-inline">
                                    @csrf
                                    @foreach (array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to'), 'client' => request('client'), 'guard_id' => request('guard_id')]) as $fk => $fv)
                                        <input type="hidden" name="{{ $fk }}" value="{{ $fv }}">
                                    @endforeach
                                    <button type="submit" class="btn btn-outline-success" title="ให้ระบบสร้างไฟล์ในเบื้องหลัง เหมาะกับช่วงข้อมูลมาก">
                                        <i class="ti ti-loader align-text-bottom"></i>
                                        {{ __('Export เบื้องหลัง') }}
                                    </button>
                                </form>
                            @endif
                            <a class="btn btn-primary"
                                href="{{ route('attendance.report', array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to'), 'client' => request('client'), 'guard_id' => request('guard_id')])) }}">
                                <i class="ti ti-report align-text-bottom"></i>
                                {{ __('Attendance Report') }}
                            </a>
                            @if (Gate::check('create attendance'))
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('attendance.create') }}" data-title="{{ __('Create Attendance') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Attendance') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'attendance.index', 'method' => 'get', 'class' => 'mb-4']) }}
                    <div class="row g-3 align-items-end">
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
                                <label class="form-label" for="attendance_filter_client">{{ __('Client') }}</label>
                                <select name="client" id="attendance_filter_client" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($clients as $c)
                                        <option value="{{ $c->id }}"
                                            {{ request('client') == $c->id ? 'selected' : '' }}>{{ $c->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        @if ($guards->isNotEmpty())
                            <div class="col-md-2">
                                <label class="form-label" for="attendance_filter_guard_id">{{ __('Guard Name') }}</label>
                                <select name="guard_id" id="attendance_filter_guard_id" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($guards as $g)
                                        <option value="{{ $g->id }}"
                                            {{ request('guard_id') == $g->id ? 'selected' : '' }}>{{ $g->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('Filter') }}
                            </button>
                            <a href="{{ route('attendance.index') }}"
                                class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <div class="dt-responsive table-responsive">
                        @include('partials.list-search-form', ['action' => route('attendance.index'), 'placeholder' => 'ชื่อพนักงาน / ลูกค้า / สถานที่', 'keep' => array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to'), 'client' => request('client'), 'guard_id' => request('guard_id')])])
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'user_guards.name', 'label' => __('Guard Name')])
                                    @include('partials.sortable-th', ['col' => 'user_clients.name', 'label' => __('Client Name')])
                                    <th>{{ __('Client Location') }}</th>
                                    @include('partials.sortable-th', ['col' => 'attendances.date', 'label' => __('Date')])
                                    @include('partials.sortable-th', ['col' => 'attendances.start_time', 'label' => __('Start Time')])
                                    <th>{{ __('Working Duration') }}</th>
                                    @include('partials.sortable-th', ['col' => 'attendances.end_time', 'label' => __('End Time')])
                                    <th>{{ __('Fine status') }}</th>
                                    @if (Gate::check('edit attendance') || Gate::check('delete attendance'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($attendances as $attendance)
                                    <tr>
                                        <td>{{ $attendance->guard_name }} </td>
                                        <td>
                                            <div class="text-truncate attendance-cell-long" title="{{ e($attendance->client_name) }}">
                                                {{ $attendance->client_name }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-truncate attendance-cell-long" title="{{ e($attendance->location) }}">
                                                {{ $attendance->location }}
                                            </div>
                                        </td>
                                        <td>{{ dateFormat($attendance->date) }} </td>
                                        <td>{{ timeFormat($attendance->start_time) }} </td>
                                        <td>
                                            @if ($attendance->start_time && $attendance->end_time)
                                                @php
                                                    $start = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->start_time);
                                                    $end = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->end_time);
                                                    if ($end->lt($start)) {
                                                        $end->addDay();
                                                    }
                                                    $diff = $start->diff($end);
                                                    $parts = [];
                                                    if ($diff->h > 0) {
                                                        $parts[] = $diff->h . ' ' . __('hrs');
                                                    }
                                                    if ($diff->i > 0) {
                                                        $parts[] = $diff->i . ' ' . __('mins');
                                                    }
                                                    if (empty($parts)) {
                                                        $parts[] = '0 ' . __('mins');
                                                    }
                                                @endphp
                                                {{ implode(' ', $parts) }}
                                            @elseif ($attendance->start_time && !$attendance->end_time)
                                                @php
                                                    $start = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->start_time);
                                                    $now = \Carbon\Carbon::now();
                                                    $diff = $start->diff($now);
                                                    $parts = [];
                                                    if ($diff->h > 0) {
                                                        $parts[] = $diff->h . ' ' . __('hrs');
                                                    }
                                                    if ($diff->i > 0) {
                                                        $parts[] = $diff->i . ' ' . __('mins');
                                                    }
                                                    if (empty($parts)) {
                                                        $parts[] = '0 ' . __('mins');
                                                    }
                                                @endphp
                                                {{ implode(' ', $parts) }}
                                                <span class="badge bg-success ms-1">{{ __('Working') }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ !empty($attendance->end_time) ? timeFormat($attendance->end_time) : '-' }}</td>
                                        <td>
                                            @php
                                                $lateFine = (float) ($attendance->resolved_late_fine ?? 0);
                                                $earlyFine = (float) ($attendance->resolved_early_checkout_fine ?? 0);
                                            @endphp
                                            @if ($lateFine > 0)
                                                <span class="badge bg-danger" title="{{ __('Late fine deduction') }}">
                                                    {{ __('Late') }} ฿{{ number_format($lateFine, 0) }}
                                                </span>
                                            @endif
                                            @if ($earlyFine > 0)
                                                <span class="badge bg-warning text-dark ms-1" title="{{ __('Early checkout fine deduction') }}">
                                                    {{ __('Early checkout') }} ฿{{ number_format($earlyFine, 0) }}
                                                </span>
                                            @endif
                                            @if ($lateFine <= 0 && $earlyFine <= 0)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        @if (Gate::check('edit attendance') || Gate::check('delete attendance'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['attendance.destroy', encrypt($attendance->id)]]) !!}
                                                    <a class="avtar avtar-xs btn-link-info text-info"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detail') }}"
                                                        href="{{ route('attendance.show', encrypt($attendance->id)) }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                    @if (Gate::check('edit attendance'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                            data-bs-toggle="tooltip" data-size="lg"
                                                            data-bs-original-title="{{ __('Edit') }}" href="#"
                                                            data-url="{{ route('attendance.edit', encrypt($attendance->id)) }}"
                                                            data-title="{{ __('Edit Attendance') }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete attendance'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endif
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $attendances])

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="signedListModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('รายการเอกสารที่แนบแล้ว') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if ($signedList->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('วันที่ตรวจ') }}</th>
                                        <th>{{ __('ชื่อไฟล์') }}</th>
                                        <th>{{ __('วันที่อัปโหลด') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($signedList as $sig)
                                        <tr>
                                            <td>{{ dateFormat($sig->inspection_date ?? $sig->date_from) }}</td>
                                            <td>{{ $sig->original_filename ?? $sig->signed_attachment }}</td>
                                            <td>{{ $sig->created_at ? btDate($sig->created_at, 'd/m/Y H:i') : '-' }}</td>
                                            <td class="text-end">
                                                <a href="{{ Storage::url('upload/attendance-report/' . $sig->signed_attachment) }}"
                                                    target="_blank" class="btn btn-sm btn-link">
                                                    <i class="ti ti-file"></i> {{ __('View') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0">{{ __('No data') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadSignedModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ Form::open(['method' => 'POST', 'route' => 'attendance.upload-signed', 'enctype' => 'multipart/form-data']) }}
                @if (request()->filled('client'))
                    {{ Form::hidden('client', request('client')) }}
                @endif
                @if (request()->filled('guard_id'))
                    {{ Form::hidden('guard_id', request('guard_id')) }}
                @endif
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบเอกสารที่เซ็นแล้ว') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('วันที่ตรวจ') }}</label>
                        {{ Form::date('inspection_date', request('date_from') ?? date('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
                    </div>
                    <p class="text-muted small">{{ __('พิมพ์ออกมา เซ็น แล้วแนบกลับเข้าระบบ (PDF, JPG, PNG สูงสุด 5MB)') }}</p>
                    {{ Form::file('signed_attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    {{ Form::submit(__('อัปโหลด'), ['class' => 'btn btn-primary']) }}
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
@endsection

@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <style>
        .attendance-cell-long {
            max-width: 14rem;
        }
    </style>
@endpush

@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script>
        (function () {
            function initAttendanceFilterSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $client = $('#attendance_filter_client');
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
                var $guard = $('#attendance_filter_guard_id');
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
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAttendanceFilterSelect2);
            } else {
                initAttendanceFilterSelect2();
            }
        })();
    </script>
    <script>
        window.bindAttendanceTime24h = function ($root) {
            if (typeof flatpickr !== 'function' || !$root || !$root.length) {
                return;
            }
            var opts = {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                disableMobile: true,
                minuteIncrement: 1,
                allowInput: true
            };
            $root.find('input.fp-attendance-time').each(function () {
                if (this._flatpickr) {
                    this._flatpickr.destroy();
                }
                flatpickr(this, opts);
            });
        };
    </script>
    <script>
        $(document).on("change", "#client", function(e) {
            var csrf = $("meta[name=csrf-token]").attr("content");
            var value = $(this).val();
            var action = $(this).data("url");
            $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: "{{ route('client.location') }}",
                data: {
                    value: value,
                },

                success: function(response) {
                    $('.location').empty();
                    var locationDropdown =
                        `<select class="form-control hidesearch location" id="location" name="location">`;

                    $.each(response.location, function(key, value) {
                        locationDropdown += `<option value="${key}">${value}</option>`;
                    });

                    locationDropdown += `</select>`;

                    $('.location_div').html(locationDropdown);
                    select2();
                }


            });
        });
    </script>
@endpush
