@extends('layouts.app')
@section('page-title')
    {{ __('เบิกเงินสำรองจ่าย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="#">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item active">{{ __('เบิกเงินสำรองจ่าย') }}</li>
    </ul>
@endsection

@section('content')
    @php
        $reserveMoneyShowBulk = Gate::check('approve reserve money') || Gate::check('manage reserve money');
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2 flex-wrap">
                        <div class="col-12 col-md">
                            <h5>{{ __('เบิกเงินสำรองจ่าย') }}</h5>
                        </div>
                        <div class="col-12 col-md-auto d-flex gap-2">
                            @if (Gate::check('create reserve money'))
                            <a class="btn btn-secondary" href="{{ route('reserve-money.create-general') }}">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('สำรองเบิกเงินทั่วไป') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('reserve-money.create-fuel') }}">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('สำรองเบิกเงินค่าน้ำมัน') }}
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ ($type ?? '') === '' ? 'active' : '' }}" href="{{ route('reserve-money.index') }}">
                                {{ __('ทั้งหมด') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ ($type ?? '') === 'general' ? 'active' : '' }}" href="{{ route('reserve-money.index', ['type' => 'general']) }}">
                                {{ __('สำรองเบิกเงินทั่วไป') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ ($type ?? '') === 'fuel' ? 'active' : '' }}" href="{{ route('reserve-money.index', ['type' => 'fuel']) }}">
                                {{ __('สำรองเบิกเงินค่าน้ำมัน') }}
                            </a>
                        </li>
                    </ul>
                    <form method="GET" action="{{ route('reserve-money.index') }}" class="mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-auto">
                                <label class="form-label" for="rm_filter_search">{{ __('ค้นหา') }}</label>
                                <input type="text" id="rm_filter_search" name="search" class="form-control"
                                    value="{{ request('search') }}" maxlength="120" autocomplete="off"
                                    placeholder="{{ __('ชื่อผู้ขอเบิก / บัญชีโอน / ชื่อบัญชี') }}">
                            </div>
                            <div class="col-auto">
                                <label class="form-label" for="rm_filter_status">{{ __('สถานะ') }}</label>
                                <select name="status" id="rm_filter_status" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('รออนุมัติ') }}</option>
                                    <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>{{ __('อนุมัติแล้ว') }}</option>
                                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>{{ __('ปฏิเสธแล้ว') }}</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('ตั้งแต่') }}</label>
                                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                            </div>
                            <div class="col-auto">
                                <label class="form-label">{{ __('ถึง') }}</label>
                                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                            </div>
                            @if ($type ?? '')
                                <input type="hidden" name="type" value="{{ $type }}">
                            @endif
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('ค้นหา') }}
                                </button>
                            </div>
                            <div class="col-auto">
                                <a class="btn btn-outline-success" href="{{ route('reserve-money.export-excel', request()->query()) }}" target="_blank" rel="noopener noreferrer">
                                    <i class="ti ti-file-export align-text-bottom"></i> {{ __('ส่งออก Excel') }}
                                </a>
                            </div>
                        </div>
                    </form>
                    @if ($reserveMoneyShowBulk)
                        <div class="mb-3 d-flex flex-wrap align-items-center gap-2">
                            <span class="text-muted small">{{ __('Reserve money bulk hint') }}</span>
                            <button type="button" id="reserve-money-bulk-approve-btn" class="btn btn-success btn-sm">
                                <i class="ti ti-check"></i> {{ __('Reserve money bulk approve selected') }}
                            </button>
                        </div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    @if ($reserveMoneyShowBulk)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="reserve-money-bulk-select-all" class="form-check-input"
                                                title="{{ __('Reserve money bulk select pending') }}"
                                                aria-label="{{ __('Reserve money bulk select pending') }}">
                                        </th>
                                    @endif
                                    @include('partials.sortable-th', ['col' => 'reserve_date', 'label' => __('วันที่')])
                                    @include('partials.sortable-th', ['col' => 'requester_name', 'label' => __('ชื่อผู้ขอเบิก')])
                                    @include('partials.sortable-th', ['col' => 'type', 'label' => __('ประเภท')])
                                    @include('partials.sortable-th', ['col' => 'status', 'label' => __('สถานะ')])
                                    <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                                    <th width="180">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    <tr>
                                        @if ($reserveMoneyShowBulk)
                                            <td class="text-center">
                                                @if ($record->isPending())
                                                    <input type="checkbox" class="form-check-input reserve-money-bulk-cb"
                                                        value="{{ encrypt($record->id) }}"
                                                        aria-label="{{ __('อนุมัติ') }}">
                                                @endif
                                            </td>
                                        @endif
                                        <td>{{ btDate($record->reserve_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $record->requesterDisplayName() }}</td>
                                        <td>{{ \App\Models\ReserveMoney::$typeLabels[$record->type] ?? $record->type }}</td>
                                        <td>
                                            @if ($record->isApproved())
                                            <span class="badge bg-success">{{ __('อนุมัติแล้ว') }}</span>
                                            @elseif ($record->isRejected())
                                            <span class="badge bg-danger" title="{{ $record->reject_reason }}">{{ __('ปฏิเสธแล้ว') }}</span>
                                            @else
                                            <span class="badge bg-warning text-dark">{{ __('รออนุมัติ') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ number_format($record->total_amount, 2) }}</td>
                                        <td>
                                            @if (Gate::check('show reserve money') || Gate::check('manage reserve money'))
                                            <a href="{{ route('reserve-money.show', encrypt($record->id)) }}" class="btn btn-sm btn-outline-info" data-bs-toggle="tooltip" title="{{ __('View') }}">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            @endif
                                            @if ($record->isPending() && (Gate::check('approve reserve money') || Gate::check('manage reserve money')))
                                            <form action="{{ route('reserve-money.approve', encrypt($record->id)) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการอนุมัติ?') }}')">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success" data-bs-toggle="tooltip" title="{{ __('อนุมัติ') }}">
                                                    <i class="ti ti-check"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('reserve-money.reject', encrypt($record->id)) }}" method="POST" class="d-inline"
                                                  onsubmit="var r = prompt('{{ __('เหตุผลการปฏิเสธ (บังคับ)') }}'); if (!r || !r.trim()) { alert('{{ __('กรุณาระบุเหตุผลการปฏิเสธ') }}'); return false; } this.querySelector('input[name=reason]').value = r.trim(); return true;">
                                                @csrf
                                                <input type="hidden" name="reason" value="">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="{{ __('ปฏิเสธ') }}">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            </form>
                                            @endif
                                            @if ($record->isPending() && Gate::check('edit reserve money'))
                                                <a href="{{ route('reserve-money.edit', encrypt($record->id)) }}" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="{{ __('Edit') }}">
                                                    <i class="ti ti-edit"></i>
                                                </a>
                                            @endif
                                            @if (Gate::check('delete reserve money'))
                                                <form action="{{ route('reserve-money.destroy', encrypt($record->id)) }}" method="POST" class="d-inline js-void-form" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="{{ __('Delete') }}">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $reserveMoneyShowBulk ? 7 : 6 }}" class="text-center text-muted py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-center mt-3">
                        {{ $records->withQueryString()->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function () {
            function initReserveMoneyBulkSelectAll() {
                var master = document.getElementById('reserve-money-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function () {
                    return document.querySelectorAll('input.reserve-money-bulk-cb');
                };
                master.addEventListener('change', function () {
                    boxes().forEach(function (cb) {
                        cb.checked = master.checked;
                    });
                });
                boxes().forEach(function (cb) {
                    cb.addEventListener('change', function () {
                        var list = boxes();
                        var allChecked = list.length > 0;
                        list.forEach(function (b) {
                            if (!b.checked) {
                                allChecked = false;
                            }
                        });
                        master.checked = allChecked;
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReserveMoneyBulkSelectAll);
            } else {
                initReserveMoneyBulkSelectAll();
            }
        })();

        $('#reserve-money-bulk-approve-btn').on('click', function(e) {
            e.preventDefault();
            var ids = [];
            $('.reserve-money-bulk-cb:checked').each(function() {
                ids.push($(this).val());
            });
            if (ids.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: '{{ __('Warning') }}',
                    text: '{{ __('Reserve money bulk none selected') }}'
                });
                return;
            }

            Swal.fire({
                title: '{{ __('Are you sure?') }}',
                text: '{{ __('Reserve money bulk approve confirm') }}',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{ __('Yes, approve it!') }}',
                cancelButtonText: '{{ __('Cancel') }}'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('reserve-money.bulk-approve') }}",
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            ids: ids
                        },
                        success: function(response) {
                            if (response.status == 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '{{ __('Success') }}',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                setTimeout(function() {
                                    window.location.reload();
                                }, 2000);
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '{{ __('Error') }}',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            var msg = '{{ __('Something went wrong') }}';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                icon: 'error',
                                title: '{{ __('Error') }}',
                                text: msg
                            });
                        }
                    });
                }
            });
        });
    </script>
@endpush
