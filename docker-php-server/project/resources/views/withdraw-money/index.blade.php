@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@section('page-title')
    {{ __('เบิกเงิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('เบิกเงิน') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $wmShowBulk = Gate::check('approve withdraw money');
        $wmHasAction = Gate::check('manage withdraw money') || Gate::check('approve withdraw money')
            || Gate::check('manage reserve money') || Gate::check('approve reserve money')
            || Gate::check('show reserve money') || Gate::check('edit reserve money') || Gate::check('delete reserve money');
        $wmIsGuard = in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'], true);
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2 flex-wrap">
                        <div class="col-12 col-md">
                            <h5>{{ __('รายการเบิกเงิน') }}</h5>
                        </div>
                        <div class="col-12 col-md-auto d-flex gap-2">
                        @if (Gate::check('manage withdraw money') && !in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                            <a class="btn btn-outline-secondary" href="{{ route('withdraw-money.report') }}">
                                <i class="ti ti-file-report align-text-bottom"></i>
                                {{ __('ออกรายงาน') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('withdraw-money.report.signatures') }}">
                                <i class="ti ti-file-text align-text-bottom"></i>
                                {{ __('เอกสารที่แนบแล้ว') }}
                            </a>
                        @endif
                        @if (Gate::check('create withdraw money'))
                            <a class="btn btn-secondary" href="{{ route('withdraw-money.create') }}">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('เบิกเงิน') }} / {{ __('เบิกเงินสด') }}
                            </a>
                        @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ route('withdraw-money.index') }}" class="mb-3 js-wm-index-filter-form">
                        <div class="row g-2 align-items-end">
                            @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                            <div class="col-auto">
                                <label class="form-label" for="wm_filter_guard_id">{{ __('พนักงาน') }}</label>
                                {!! Form::select('guard_id', $guards, request('guard_id'), ['class' => 'form-control form-select', 'id' => 'wm_filter_guard_id']) !!}
                            </div>
                            @endif
                            <div class="col-auto">
                                <label class="form-label" for="wm_filter_withdrawal_type">{{ __('ประเภทการเบิก') }}</label>
                                <select name="withdrawal_type" id="wm_filter_withdrawal_type" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    <option value="normal" {{ request('withdrawal_type') == 'normal' ? 'selected' : '' }}>{{ __('เบิกเงิน') }}</option>
                                    <option value="cash" {{ request('withdrawal_type') == 'cash' ? 'selected' : '' }}>{{ __('เบิกเงินสด') }}</option>
                                    <option value="non_security_guard" {{ request('withdrawal_type') == 'non_security_guard' ? 'selected' : '' }}>{{ __('เบิกเงิน ยกเว้น security guard') }}</option>
                                    <option value="rent_withdraw" {{ request('withdrawal_type') == 'rent_withdraw' ? 'selected' : '' }}>{{ __('เบิกค่าห้องเช่า') }}</option>
                                    <option value="fuel_withdraw" {{ request('withdrawal_type') == 'fuel_withdraw' ? 'selected' : '' }}>{{ __('เบิกค่าน้ำมัน') }}</option>
                                    <option value="reserve_general" {{ request('withdrawal_type') == 'reserve_general' ? 'selected' : '' }}>{{ __('สำรองเบิกเงินทั่วไป') }}</option>
                                    <option value="reserve_fuel" {{ request('withdrawal_type') == 'reserve_fuel' ? 'selected' : '' }}>{{ __('สำรองเบิกเงินค่าน้ำมัน') }}</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="form-label" for="wm_filter_status">{{ __('สถานะ') }}</label>
                                <select name="status" id="wm_filter_status" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>{{ __('รออนุมัติ') }}</option>
                                    <option value="Approved" {{ request('status') == 'Approved' ? 'selected' : '' }}>{{ __('อนุมัติแล้ว') }}</option>
                                    <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>{{ __('ไม่อนุมัติ') }}</option>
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
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('ค้นหา') }}
                                </button>
                            </div>
                            <div class="col-auto">
                                <a class="btn btn-outline-success" href="{{ route('withdraw-money.export-excel', request()->query()) }}" target="_blank" rel="noopener noreferrer">
                                    <i class="ti ti-file-export align-text-bottom"></i> {{ __('ส่งออก Excel') }}
                                </a>
                            </div>
                        </div>
                    </form>
                    @if ($wmShowBulk)
                        <form id="wm-bulk-status-form" action="{{ route('withdraw-money.bulk-update-status') }}" method="POST" class="mb-3 d-flex flex-wrap align-items-center gap-2">
                            @csrf
                            <span class="text-muted small">{{ __('Withdraw money bulk hint') }}</span>
                            <button type="submit" name="status" value="Approved" class="btn btn-success btn-sm">
                                <i class="ti ti-check"></i> {{ __('Withdraw money bulk approve selected') }}
                            </button>
                            <button type="submit" name="status" value="Rejected" class="btn btn-outline-danger btn-sm" onclick="return confirm(@json(__('Withdraw money bulk reject confirm')));">
                                <i class="ti ti-x"></i> {{ __('Withdraw money bulk reject selected') }}
                            </button>
                        </form>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($wmShowBulk)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="wm-bulk-select-all" class="form-check-input" title="{{ __('Withdraw money bulk select pending') }}" aria-label="{{ __('Withdraw money bulk select pending') }}">
                                        </th>
                                    @endif
                                    <th>{{ __('วันที่เบิก') }}</th>
                                    @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                                    <th>{{ __('พนักงาน') }}</th>
                                    @endif
                                    <th>{{ __('ชื่อหน่วยงาน') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    @if (Gate::check('manage withdraw money') || Gate::check('approve withdraw money'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($indexRows as $row)
                                    <tr>
                                        @if ($wmShowBulk)
                                            <td class="text-center">
                                                @if ($row->isWithdraw() && $row->isPending())
                                                    <input type="checkbox" form="wm-bulk-status-form" name="ids[]" value="{{ encrypt($row->id) }}" class="form-check-input wm-bulk-cb" aria-label="{{ __('รออนุมัติ') }}">
                                                @endif
                                            </td>
                                        @endif
                                        <td>{{ dateFormatThaiBuddhist($row->date) }}</td>
                                        @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                                        <td>{{ $row->employeeName ?: '-' }}</td>
                                        @endif
                                        <td>{{ $row->clientName ?: '-' }}</td>
                                        <td>
                                            @if ($row->isReserve())
                                                @if ($row->typeKey === 'reserve_fuel')
                                                    <span class="badge text-bg-info">{{ __('สำรองเบิกเงินค่าน้ำมัน') }}</span>
                                                @else
                                                    <span class="badge text-bg-info">{{ __('สำรองเบิกเงินทั่วไป') }}</span>
                                                @endif
                                            @elseif ($row->withdrawalType === 'cash')
                                                <span class="badge text-bg-warning">{{ __('เบิกเงินสด') }}</span>
                                            @elseif ($row->withdrawalType === 'non_security_guard')
                                                <span class="badge text-bg-dark">{{ __('พนักงานออฟฟิต (2,000/ครั้ง · จันทร์)') }}</span>
                                            @elseif ($row->withdrawalType === 'rent_withdraw')
                                                <span class="badge text-bg-secondary">{{ __('เบิกค่าห้องเช่า') }}</span>
                                            @elseif ($row->withdrawalType === 'mts_salary')
                                                <span class="badge text-bg-secondary">{{ __('เงินเบิกเงินเดือน มทส.') }}</span>
                                            @elseif ($row->withdrawalType === 'fuel_withdraw')
                                                <span class="badge text-bg-secondary">{{ __('เบิกค่าน้ำมัน') }}</span>
                                            @elseif ($row->tier == 'new')
                                                <span class="badge text-bg-info">{{ __('พนักงานใหม่ · สูงสุด 200/วัน') }}</span>
                                            @elseif ($row->tier == 'under_2_months')
                                                <span class="badge text-bg-primary">{{ __('ยังไม่ถึง 2 เดือน · จ–พฤ') }}</span>
                                            @elseif ($row->tier == 'over_2_months')
                                                <span class="badge text-bg-success">{{ __('2 เดือนขึ้นไป · วัน 7/22') }}</span>
                                            @else
                                                <span class="badge text-bg-secondary">{{ __('เบิกเงิน') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row->amount)) }}</td>
                                        <td>
                                            @if ($row->status == 'Pending')
                                                <span class="badge text-bg-warning">{{ __('รออนุมัติ') }}</span>
                                            @elseif ($row->status == 'Approved')
                                                <span class="badge text-bg-success">{{ __('อนุมัติแล้ว') }}</span>
                                            @else
                                                <span class="badge text-bg-danger">{{ __('ไม่อนุมัติ') }}</span>
                                            @endif
                                        </td>
                                        @if (Gate::check('manage withdraw money') || Gate::check('approve withdraw money') || Gate::check('manage reserve money') || Gate::check('approve reserve money'))
                                            <td>
                                                @if ($row->isReserve())
                                                    @if ($row->isPending() && Gate::check('approve reserve money'))
                                                        <form action="{{ route('reserve-money.approve', encrypt($row->id)) }}" method="POST" class="d-inline" onsubmit="return confirm(@json(__('ยืนยันการอนุมัติ?')));">
                                                            @csrf
                                                            <button type="submit" class="avtar avtar-xs btn-link-success text-success" data-bs-toggle="tooltip" title="{{ __('อนุมัติ') }}">
                                                                <i data-feather="check"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if (Gate::check('show reserve money') || Gate::check('manage reserve money'))
                                                        <a class="avtar avtar-xs btn-link-info text-info" href="{{ route('reserve-money.show', encrypt($row->id)) }}" data-bs-toggle="tooltip" title="{{ __('ดูรายละเอียด') }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                    @endif
                                                    @if ($row->isPending() && Gate::check('edit reserve money'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" href="{{ route('reserve-money.edit', encrypt($row->id)) }}" data-bs-toggle="tooltip" title="{{ __('Edit') }}">
                                                            <i data-feather="edit"></i>
                                                        </a>
                                                    @endif
                                                    @if (Gate::check('delete reserve money'))
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['reserve-money.destroy', encrypt($row->id)], 'class' => 'd-inline js-void-form']) !!}
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" href="#" data-bs-toggle="tooltip" title="{{ __('ลบ') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                        {!! Form::close() !!}
                                                    @endif
                                                @else
                                                    @if (Gate::check('approve withdraw money'))
                                                        @if ($row->isPending())
                                                            <form action="{{ route('withdraw-money.update-status', encrypt($row->id)) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="Approved">
                                                                <button type="submit" class="avtar avtar-xs btn-link-success text-success" data-bs-toggle="tooltip" title="{{ __('อนุมัติ') }}">
                                                                    <i data-feather="check"></i>
                                                                </button>
                                                            </form>
                                                            <form action="{{ route('withdraw-money.update-status', encrypt($row->id)) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="Rejected">
                                                                <button type="submit" class="avtar avtar-xs btn-link-danger text-danger" data-bs-toggle="tooltip" title="{{ __('ไม่อนุมัติ') }}">
                                                                    <i data-feather="x"></i>
                                                                </button>
                                                            </form>
                                                        @elseif ($row->status === 'Approved')
                                                            <form action="{{ route('withdraw-money.update-status', encrypt($row->id)) }}" method="POST" class="d-inline" onsubmit="return confirm(@json(__('เปลี่ยนเป็นไม่อนุมัติ? ปรับค่าใช้จ่ายตามวันเบิก')));">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="Rejected">
                                                                <button type="submit" class="avtar avtar-xs btn-link-warning text-warning" data-bs-toggle="tooltip" title="{{ __('เปลี่ยนเป็นไม่อนุมัติ') }}">
                                                                    <i data-feather="rotate-ccw"></i>
                                                                </button>
                                                            </form>
                                                        @elseif ($row->status === 'Rejected')
                                                            <form action="{{ route('withdraw-money.update-status', encrypt($row->id)) }}" method="POST" class="d-inline" onsubmit="return confirm(@json(__('เปลี่ยนเป็นอนุมัติ? บันทึกค่าใช้จ่ายตามวันเบิก')));">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="status" value="Approved">
                                                                <button type="submit" class="avtar avtar-xs btn-link-success text-success" data-bs-toggle="tooltip" title="{{ __('เปลี่ยนเป็นอนุมัติ') }}">
                                                                    <i data-feather="rotate-ccw"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endif
                                                    @if (Gate::check('manage withdraw money'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary" href="{{ route('withdraw-money.edit', encrypt($row->id)) }}" data-bs-toggle="tooltip" title="{{ __('แก้ไขข้อมูล') }}">
                                                            <i data-feather="edit-2"></i>
                                                        </a>
                                                        <a class="avtar avtar-xs btn-link-info text-info" href="{{ route('withdraw-money.show', encrypt($row->id)) }}" data-bs-toggle="tooltip" title="{{ __('ดูรายละเอียด') }}">
                                                            <i data-feather="eye"></i>
                                                        </a>
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['withdraw-money.destroy', encrypt($row->id)], 'class' => 'd-inline js-void-form']) !!}
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" href="#" data-bs-toggle="tooltip" title="{{ __('ลบ') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </a>
                                                        {!! Form::close() !!}
                                                    @endif
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        @php
                                            $colCount = 5;
                                            if (! $wmIsGuard) {
                                                $colCount++;
                                            }
                                            if ($wmHasAction) {
                                                $colCount++;
                                            }
                                            if ($wmShowBulk) {
                                                $colCount++;
                                            }
                                        @endphp
                                        <td colspan="{{ $colCount }}" class="text-center text-muted">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @php
                                $wmLabelColspan = $wmIsGuard ? 3 : 4;
                            @endphp
                            <tfoot>
                                <tr class="table-light">
                                    @if ($wmShowBulk)
                                        <th></th>
                                    @endif
                                    <th scope="row" colspan="{{ $wmLabelColspan }}" class="text-end">{{ __('Total withdrawal amount') }}</th>
                                    <th class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($withdrawalsTotalAmount)) }}</th>
                                    <th></th>
                                    @if ($wmHasAction)
                                        <th></th>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $indexRows])

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function () {
            function initWithdrawMoneyIndexFilterSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $form = $('form.js-wm-index-filter-form').first();
                if (!$form.length) {
                    return;
                }

                function bind($sel, placeholder) {
                    if (!$sel.length) {
                        return;
                    }
                    if ($sel.hasClass('select2-hidden-accessible')) {
                        $sel.select2('destroy');
                    }
                    $sel.select2({
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: true,
                        dropdownParent: $form,
                    });
                }

                bind($('#wm_filter_guard_id'), @json(__('Select Guard')));
                bind($('#wm_filter_withdrawal_type'), @json(__('ทั้งหมด')));
                bind($('#wm_filter_status'), @json(__('ทั้งหมด')));
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initWithdrawMoneyIndexFilterSelect2);
            } else {
                initWithdrawMoneyIndexFilterSelect2();
            }

            function initWithdrawMoneyBulkSelectAll() {
                var master = document.getElementById('wm-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function () {
                    return document.querySelectorAll('input.wm-bulk-cb');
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
                document.addEventListener('DOMContentLoaded', initWithdrawMoneyBulkSelectAll);
            } else {
                initWithdrawMoneyBulkSelectAll();
            }
        })();
    </script>
@endpush
