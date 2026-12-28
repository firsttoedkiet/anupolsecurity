@extends('layouts.app')

@section('page-title')
    {{ __('Job Application') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Job Application') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $formatPhone = function ($phone) {
            if (!$phone) {
                return '-';
            }
            $phone = preg_replace('/\D/', '', $phone);
            if (strlen($phone) == 10) {
                return preg_replace('/(\d{3})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            if (strlen($phone) == 9) {
                return preg_replace('/(\d{2})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            return $phone;
        };
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Job Application List') }}</h5>
                        </div>
                        @if (Gate::check('create job application'))
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('job-application.create') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>{{ __('Create Job Application') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ route('job-application.index') }}" class="mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-3">
                                <label class="form-label" for="job_application_q">{{ __('Search') }}</label>
                                <input type="text" name="q" id="job_application_q" value="{{ request('q') }}"
                                    class="form-control"
                                    placeholder="{{ __('เลขที่ / ชื่อ / อีเมล / เบอร์โทร') }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="job_application_position">{{ __('Position') }}</label>
                                <select name="position" id="job_application_position" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($guardTypes as $typeId => $typeName)
                                        <option value="{{ $typeId }}" {{ (string) request('position') === (string) $typeId ? 'selected' : '' }}>
                                            {{ $typeName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="job_application_status">{{ __('Status') }}</label>
                                <select name="status" id="job_application_status" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($statusOptions as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}" {{ request('status') === $statusKey ? 'selected' : '' }}>
                                            {{ $statusLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="job_application_date_from">{{ __('จากวันที่') }}</label>
                                <input type="date" name="date_from" id="job_application_date_from"
                                    value="{{ request('date_from') }}" class="form-control">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="job_application_date_to">{{ __('ถึงวันที่') }}</label>
                                <input type="date" name="date_to" id="job_application_date_to"
                                    value="{{ request('date_to') }}" class="form-control">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('Search') }}
                                </button>
                            </div>
                            <div class="col-auto">
                                <a href="{{ route('job-application.index') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-refresh"></i> {{ __('Clear') }}
                                </a>
                            </div>
                        </div>
                    </form>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Application Number') }}</th>
                                    <th>{{ __('Applicant Name') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Phone Number') }}</th>
                                    <th>{{ __('Position') }}</th>
                                    <th>{{ __('Application Date') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th style="text-align: center;">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($applications as $application)
                                    <tr>
                                        <td>{{ $application->application_number }}</td>
                                        <td>{{ $application->applicant_name }}
                                            @if(auth()->user()->type === 'owner' && $application->status === 'accepted' && $application->id_card_number)
                                                <details><summary>สถานะตรวจประวัติ</summary>
                                                    <form method="post" action="{{ route('rehire.record', $application->id) }}">@csrf
                                                        <select name="flag" class="form-select">
                                                            <option value="">ไม่มีรายการ</option>
                                                            @foreach(\App\Http\Controllers\RehireReviewController::FLAGS as $code => $label)
                                                                <option value="{{ $code }}" @selected($application->rehire_review === $code)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button class="btn btn-sm btn-primary">บันทึก</button>
                                                    </form>
                                                </details>
                                            @endif
                                        </td>
                                        <td>{{ $application->email }}</td>
                                        <td>{{ $formatPhone($application->phone_number) }}</td>
                                        <td>{{ $guardTypes[$application->position] ?? $application->position }}</td>
                                        <td>{{ dateFormatWithEra($application->application_date) }}</td>
                                        <td>
                                            @php
                                                $statusClass = [
                                                    'pending' => 'badge bg-warning',
                                                    'reviewing' => 'badge bg-info',
                                                    'interview' => 'badge bg-primary',
                                                    'accepted' => 'badge bg-success',
                                                    'rejected' => 'badge bg-danger',
                                                ];
                                            @endphp
                                            <span class="{{ $statusClass[$application->status] ?? 'badge bg-secondary' }}">
                                                {{ \App\Models\JobApplication::getStatusOptions()[$application->status] ?? $application->status }}
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="cart-action">
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['job-application.destroy', $application->id], 'class' => 'js-void-form']) !!}
                                                @can('show job application')
                                                    <a class="avtar avtar-xs btn-link-warning text-warning"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Detail') }}"
                                                        href="{{ route('job-application.show', $application->id) }}">
                                                        <i data-feather="eye"></i>
                                                    </a>
                                                @endcan
                                                @can('edit job application')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('job-application.edit', $application->id) }}">
                                                        <i data-feather="edit"></i>
                                                    </a>
                                                @endcan
                                                @can('show job application')
                                                    <a class="avtar avtar-xs btn-link-info text-info" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Document') }}"
                                                        href="{{ route('job-application.document', $application->id) }}">
                                                        <i data-feather="file-text"></i>
                                                    </a>
                                                @endcan
                                                @can('delete job application')
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}"
                                                        href="#">
                                                        <i data-feather="trash-2"></i>
                                                    </a>
                                                @endcan
                                                @if ($application->nextScreeningStage())
                                                    <small>รอ {{ $application->nextScreeningStage() }}</small>
                                                @endif
                                                @if ($application->mayReview(auth()->user()))
                                                    @if ($application->status == 'pending')
                                                        <a class="avtar avtar-xs btn-link-success text-success approve-application"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Approve') }}"
                                                            data-id="{{ $application->id }}" href="#">
                                                            <i data-feather="check-circle"></i>
                                                        </a>
                                                        <a class="avtar avtar-xs btn-link-danger text-danger reject-application"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Reject') }}"
                                                            data-id="{{ $application->id }}" href="#">
                                                            <i data-feather="x-circle"></i>
                                                        </a>
                                                    @endif
                                                @endif
                                                {!! Form::close() !!}
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $applications])

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <style>
        .swal2-confirm.swal2-confirm-custom-green {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
        }

        .swal2-confirm.swal2-confirm-custom-green:hover {
            background-color: #218838 !important;
            border-color: #1e7e34 !important;
        }

        .swal2-confirm.swal2-confirm-custom-red {
            background-color: #d33 !important;
            border-color: #d33 !important;
        }

        .swal2-confirm.swal2-confirm-custom-red:hover {
            background-color: #c82333 !important;
            border-color: #bd2130 !important;
        }
    </style>
    <script>
        $(document).on('click', '.approve-application', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var url = "{{ route('job-application.approve', ':id') }}".replace(':id', id);

            Swal.fire({
                title: '{{ __('Are you sure?') }}',
                text: '{{ __('Are you sure you want to approve this application?') }}',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{ __('Yes, approve it!') }}',
                cancelButtonText: '{{ __('Cancel') }}',
                buttonsStyling: true,
                customClass: {
                    confirmButton: 'swal2-confirm-custom-green'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'PUT'
                        },
                        success: function(response) {
                            if (response.status == 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '{{ __('Success') }}',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                setTimeout(function() {
                                    location.reload();
                                }, 1500);
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '{{ __('Error') }}',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: '{{ __('Error') }}',
                                text: '{{ __('Something went wrong') }}'
                            });
                        }
                    });
                }
            });
        });

        $(document).on('click', '.reject-application', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var url = "{{ route('job-application.reject', ':id') }}".replace(':id', id);

            Swal.fire({
                title: '{{ __('Are you sure you want to reject this application?') }}',
                icon: 'warning',
                input: 'textarea',
                inputPlaceholder: '{{ __('เหตุผลการปฏิเสธ (บังคับ)') }}',
                inputValidator: function (value) {
                    return (value && value.trim()) ? null : '{{ __('กรุณาระบุเหตุผลการปฏิเสธ') }}';
                },
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '{{ __('Yes, reject it!') }}',
                cancelButtonText: '{{ __('Cancel') }}',
                buttonsStyling: true,
                customClass: {
                    confirmButton: 'swal2-confirm-custom-red'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'PUT',
                            reject_reason: result.value
                        },
                        success: function(response) {
                            if (response.status == 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '{{ __('Success') }}',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                setTimeout(function() {
                                    location.reload();
                                }, 1500);
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '{{ __('Error') }}',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: '{{ __('Error') }}',
                                text: '{{ __('Something went wrong') }}'
                            });
                        }
                    });
                }
            });
        });
    </script>
@endpush
