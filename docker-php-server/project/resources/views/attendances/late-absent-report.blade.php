@extends('layouts.app')
@section('page-title')
    {{ __('Late / Absent Report') }} - {{ dateFormat($today) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('attendance.index') }}">{{ __('Attendance') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Late / Absent Report') }} ({{ dateFormat($today) }})</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Late / Absent Report') }}</h5>
                            <p class="text-muted mb-0">{{ __('เช็คยอดมาสาย / ขาดงาน') }} ({{ dateFormat($today) }})</p>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('attendance.late-absent-report.export-excel', array_filter(['date' => request('date', $today), 'client' => request('client'), 'duty_time' => request('duty_time')])) }}"
                                class="btn btn-outline-success" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            @if (\Auth::user()->can('show attendance missing checkin'))
                                <a class="btn btn-outline-primary" href="{{ route('attendance.missing-checkin', ['date' => $today]) }}">
                                    <i class="ti ti-clock-off align-text-bottom"></i>
                                    {{ __('Missing Check-in') }}
                                </a>
                            @endif
                            <a class="btn btn-secondary" href="{{ route('attendance.index') }}">
                                <i class="ti ti-arrow-left align-text-bottom"></i>
                                {{ __('Back to Attendance') }}
                            </a>
                        </div>
                    </div>
                </div>
                @if (! empty($holidayName))
                    <div class="alert alert-info py-2 mb-0">
                        <i class="ti ti-calendar-off align-text-bottom"></i>
                        {{ __('วันหยุด:') }} {{ $holidayName }} — {{ __('รายชื่อข้างล่างตัดคนที่ไม่ต้องเข้างานวันนี้แล้ว (หน้างานปิด/ออฟฟิศหยุด)') }}
                    </div>
                @endif
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'attendance.late-absent-report', 'method' => 'get', 'class' => 'mb-4']) }}
                    @if (request('tab'))
                        <input type="hidden" name="tab" value="{{ request('tab') }}">
                    @endif
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Date') }}</label>
                            {{ Form::date('date', $today, ['class' => 'form-control']) }}
                        </div>
                        @if ($clients->isNotEmpty())
                        <div class="col-md-2">
                            <label class="form-label">{{ __('Client') }}</label>
                            <select name="client" id="late_absent_filter_client" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($clients as $c)
                                    <option value="{{ $c->id }}" {{ request('client') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        @if ($dutyTimes->isNotEmpty())
                        <div class="col-md-2">
                            <label class="form-label">{{ __('กะ') }}</label>
                            <select name="duty_time" id="late_absent_filter_duty_time" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($dutyTimes as $dt)
                                    <option value="{{ $dt->id }}" {{ request('duty_time') == $dt->id ? 'selected' : '' }}>{{ $dt->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('Filter') }}
                            </button>
                            <a href="{{ route('attendance.late-absent-report') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ request('tab', 'late') === 'late' ? 'active' : '' }}" href="{{ route('attendance.late-absent-report', array_filter(['date' => $today, 'client' => request('client'), 'duty_time' => request('duty_time'), 'tab' => 'late'])) }}">
                                <i class="ti ti-clock-exclamation me-1"></i>
                                {{ __('เช็คยอดมาสาย') }}
                                <span class="badge bg-warning ms-1">{{ $lateList->count() }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('tab') === 'late-checkin' ? 'active' : '' }}" href="{{ route('attendance.late-absent-report', array_filter(['date' => $today, 'client' => request('client'), 'duty_time' => request('duty_time'), 'tab' => 'late-checkin'])) }}">
                                <i class="ti ti-clock-check me-1"></i>
                                {{ __('เช็คอินแล้วแต่มาสาย') }}
                                <span class="badge bg-info ms-1">{{ $lateCheckInList->count() }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('tab') === 'early-checkout' ? 'active' : '' }}" href="{{ route('attendance.late-absent-report', array_filter(['date' => $today, 'client' => request('client'), 'duty_time' => request('duty_time'), 'tab' => 'early-checkout'])) }}">
                                <i class="ti ti-door-exit me-1"></i>
                                {{ __('เช็คอินแล้วแต่ออกก่อนเวลา') }}
                                <span class="badge bg-warning text-dark ms-1">{{ $earlyCheckoutList->count() }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('tab') === 'absent' ? 'active' : '' }}" href="{{ route('attendance.late-absent-report', array_filter(['date' => $today, 'client' => request('client'), 'duty_time' => request('duty_time'), 'tab' => 'absent'])) }}">
                                <i class="ti ti-user-off me-1"></i>
                                {{ __('เช็คยอดขาดงาน') }}
                                <span class="badge bg-danger ms-1">{{ $absentList->count() }}</span>
                            </a>
                        </li>
                    </ul>

                    @if (request('tab', 'late') === 'late')
                        @if ($lateList->isEmpty())
                            <div class="alert alert-success mb-0">
                                <i class="ti ti-check-circle me-2"></i>
                                {{ __('ไม่มีรปภ.ที่ยังไม่เช็คอินและอยู่ในช่วงมาสายในวันนี้') }}
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                        <tr>
                                            <th>{{ __('วันที่') }}</th>
                                            <th>{{ __('กะ') }}</th>
                                            <th>{{ __('Guard Name') }}</th>
                                            <th>{{ __('Phone') }}</th>
                                            <th>{{ __('Client') }}</th>
                                            <th>{{ __('Location') }}</th>
                                            <th>{{ __('Duty / Shift') }}</th>
                                            <th>{{ __('เวลาเข้างาน') }}</th>
                                            <th>{{ __('สถานะ') }}</th>
                                            <th>{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($lateList as $row)
                                            <tr>
                                                <td>{{ dateFormat($today) }}</td>
                                                <td>
                                                    <span class="badge bg-secondary">{{ $row->shift_label ?? '-' }}</span>
                                                    @if (!empty($row->is_replacement))
                                                        <span class="badge bg-info ms-1">{{ __('มอบหมายแทน') }}</span>
                                                    @endif
                                                    @if (!empty($row->is_replaced_display))
                                                        <span class="badge bg-secondary ms-1">{{ __('มีคนแทนแล้ว') }}</span>
                                                    @elseif (empty($row->is_replacement))
                                                        <span class="badge bg-warning text-dark ms-1">{{ __('ยังไม่มีคนแทน') }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ $row->guard_name ?? '-' }}</td>
                                                <td>
                                                    @if (!empty($row->guard_phone))
                                                        <a href="tel:{{ $row->guard_phone }}">{{ $row->guard_phone }}</a>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>{{ $row->client_name ?? '-' }}</td>
                                                <td>{{ $row->site_name ?? $row->location_name ?? '-' }}</td>
                                                <td>{{ $row->duty_name ?? '-' }}</td>
                                                <td>{{ $row->from_time ? \Carbon\Carbon::parse($row->from_time)->format('H:i') : '-' }}</td>
                                                <td class="text-warning">{{ __('ยังไม่เช็คอิน') }}</td>
                                                <td>
                                                    @if (!empty($row->guard_phone))
                                                        <a class="btn btn-sm btn-outline-secondary" href="tel:{{ $row->guard_phone }}" title="{{ __('Call') }}">
                                                            <i class="ti ti-phone"></i>
                                                        </a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @elseif (request('tab') === 'late-checkin')
                        @if ($lateCheckInList->isEmpty())
                            <div class="alert alert-success mb-0">
                                <i class="ti ti-check-circle me-2"></i>
                                {{ __('ไม่มีรปภ.ที่เช็คอินแล้วและมีค่าปรับมาสายในวันนี้') }}
                            </div>
                        @else
                            @include('attendances.partials.late-absent-checked-in-fines-table', ['rows' => $lateCheckInList, 'today' => $today])
                        @endif
                    @elseif (request('tab') === 'early-checkout')
                        @if ($earlyCheckoutList->isEmpty())
                            <div class="alert alert-success mb-0">
                                <i class="ti ti-check-circle me-2"></i>
                                {{ __('ไม่มีรปภ.ที่เช็คอินแล้วแต่ออกก่อนเวลาในวันนี้') }}
                            </div>
                        @else
                            @include('attendances.partials.late-absent-checked-in-fines-table', ['rows' => $earlyCheckoutList, 'today' => $today])
                        @endif
                    @else
                        @if ($absentList->isEmpty())
                            <div class="alert alert-success mb-0">
                                <i class="ti ti-check-circle me-2"></i>
                                {{ __('ไม่มีรปภ.ที่ยังไม่เช็คอินและถือว่าขาดงานในวันนี้') }}
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered">
                                    <thead>
                                        <tr>
                                            <th>{{ __('กะ') }}</th>
                                            <th>{{ __('Guard Name') }}</th>
                                            <th>{{ __('Phone') }}</th>
                                            <th>{{ __('Client') }}</th>
                                            <th>{{ __('Location') }}</th>
                                            <th>{{ __('Duty / Shift') }}</th>
                                            <th>{{ __('Scheduled Time') }}</th>
                                            <th>{{ __('สถานะ') }}</th>
                                            <th>{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($absentList as $row)
                                            <tr>
                                                <td>
                                                    <span class="badge bg-secondary">{{ $row->shift_label ?? '-' }}</span>
                                                    @if (!empty($row->is_replacement))
                                                        <span class="badge bg-info ms-1">{{ __('มอบหมายแทน') }}</span>
                                                    @endif
                                                    @if (!empty($row->is_replaced_display))
                                                        <span class="badge bg-secondary ms-1">{{ __('มีคนแทนแล้ว') }}</span>
                                                    @elseif (empty($row->is_replacement))
                                                        <span class="badge bg-warning text-dark ms-1">{{ __('ยังไม่มีคนแทน') }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ $row->guard_name ?? '-' }}</td>
                                                <td>
                                                    @if (!empty($row->guard_phone))
                                                        <a href="tel:{{ $row->guard_phone }}">{{ $row->guard_phone }}</a>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>{{ $row->client_name ?? '-' }}</td>
                                                <td>{{ $row->site_name ?? $row->location_name ?? '-' }}</td>
                                                <td>{{ $row->duty_name ?? '-' }}</td>
                                                <td>
                                                    {{ $row->from_time ? \Carbon\Carbon::parse($row->from_time)->format('H:i') : '-' }}
                                                    -
                                                    {{ $row->to_time ? \Carbon\Carbon::parse($row->to_time)->format('H:i') : '-' }}
                                                </td>
                                                <td class="text-danger">{{ __('ยังไม่เช็คอิน') }}</td>
                                                <td>
                                                    @if (\Auth::user()->can('edit scheduling') && empty($row->is_replaced_display))
                                                        <button type="button" class="btn btn-sm btn-primary btn-replace-guard"
                                                            data-scheduling-id="{{ $row->scheduling_id }}"
                                                            data-date="{{ $today }}"
                                                            data-start-date="{{ $row->scheduling_start_date ?? $today }}"
                                                            data-end-date="{{ $row->scheduling_end_date ?? $today }}"
                                                            data-guard-name="{{ $row->guard_name ?? '-' }}"
                                                            data-client-location="{{ ($row->client_name ?? '') . ' - ' . ($row->site_name ?? $row->location_name ?? '-') }}"
                                                            title="{{ __('หาคนแทน') }}">
                                                            <i class="ti ti-user-plus"></i>
                                                            {{ __('หาคนแทน') }}
                                                        </button>
                                                    @endif
                                                    @if (!empty($row->guard_phone))
                                                        <a class="btn btn-sm btn-outline-secondary" href="tel:{{ $row->guard_phone }}" title="{{ __('Call') }}">
                                                            <i class="ti ti-phone"></i>
                                                        </a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (\Auth::user()->can('edit scheduling'))
    <div class="modal fade" id="replaceGuardModal" tabindex="-1" aria-labelledby="replaceGuardModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="replaceGuardModalLabel">{{ __('หาคนแทน') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-2" id="replaceModalInfo"></p>
                    <div class="mb-3">
                        <label class="form-label">{{ __('ช่วงวันที่มอบหมายแทน') }}</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="date" id="replaceStartDate" class="form-control" placeholder="{{ __('Start Date') }}">
                            </div>
                            <div class="col-6">
                                <input type="date" id="replaceEndDate" class="form-control" placeholder="{{ __('End Date') }}">
                            </div>
                        </div>
                        <small class="text-muted" id="replaceDateRangeHint"></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('เลือกรปภ.แทน') }}</label>
                        <select id="replaceGuardSelect" class="form-select">
                            <option value="">{{ __('กำลังโหลด...') }}</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmReplace" disabled>
                        <i class="ti ti-check me-1"></i>
                        {{ __('ยืนยันแทน') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
    (function() {
        const modal = document.getElementById('replaceGuardModal');
        const selectEl = document.getElementById('replaceGuardSelect');
        const btnConfirm = document.getElementById('btnConfirmReplace');
        const infoEl = document.getElementById('replaceModalInfo');
        const startDateEl = document.getElementById('replaceStartDate');
        const endDateEl = document.getElementById('replaceEndDate');
        const hintEl = document.getElementById('replaceDateRangeHint');
        let currentSchedulingId = null;
        let currentDate = null;
        let currentStartDate = null;
        let currentEndDate = null;

        function updateConfirmBtn() {
            const guardSelected = !!selectEl.value;
            const startVal = startDateEl.value;
            const endVal = endDateEl.value;
            const datesValid = startVal && endVal && startVal <= endVal;
            btnConfirm.disabled = !guardSelected || !datesValid;
        }

        document.querySelectorAll('.btn-replace-guard').forEach(function(btn) {
            btn.addEventListener('click', function() {
                currentSchedulingId = this.dataset.schedulingId;
                currentDate = this.dataset.date;
                currentStartDate = this.dataset.startDate;
                currentEndDate = this.dataset.endDate;
                infoEl.textContent = '{{ __('แทน') }}: ' + this.dataset.guardName + ' | ' + this.dataset.clientLocation;
                startDateEl.value = currentDate;
                endDateEl.value = currentDate;
                startDateEl.min = currentStartDate;
                startDateEl.max = currentEndDate;
                endDateEl.min = currentStartDate;
                endDateEl.max = currentEndDate;
                hintEl.textContent = '{{ __('ช่วงที่ตั้งค่าต้องอยู่ระหว่าง') }} ' + currentStartDate + ' - ' + currentEndDate;
                selectEl.innerHTML = '<option value="">{{ __('กำลังโหลด...') }}</option>';
                selectEl.disabled = true;
                btnConfirm.disabled = true;

                fetch('{{ route("attendance.available-replacement-guards") }}?scheduling_id=' + currentSchedulingId + '&date=' + currentDate, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        selectEl.innerHTML = '<option value="">' + (data.error || '{{ __("Error") }}') + '</option>';
                        return;
                    }
                    selectEl.innerHTML = '<option value="">{{ __("Select Guard") }}</option>';
                    (data.guards || []).forEach(g => {
                        var shiftPart = '';
                        if (g.shifts_on_date && g.shifts_on_date.length) {
                            shiftPart = ' — ' + g.shifts_on_date.map(function(s) { return s.label; }).join('; ');
                        } else {
                            shiftPart = ' — ไม่มีงานอื่นในวันนี้';
                        }
                        var opt = document.createElement('option');
                        opt.value = g.id;
                        opt.textContent = (g.name || '-') + (g.phone_number ? ' (' + g.phone_number + ')' : '') + shiftPart;
                        opt.title = (g.shifts_on_date && g.shifts_on_date.length)
                            ? g.shifts_on_date.map(function(s) { return s.label; }).join('\n')
                            : '';
                        selectEl.appendChild(opt);
                    });
                    selectEl.disabled = false;
                    updateConfirmBtn();
                })
                .catch(() => {
                    selectEl.innerHTML = '<option value="">{{ __("Error loading guards") }}</option>';
                });

                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
            });
        });

        selectEl.addEventListener('change', updateConfirmBtn);
        startDateEl.addEventListener('change', updateConfirmBtn);
        endDateEl.addEventListener('change', updateConfirmBtn);

        btnConfirm.addEventListener('click', function() {
            const newGuardId = selectEl.value;
            const repStart = startDateEl.value;
            const repEnd = endDateEl.value;
            if (!newGuardId || !currentSchedulingId || !repStart || !repEnd || repStart > repEnd) return;
            btnConfirm.disabled = true;

            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('scheduling_id', currentSchedulingId);
            formData.append('new_guard_id', newGuardId);
            formData.append('date', currentDate);
            formData.append('replacement_start_date', repStart);
            formData.append('replacement_end_date', repEnd);

            fetch('{{ route("attendance.replace-absent-guard") }}', {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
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
            .catch(() => {
                alert('{{ __("Error") }}');
                btnConfirm.disabled = false;
            });
        });
    })();
    </script>
    @endpush
    @endif

    @if ($clients->isNotEmpty() || $dutyTimes->isNotEmpty())
    @push('script-page')
    <script>
        (function () {
            function initLateAbsentFilterSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $client = $('#late_absent_filter_client');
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
                var $duty = $('#late_absent_filter_duty_time');
                if ($duty.length) {
                    if ($duty.hasClass('select2-hidden-accessible')) {
                        $duty.select2('destroy');
                    }
                    $duty.select2({
                        width: '100%',
                        placeholder: @json(__('All')),
                        allowClear: true,
                        dropdownParent: $duty.closest('form'),
                    });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLateAbsentFilterSelect2);
            } else {
                initLateAbsentFilterSelect2();
            }
        })();
    </script>
    @endpush
    @endif
@endsection
