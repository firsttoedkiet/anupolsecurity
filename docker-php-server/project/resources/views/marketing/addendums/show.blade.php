@extends('layouts.app')

@section('page-title')
    {{ __('บันทึกแนบท้ายสัญญา') }} — {{ $addendum->addendum_no }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.addendums.index') }}">{{ __('บันทึกแนบท้ายสัญญา') }}</a></li>
    <li class="breadcrumb-item active">{{ $addendum->addendum_no }}</li>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">{{ $addendum->addendum_no }}</h5>
                <span class="badge bg-light-primary text-primary mt-1">{{ __(\Illuminate\Support\Str::headline($addendum->status)) }}</span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @if ($addendum->isDraft())
                    <form method="POST" action="{{ route('marketing.addendums.approve', $addendum->id) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="ti ti-check me-1"></i>{{ __('อนุมัติ') }}
                        </button>
                    </form>
                @endif
                @if (!in_array($addendum->status, ['void', 'superseded'], true))
                    <form method="POST" action="{{ route('marketing.revisions.revise', ['contract_addendum', $addendum->id]) }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="reason" value="{{ __('แก้ไขบันทึกแนบท้ายสัญญา') }}">
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="ti ti-copy me-1"></i>{{ __('สร้างฉบับแก้ไข') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('marketing.revisions.void', ['contract_addendum', $addendum->id]) }}" class="d-inline" onsubmit="return confirm(@json(__('ยืนยันการยกเลิกบันทึกแนบท้ายนี้?')));">
                        @csrf
                        <input type="hidden" name="reason" value="{{ __('ยกเลิกบันทึกแนบท้ายสัญญา') }}">
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="ti ti-ban me-1"></i>{{ __('ยกเลิกเอกสาร') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><strong>{{ __('สัญญาอ้างอิง') }}:</strong> {{ optional($addendum->contract)->contract_no ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('วันที่มีผล') }}:</strong> {{ optional($addendum->effective_date)->format('d/m/Y') }}</div>
                <div class="col-md-4"><strong>{{ __('ใบวางบิลที่เชื่อม') }}:</strong> {{ optional($addendum->invoiceNew)->invoice_prefix_id ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('กำลังพลเดิม -> ใหม่') }}:</strong> {{ $addendum->old_headcount }} &rarr; {{ $addendum->new_headcount }} ({{ $addendum->headcount_delta >= 0 ? '+' . $addendum->headcount_delta : $addendum->headcount_delta }})</div>
                <div class="col-md-4"><strong>{{ __('ส่วนต่าง/เดือน') }}:</strong> {{ number_format((float) $addendum->monthly_rate_delta, 2) }} {{ __('บาท') }}</div>
                <div class="col-md-4"><strong>{{ __('ยอดรวมต่อเดือนใหม่') }}:</strong> <span class="text-primary fw-bold">{{ number_format((float) $addendum->new_monthly_total, 2) }} {{ __('บาท') }}</span></div>
                <div class="col-12"><strong>{{ __('เหตุผล') }}:</strong> {{ $addendum->reason ?? '-' }}</div>
            </div>
        </div>
    </div>

    @if ($addendum->isApproved())
        <div class="card mb-3">
            <div class="card-header">
                <h6 class="mb-0">{{ __('นำไปปรับยอดวางบิลรอบถัดไป (สร้าง/อัปเดตใบวางบิลที่ยังรอดำเนินการเท่านั้น)') }}</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('marketing.addendums.apply-to-billing', $addendum->id) }}" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="billing_mode">{{ __('โหมดการคำนวณ') }}</label>
                        <select name="mode" id="billing_mode" class="form-control basic-select">
                            <option value="full_next_month" {{ $defaultMode === 'full_next_month' ? 'selected' : '' }}>
                                {{ __('Full amount from next month') }} — {{ number_format($fullMonthCalc['adjustment_amount'], 2) }} {{ __('บาท') }}
                            </option>
                            <option value="pro_rate" {{ $defaultMode === 'pro_rate' ? 'selected' : '' }}>
                                {{ __('Pro-rated by days') }} ({{ $proRateCalc['active_days'] }}/{{ $proRateCalc['days_in_month'] }} {{ __('วัน') }}) — {{ number_format($proRateCalc['adjustment_amount'], 2) }} {{ __('บาท') }}
                            </option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-file-invoice me-1"></i>{{ __('นำไปปรับในใบวางบิลร่าง') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">{{ __('ประวัติการแก้ไข / ยกเลิก') }}</h6>
        </div>
        <div class="card-body">
            @if ($revisions->isEmpty())
                <p class="text-muted mb-0">{{ __('ยังไม่มีประวัติการแก้ไขหรือยกเลิก') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>{{ __('Revision No.') }}</th>
                                <th>{{ __('การดำเนินการ') }}</th>
                                <th>{{ __('เหตุผล') }}</th>
                                <th>{{ __('วันที่') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($revisions as $rev)
                                <tr>
                                    <td>#{{ $rev->revision_no }}</td>
                                    <td><span class="badge bg-light-secondary text-dark">{{ __(\Illuminate\Support\Str::headline($rev->action)) }}</span></td>
                                    <td>{{ $rev->reason ?? '-' }}</td>
                                    <td>{{ $rev->acted_at ?? $rev->created_at }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
