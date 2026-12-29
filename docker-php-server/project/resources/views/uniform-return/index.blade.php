@extends('layouts.app')
@section('page-title')
    {{ __('รับคืนชุดมือสอง (WH-05)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รับคืนชุดมือสอง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ __('รายการรับคืนชุดมือสอง') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                    @if ($canRequest)
                        <a href="{{ route('uniform-return.request') }}" class="btn btn-outline-secondary btn-sm text-nowrap">{{ __('ขอขายคืนชุดของฉัน') }}</a>
                    @endif
                    @if (Auth::user()?->can('manage stock'))
                        <a href="{{ route('uniform-return.create') }}" class="btn btn-secondary btn-sm text-nowrap">
                            <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('บันทึกรับคืนชุด') }}
                        </a>
                    @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('วันที่รับคืน') }}</th>
                                    <th>{{ __('พนักงาน') }}</th>
                                    <th>{{ __('รายการชุด') }}</th>
                                    <th class="text-center">{{ __('จำนวน') }}</th>
                                    <th class="text-end">{{ __('เงินคืน') }}</th>
                                    <th class="text-end">{{ __('ราคาขายมือสอง') }}</th>
                                    <th>{{ __('สถานะขั้นตอน') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($returns as $ret)
                                    @php
                                        $approvalStatus = $ret->approval_status ?? 'pending';
                                        $empAgreed = $ret->employee_agreed;
                                        $intakeStatus = $ret->warehouse_intake_status ?? 'pending_intake';
                                        $financeStatus = $ret->finance_review_status ?? 'pending';
                                        $approvalBadge = match ($approvalStatus) {
                                            'approved' => ['success', __('อนุมัติแล้ว')],
                                            'sent_back' => ['warning text-dark', __('ส่งกลับแก้ไข')],
                                            'rejected' => ['danger', __('ไม่อนุมัติ')],
                                            'cancelled' => ['secondary', __('ยกเลิก')],
                                            'requested' => ['info text-dark', __('รอคลังตรวจสภาพ')],
                                            default => ['warning text-dark', __('รออนุมัติ')],
                                        };
                                    @endphp
                                    <tr>
                                        <td><span class="fw-semibold">{{ $ret->return_no }}</span></td>
                                        <td>{{ btDate($ret->returned_at, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $ret->guardUser?->name ?? '-' }}</td>
                                        <td>{{ $ret->stockItem?->name ?? '-' }}</td>
                                        <td class="text-center wh-num">{{ $ret->quantity }}</td>
                                        <td class="text-end wh-num">
                                            {{ number_format((float) $ret->refund_amount, 2) }}
                                            @if ($ret->refund_rate !== null)
                                                <div class="small text-muted">({{ number_format((float) $ret->refund_rate * 100, 0) }}%)</div>
                                            @endif
                                        </td>
                                        <td class="text-end wh-num">{{ number_format((float) $ret->resale_price, 2) }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if ($approvalStatus !== 'requested' && ($ret->condition_status ?? 'usable') === 'usable')
                                                    @if ($empAgreed === true)
                                                        <span class="badge bg-info text-dark">{{ __('พนักงานตกลง') }}</span>
                                                    @elseif ($empAgreed === false)
                                                        <span class="badge bg-secondary">{{ __('พนักงานไม่ตกลง') }}</span>
                                                    @else
                                                        <span class="badge bg-light text-dark border">{{ __('รอพนักงานตกลง') }}</span>
                                                    @endif
                                                @endif

                                                <span class="badge bg-{{ $approvalBadge[0] }}">{{ $approvalBadge[1] }}</span>
                                                @if ($ret->item_return_status)
                                                    <span class="badge bg-info text-dark">{{ __($ret->stageLabel()) }}</span>
                                                @endif

                                                @if ($approvalStatus === 'approved' || in_array($intakeStatus, ['received', 'discrepancy', 'returned_to_employee'], true))
                                                    @if ($intakeStatus === 'received')
                                                        <span class="badge bg-primary">{{ __('รับเข้าสต็อกมือสองแล้ว') }}</span>
                                                    @elseif ($intakeStatus === 'discrepancy')
                                                        <span class="badge bg-danger">{{ __('ตรวจนับไม่ตรง') }}</span>
                                                    @elseif ($intakeStatus === 'returned_to_employee' && !$ret->item_return_status)
                                                        <span class="badge bg-secondary">{{ __('คืนชุดให้พนักงาน') }}</span>
                                                    @elseif (!$ret->item_return_status)
                                                        <span class="badge bg-light text-dark border">{{ __('รอรับเข้าสต็อกมือสอง') }}</span>
                                                    @endif
                                                @endif

                                                @if ($approvalStatus === 'approved' || $ret->accounting_status === 'settled')
                                                    @if ($financeStatus === 'paid')
                                                        <span class="badge bg-success">{{ __('จ่ายเงินแล้ว') }}</span>
                                                    @elseif ($ret->credit_applied_to_payroll)
                                                        <span class="badge bg-warning text-dark">{{ __('เคยหักกลบ รอการเงินตรวจ') }}</span>
                                                    @elseif ($financeStatus === 'payment_pending')
                                                        <span class="badge bg-info text-dark">{{ __(\App\Models\UniformReturn::$financeReviewStatuses['payment_pending']) }}</span>
                                                    @elseif ($financeStatus === 'failed')
                                                        <span class="badge bg-danger">{{ __(\App\Models\UniformReturn::$financeReviewStatuses['failed']) }}</span>
                                                    @elseif ($financeStatus === 'fix_required')
                                                        <span class="badge bg-danger">{{ __('แจ้งแก้ไขข้อมูล') }}</span>
                                                    @elseif ($ret->accounting_status === 'settled')
                                                        <span class="badge bg-success">{{ __(\App\Models\UniformReturn::$accountingStatuses[$ret->accounting_status] ?? $ret->accounting_status) }}</span>
                                                    @elseif ($intakeStatus === 'received')
                                                        <span class="badge bg-secondary">{{ __('รอการเงินตรวจสอบ') }}</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <a href="{{ route('uniform-return.show', $ret->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}">
                                                <i data-feather="eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">{{ __('ยังไม่มีรายการรับคืนชุดมือสอง') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $returns->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
