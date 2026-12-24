@extends('layouts.app')
@section('page-title')
    {{ __('User time attendance') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    </li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('User time attendance') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('User time attendance list') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap">
                            <a href="{{ route('user-time-attendance.export-excel', array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to'), 'user_id' => request('user_id', request('guard_id'))])) }}"
                                class="btn btn-outline-success" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            @if (Gate::check('manage user time attendance'))
                                <form method="POST" action="{{ route('exports.start', 'user-time-attendance') }}" class="d-inline">
                                    @csrf
                                    @foreach (array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to'), 'user_id' => request('user_id', request('guard_id'))]) as $fk => $fv)
                                        <input type="hidden" name="{{ $fk }}" value="{{ $fv }}">
                                    @endforeach
                                    <button type="submit" class="btn btn-outline-success" title="ให้ระบบสร้างไฟล์ในเบื้องหลัง เหมาะกับช่วงข้อมูลมาก">
                                        <i class="ti ti-loader align-text-bottom"></i>
                                        {{ __('Export เบื้องหลัง') }}
                                    </button>
                                </form>
                            @endif
                            @if (Gate::check('create user time attendance'))
                                <a class="btn btn-secondary customModal" href="#" data-size="xl"
                                    data-url="{{ route('user-time-attendance.create') }}"
                                    data-title="{{ __('Create user time attendance') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create user time attendance') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'user-time-attendance.index', 'method' => 'get', 'class' => 'mb-4']) }}
                    <div class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label">{{ __('Start Date') }}</label>
                            {{ Form::date('date_from', request('date_from'), ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('End Date') }}</label>
                            {{ Form::date('date_to', request('date_to'), ['class' => 'form-control']) }}
                        </div>
                        @if ($assignableUsers->isNotEmpty())
                            <div class="col-md-3">
                                <label class="form-label" for="uta_filter_user_id">{{ __('User') }}</label>
                                <select name="user_id" id="uta_filter_user_id" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($assignableUsers as $u)
                                        <option value="{{ $u->id }}"
                                            {{ (string) request('user_id', request('guard_id')) === (string) $u->id ? 'selected' : '' }}>
                                            {{ $u->name }} ({{ __($u->type) }})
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
                            <a href="{{ route('user-time-attendance.index') }}"
                                class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Shift start (scheduled)') }}</th>
                                    <th>{{ __('Shift end (scheduled)') }}</th>
                                    <th>{{ __('Actual check-in time') }}</th>
                                    <th>{{ __('Actual check-out time') }}</th>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('location') }}</th>
                                    <th>{{ __('notes') }}</th>
                                    @if (Gate::check('show user time attendance') || Gate::check('edit user time attendance') || Gate::check('delete user time attendance'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($records as $row)
                                    <tr>
                                        <td>{{ $row->user?->name }}</td>
                                        <td>{{ $row->attendance_date ? dateFormat($row->attendance_date) : '' }}</td>
                                        <td>{{ $row->time_start ? \Illuminate\Support\Str::substr($row->time_start, 0, 5) : '' }}</td>
                                        <td>{{ $row->time_end ? \Illuminate\Support\Str::substr($row->time_end, 0, 5) : '' }}</td>
                                        <td>
                                            @if ($row->check_in_at)
                                                {{ $row->check_in_at->timezone(config('app.timezone', 'Asia/Bangkok'))->format('H:i') }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($row->check_out_at)
                                                {{ $row->check_out_at->timezone(config('app.timezone', 'Asia/Bangkok'))->format('H:i') }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $row->clientUser?->name }}</td>
                                        <td>
                                            @if ($row->clientLocation)
                                                {{ \Illuminate\Support\Str::limit($row->clientLocation->site_name ?: $row->clientLocation->location, 35) }}
                                            @endif
                                        </td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->notes, 40) }}</td>
                                        @if (Gate::check('show user time attendance') || Gate::check('edit user time attendance') || Gate::check('delete user time attendance'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['user-time-attendance.destroy', encrypt($row->id)]]) !!}
                                                    @can('show user time attendance')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detail') }}"
                                                            href="{{ route('user-time-attendance.show', encrypt($row->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @if (Gate::check('edit user time attendance'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal" data-bs-toggle="tooltip"
                                                            data-size="xl" data-bs-original-title="{{ __('Edit') }}" href="#"
                                                            data-url="{{ route('user-time-attendance.edit', encrypt($row->id)) }}"
                                                            data-title="{{ __('Edit user time attendance') }}"><i data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete user time attendance'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"><i data-feather="trash-2"></i></a>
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
                    <div class="d-flex justify-content-end mt-3">
                        {{ $records->withQueryString()->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function() {
            function initUtaFilterSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $user = $('#uta_filter_user_id');
                if ($user.length) {
                    if ($user.hasClass('select2-hidden-accessible')) {
                        $user.select2('destroy');
                    }
                    $user.select2({
                        width: '100%',
                        placeholder: @json(__('All')),
                        allowClear: true,
                        dropdownParent: $user.closest('form'),
                    });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initUtaFilterSelect2);
            } else {
                initUtaFilterSelect2();
            }

            var selectLocationText = {!! json_encode(__('Select location')) !!};
            $(document).on("change", "#customModal #client", function() {
                var value = $(this).val();
                var $modal = $("#customModal");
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
                        var locationDropdown =
                            '<select class="form-control hidesearch location" id="location" name="location">' +
                            '<option value="">' + selectLocationText + '</option>';

                        $.each(response.location, function(key, val) {
                            locationDropdown += '<option value="' + key + '">' + val + '</option>';
                        });

                        locationDropdown += '</select>';

                        $modal.find('.location_div').html(locationDropdown);
                        select2();
                    }
                });
            });
        })();
    </script>
@endpush
