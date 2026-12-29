@extends('layouts.app')
@section('page-title')
    @if (request()->is('leaves/today'))
        {{ __('Today Leaves') }}
    @else
        {{ __('Leaves') }}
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
                @if (request()->is('leaves/today'))
                    {{ __('Today Leaves') }}
                @else
                    {{ __('Leaves') }}
                @endif
            </a>
        </li>
    </ul>
@endsection

@section('content')
@include('leave.limits',['person'=>auth()->user()])
<a class="btn btn-primary mb-2" href="{{ route('hr.index') }}">ศูนย์งาน HR</a>
@if(auth()->user()->type === 'owner')
    <a class="btn btn-outline-primary mb-2" href="{{ route('leave.routing') }}">ตั้งสายอนุมัติใบลา</a>
@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @php
        $isTodayLeave = !empty($todayOnly);
        $indexRoute = $isTodayLeave ? route('today.leave') : route('leave.index');
        $exportParams = array_filter(array_merge(request()->query(), $isTodayLeave ? ['scope' => 'today'] : []));
        $showApplicantColumn = !app(\App\Services\LeaveApplicantService::class)->restrictsToOwnLeavesOnly(auth()->user());
        $leaveService = app(\App\Services\LeaveService::class);
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Leave List') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap">
                            <a href="{{ route('leave.export-excel', $exportParams) }}"
                                class="btn btn-outline-success" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            @if (Gate::check('create leave'))
                                <a class="btn btn-secondary customModal" href="#" data-size="xl"
                                    data-url="{{ route('leave.create') }}" data-title="{{ __('Create Leave') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Leave') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ $indexRoute }}" class="mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-3">
                                <label class="form-label" for="leave_filter_q">{{ __('Search') }}</label>
                                <input type="text" name="q" id="leave_filter_q" value="{{ request('q') }}"
                                    class="form-control"
                                    placeholder="{{ __('ชื่อ / หน่วยงาน / เหตุผล / รหัสพนักงาน') }}">
                            </div>
                            @if ($showApplicantColumn)
                                <div class="col-6 col-md-2">
                                    <label class="form-label" for="leave_filter_user_type">{{ __('Type') }}</label>
                                    <select name="user_type" id="leave_filter_user_type" class="form-control form-select">
                                        @foreach ($employeeTypeOptions as $typeKey => $typeLabel)
                                            <option value="{{ $typeKey }}"
                                                {{ (string) request('user_type') === (string) $typeKey ? 'selected' : '' }}>
                                                {{ $typeLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="leave_filter_leave_type">{{ __('Leave Type') }}</label>
                                <select name="leave_type" id="leave_filter_leave_type" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($leaveTypeOptions as $typeKey => $typeLabel)
                                        <option value="{{ $typeKey }}"
                                            {{ request('leave_type') === $typeKey ? 'selected' : '' }}>
                                            {{ $typeLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="leave_filter_status">{{ __('Status') }}</label>
                                <select name="status" id="leave_filter_status" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    @foreach ($statusOptions as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}"
                                            {{ request('status') === $statusKey ? 'selected' : '' }}>
                                            {{ __($statusLabel) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($showApplicantColumn)
                                <div class="col-6 col-md-3 leave-filter-select2-wrap">
                                    <label class="form-label" for="leave_filter_department">{{ __('หน่วยงาน') }}</label>
                                    {!! Form::select('department', $departmentOptions, request('department'), [
                                        'class' => 'form-control hidesearch',
                                        'id' => 'leave_filter_department',
                                    ]) !!}
                                </div>
                            @endif
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="leave_filter_date_from">{{ __('จากวันที่') }}</label>
                                <input type="date" name="date_from" id="leave_filter_date_from"
                                    value="{{ request('date_from') }}" class="form-control">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="leave_filter_date_to">{{ __('ถึงวันที่') }}</label>
                                <input type="date" name="date_to" id="leave_filter_date_to"
                                    value="{{ request('date_to') }}" class="form-control">
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('Search') }}
                                </button>
                            </div>
                            <div class="col-auto">
                                <a href="{{ $indexRoute }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-refresh"></i> {{ __('Clear') }}
                                </a>
                            </div>
                        </div>
                    </form>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($showApplicantColumn)
                                        <th>{{ __('พนักงาน') }}</th>
                                        <th>{{ __('Type') }}</th>
                                        @include('partials.sortable-th', ['col' => 'department', 'label' => __('หน่วยงาน')])
                                    @endif
                                    @include('partials.sortable-th', ['col' => 'leave_type', 'label' => __('Leave Type')])
                                    @if (!$isTodayLeave)
                                        @include('partials.sortable-th', ['col' => 'start_date', 'label' => __('Start Date')])
                                        @include('partials.sortable-th', ['col' => 'end_date', 'label' => __('End Date')])
                                    @endif
                                    <th>{{ __('Reason') }}</th>
                                    <th>{{ __('Attachment') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    @if (Gate::check('edit leave') || Gate::check('delete leave') || Gate::check('edit scheduling'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($leaves as $leave)
                                    <tr>
                                        @if ($showApplicantColumn)
                                            <td>{{ $leave->guards->name ?? '-' }}</td>
                                            <td><span class="badge bg-light text-dark">{{ $leaveService->formatEmployeeTypeLabel($leave->guards->type ?? '') }}</span></td>
                                            <td>{{ $leave->department ?? '-' }}</td>
                                        @endif

                                        <td>
                                            @php
                                                $ltType = (string) $leave->leave_type;
                                                $ltBadge = match ($ltType) {
                                                    'personal' => 'bg-primary',
                                                    'emergency_personal' => 'bg-warning text-dark',
                                                    'sick' => 'bg-danger',
                                                    'vacation', 'other' => 'bg-info',
                                                    default => 'bg-secondary',
                                                };
                                            @endphp
                                            @if ($ltType !== '')
                                                <span class="badge {{ $ltBadge }}">{{ \App\Support\LeaveTypeCatalog::label($ltType) }}</span>
                                            @elseif (!empty($leave->reason))
                                                <span class="text-muted" title="{{ $leave->reason }}">{{ Str::limit($leave->reason, 20) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                            @if (($leave->leave_unit ?? 'day') === 'hour')
                                                <span class="badge bg-secondary ms-1">{{ ($leave->hourly_hours ?? '') ? number_format((float) $leave->hourly_hours, 1) . ' ' . __('ชม.') : __('ชม.') }}</span>
                                            @elseif (!empty($leave->total_days))
                                                <small class="text-muted">({{ $leave->total_days }} {{ __('วัน') }})</small>
                                            @endif
                                        </td>

                                        @if (!$isTodayLeave)
                                            <td>{{ btDate($leave->start_date) ?: '-' }}</td>
                                            <td>{{ btDate($leave->end_date) ?: '-' }}</td>
                                        @endif

                                        <td>
                                            <span title="{{ $leave->reason }}">
                                                {{ Str::limit($leave->reason, 40) }}
                                            </span>
                                        </td>

                                        <td>
                                            @php
                                                $leaveSigUrl = null;
                                                foreach (['sign_applicant', 'sign_inspector_line', 'sign_approver_level1', 'sign_approver_level2', 'sign_approver_level3', 'sign_approver_level4'] as $sigCol) {
                                                    $p = $leave->{$sigCol} ?? null;
                                                    if ($p && \Illuminate\Support\Facades\Storage::disk('public')->exists($p)) {
                                                        $leaveSigUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($p);
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            <div class="d-flex flex-wrap gap-1">
                                                @if ($leave->attachment)
                                                    <a href="{{ asset('storage/upload/leave/' . $leave->attachment) }}"
                                                        target="_blank" class="btn btn-sm btn-outline-info" title="{{ __('Attachment') }}">
                                                        <i class="ti ti-paperclip"></i> {{ __('View') }}
                                                    </a>
                                                @endif
                                                @if ($leaveSigUrl)
                                                    <a href="{{ $leaveSigUrl }}"
                                                        target="_blank" class="btn btn-sm btn-outline-success" title="{{ __('ลายเซ็นในเอกสาร') }}">
                                                        <i class="ti ti-file-check"></i> {{ __('เซ็นแล้ว') }}
                                                    </a>
                                                @elseif ($leave->signed_attachment)
                                                    <a href="{{ asset('storage/upload/leave/' . $leave->signed_attachment) }}"
                                                        target="_blank" class="btn btn-sm btn-outline-success" title="{{ __('เอกสารที่เซ็นกลับ') }}">
                                                        <i class="ti ti-file-check"></i> {{ __('เซ็นแล้ว') }}
                                                    </a>
                                                @endif
                                                @if (!$leave->attachment && !$leave->signed_attachment && !$leaveSigUrl)
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </div>
                                        </td>

                                        <td>
                                            @foreach(json_decode($leave->review_log ?? '[]', true) as $review)
                                                <small class="d-block">{{ $review['stage'] }} #{{ $review['actor'] }} · {{ $review['at'] }}</small>
                                            @endforeach
                                            @if($leave->rejection_reason)<div>{{ $leave->rejection_reason }}</div>@endif
                                            @if($leave->status === 'Pending' && auth()->user()->can('leave approve'))
                                                <form method="post" action="{{ route('leave.decide', $leave->id) }}">@csrf
                                                    <input class="form-control" name="rejection_reason" maxlength="1000" placeholder="เหตุผลหากไม่อนุมัติ">
                                                    <button class="btn btn-sm btn-success" name="decision" value="approve">อนุมัติขั้นนี้</button>
                                                    <button class="btn btn-sm btn-danger" name="decision" value="reject">ไม่อนุมัติ</button>
                                                </form>
                                            @endif
                                            @if ($leave->status == 'Approve' || $leave->status == 'Approved')
                                                <span class="d-inline badge text-bg-success">{{ __($leave->status) }}</span>
                                            @elseif ($leave->status == 'Reject' || $leave->status == 'Rejected')
                                                <span class="d-inline badge text-bg-danger">{{ __($leave->status) }}</span>
                                            @elseif ($leave->status == 'Pending')
                                                <span class="d-inline badge text-bg-warning">{{ __($leave->status) }}</span>
                                            @else
                                                <span class="d-inline badge text-bg-secondary">{{ __($leave->status) }}</span>
                                            @endif
                                        </td>

                                        @if (Gate::check('edit leave') || Gate::check('delete leave') || Gate::check('edit scheduling'))
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center gap-1">
                                                    @if (Gate::check('edit scheduling') && in_array($leave->status, ['Approved', 'Approve']) && $leave->end_date >= \Carbon\Carbon::now()->toDateString() && !in_array(auth()->user()->type, ['security guard']) && app(\App\Services\LeaveApplicantService::class)->leaveRecordIsSecurityGuard($leave))
                                                        @if (!empty($leave->has_replacement))
                                                            <span class="badge bg-info" title="{{ __('มีคนแทนแล้ว') }}">{{ __('มีคนแทนแล้ว') }}</span>
                                                        @else
                                                            <button type="button" class="btn btn-sm btn-outline-primary btn-replace-leave"
                                                                data-leave-id="{{ $leave->id }}"
                                                                data-guard-name="{{ $leave->guards->name ?? '-' }}"
                                                                data-start-date="{{ $leave->start_date }}"
                                                                data-end-date="{{ $leave->end_date }}"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-original-title="{{ __('หาคนแทน') }}">
                                                                <i class="ti ti-user-plus w-4 h-4"></i>
                                                            </button>
                                                        @endif
                                                    @endif
                                                    {!! Form::open(['method' => 'DELETE', 'class' => 'js-void-form', 'route' => ['leave.destroy', encrypt($leave->id)]]) !!}
                                                    <a href="{{ route('leave.show', encrypt($leave->id)) }}"
                                                        class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('รายละเอียด') }}">
                                                        <i data-feather="eye" class="w-4 h-4"></i>
                                                    </a>
                                                    <a href="{{ route('leave.print', encrypt($leave->id)) }}" target="_blank"
                                                        class="btn btn-sm btn-outline-info" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('พิมพ์ใบลา') }}">
                                                        <i data-feather="printer" class="w-4 h-4"></i>
                                                    </a>
                                                    @if (Gate::check('edit leave'))
                                                        <a class="btn btn-sm btn-outline-success customModal"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}" href="#"
                                                            data-size="xl"
                                                            data-url="{{ route('leave.edit', encrypt($leave->id)) }}"
                                                            data-title="{{ __('Edit leave') }}">
                                                            <i data-feather="edit" class="w-4 h-4"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete leave'))
                                                        <a class="btn btn-sm btn-outline-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Delete') }}" href="#">
                                                            <i data-feather="trash-2" class="w-4 h-4"></i>
                                                        </a>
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
                    @include('partials.pagination', ['paginator' => $leaves])

                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('edit scheduling'))
    <div class="modal fade" id="replaceLeaveModal" tabindex="-1" aria-labelledby="replaceLeaveModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="replaceLeaveModalLabel">{{ __('หาคนแทน (การลา)') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-2" id="replaceLeaveModalInfo"></p>
                    <div class="mb-3">
                        <label class="form-label">{{ __('ช่วงวันที่') }}</label>
                        <p class="form-control-plaintext fw-bold" id="replaceLeaveDateRange"></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('เลือกรปภ.แทน') }}</label>
                        <select id="replaceLeaveGuardSelect" class="form-select">
                            <option value="">{{ __('กำลังโหลด...') }}</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmReplaceLeave" disabled>
                        <i class="ti ti-check me-1"></i>
                        {{ __('ยืนยันแทน') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection

@push('script-page')
    <script>
        (function() {
            function initLeaveFilterSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $department = $('#leave_filter_department');
                if (!$department.length) {
                    return;
                }
                if ($department.hasClass('select2-hidden-accessible')) {
                    $department.select2('destroy');
                }
                $department.select2({
                    width: '100%',
                    placeholder: @json(__('เลือกหน่วยงาน')),
                    allowClear: true,
                    dropdownParent: $department.closest('form'),
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLeaveFilterSelect2);
            } else {
                initLeaveFilterSelect2();
            }
        })();

        $(document).on("change", "#client", function(e) {
            var csrf = $("meta[name=csrf-token]").attr("content");
            var value = $(this).val();
            var action = $(this).data("url");
            $.ajax({
                type: "POST",
                url: "{{ route('client.location') }}",
                data: {
                    _token: csrf,
                    value: value,
                },
                success: function(response) {
                    var html = '';
                    $.each(response.location, function(i, v) {
                        html += '<option value="' + i + '">' + v + '</option>';
                    });
                    $('#location').html(html);
                    $('select').select2();
                },
            });
        });

        @if (Gate::check('edit scheduling'))
        (function() {
            var modal = document.getElementById('replaceLeaveModal');
            var selectEl = document.getElementById('replaceLeaveGuardSelect');
            var btnConfirm = document.getElementById('btnConfirmReplaceLeave');
            var infoEl = document.getElementById('replaceLeaveModalInfo');
            var dateRangeEl = document.getElementById('replaceLeaveDateRange');
            var currentLeaveId = null;

            document.querySelectorAll('.btn-replace-leave').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    currentLeaveId = this.dataset.leaveId;
                    infoEl.textContent = '{{ __('แทน') }}: ' + this.dataset.guardName;
                    dateRangeEl.textContent = this.dataset.startDate + ' - ' + this.dataset.endDate;
                    selectEl.innerHTML = '<option value="">{{ __('กำลังโหลด...') }}</option>';
                    selectEl.disabled = true;
                    btnConfirm.disabled = true;

                    fetch('{{ route("leave.available-replacement-guards") }}?leave_id=' + currentLeaveId, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.error) {
                            selectEl.innerHTML = '<option value="">' + (data.error || '{{ __("Error") }}') + '</option>';
                            return;
                        }
                        selectEl.innerHTML = '<option value="">{{ __("Select Guard") }}</option>';
                        (data.guards || []).forEach(function(g) {
                            var shiftPart = '';
                            if (g.shifts_in_leave_period && g.shifts_in_leave_period.length) {
                                shiftPart = ' — ' + g.shifts_in_leave_period.map(function(s) { return s.label; }).join('; ');
                            } else {
                                shiftPart = ' — ไม่มีงานที่มอบหมายในช่วงนี้';
                            }
                            var opt = document.createElement('option');
                            opt.value = g.id;
                            opt.textContent = (g.name || '-') + (g.phone_number ? ' (' + g.phone_number + ')' : '') + shiftPart;
                            opt.title = (g.shifts_in_leave_period && g.shifts_in_leave_period.length)
                                ? g.shifts_in_leave_period.map(function(s) { return s.label; }).join('\n')
                                : '';
                            selectEl.appendChild(opt);
                        });
                        selectEl.disabled = false;
                        btnConfirm.disabled = !selectEl.value;
                    })
                    .catch(function() {
                        selectEl.innerHTML = '<option value="">{{ __("Error loading guards") }}</option>';
                    });

                    new bootstrap.Modal(modal).show();
                });
            });

            if (selectEl) {
                selectEl.addEventListener('change', function() {
                    btnConfirm.disabled = !selectEl.value;
                });
            }

            if (btnConfirm) {
                btnConfirm.addEventListener('click', function() {
                    var newGuardId = selectEl.value;
                    if (!newGuardId || !currentLeaveId) return;
                    btnConfirm.disabled = true;

                    var formData = new FormData();
                    formData.append('_token', '{{ csrf_token() }}');
                    formData.append('leave_id', currentLeaveId);
                    formData.append('new_guard_id', newGuardId);

                    fetch('{{ route("leave.replace-for-leave") }}', {
                        method: 'POST',
                        body: formData,
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(r => r.json())
                    .then(function(data) {
                        if (data.success) {
                            bootstrap.Modal.getInstance(modal).hide();
                            if (typeof toastr !== 'undefined') {
                                toastr.success(data.message || '{{ __("Replaced successfully.") }}');
                            }
                            window.location.reload();
                        } else {
                            alert(data.error || '{{ __("Error") }}');
                            btnConfirm.disabled = false;
                        }
                    })
                    .catch(function() {
                        alert('{{ __("Error") }}');
                        btnConfirm.disabled = false;
                    });
                });
            }
        })();
        @endif
    </script>
@endpush
