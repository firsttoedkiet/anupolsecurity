@extends('layouts.app')

@section('page-title')
    {{ __('บันทึกแนบท้ายสัญญา') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('บันทึกแนบท้ายสัญญา') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.addendums.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1" for="add_status">{{ __('สถานะ') }}</label>
                    <select name="status" id="add_status" class="form-control basic-select">
                        <option value="">{{ __('ทั้งหมด') }}</option>
                        <option value="draft" {{ ($statusFilter ?? '') === 'draft' ? 'selected' : '' }}>{{ __('ร่าง') }}</option>
                        <option value="approved" {{ ($statusFilter ?? '') === 'approved' ? 'selected' : '' }}>{{ __('อนุมัติแล้ว') }}</option>
                        <option value="applied_to_billing" {{ ($statusFilter ?? '') === 'applied_to_billing' ? 'selected' : '' }}>{{ __('นำไปวางบิลแล้ว') }}</option>
                        <option value="superseded" {{ ($statusFilter ?? '') === 'superseded' ? 'selected' : '' }}>{{ __('ถูกแทนที่') }}</option>
                        <option value="void" {{ ($statusFilter ?? '') === 'void' ? 'selected' : '' }}>{{ __('ยกเลิก') }}</option>
                    </select>
                </div>
                <div class="col-md-8 d-flex gap-2 justify-content-md-end flex-wrap">
                    <button type="submit" class="btn mkt-btn-navy">
                        <i class="ti ti-filter"></i>{{ __('Filter') }}
                    </button>
                    <a href="{{ route('marketing.addendums.create') }}" class="btn mkt-btn-primary">
                        <i class="ti ti-plus"></i>{{ __('สร้างบันทึกแนบท้าย') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mkt-card-title"><i class="ti ti-file-plus"></i>{{ __('รายการบันทึกแนบท้ายสัญญา') }}</h5>
            <span class="mkt-badge mkt-badge-teal">{{ $addendums->count() }} {{ __('items') }}</span>
        </div>
        <div class="card-body">
            @if ($addendums->isEmpty())
                <div class="mkt-empty-state">
                    <div class="mkt-empty-icon"><i class="ti ti-file-diff"></i></div>
                    <div class="mkt-empty-title">{{ __('ยังไม่มีข้อมูลบันทึกแนบท้ายสัญญา') }}</div>
                    <div class="mkt-empty-desc">{{ __('สร้างบันทึกแนบท้ายเมื่อมีการเพิ่มหรือลดจำนวน รปภ. ระหว่างปี เพื่อปรับยอดวางบิลเดือนถัดไปอัตโนมัติ') }}</div>
                    <a href="{{ route('marketing.addendums.create') }}" class="btn btn-sm mkt-btn-primary">
                        <i class="ti ti-plus"></i>{{ __('สร้างบันทึกแนบท้าย') }}
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('เลขที่แนบท้าย') }}</th>
                                <th>{{ __('เลขที่สัญญา') }}</th>
                                <th>{{ __('วันที่มีผล') }}</th>
                                <th class="text-end">{{ __('เปลี่ยนแปลงกำลังพล') }}</th>
                                <th class="text-end">{{ __('ส่วนต่าง/เดือน') }}</th>
                                <th>{{ __('ใบวางบิลที่เชื่อม') }}</th>
                                <th>{{ __('สถานะ') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($addendums as $item)
                                <tr>
                                    <td><a href="{{ route('marketing.addendums.show', $item->id) }}">{{ $item->addendum_no }}</a></td>
                                    <td>{{ optional($item->contract)->contract_no ?? '-' }}</td>
                                    <td>{{ optional($item->effective_date)->format('d/m/Y') }}</td>
                                    <td class="text-end">{{ $item->headcount_delta >= 0 ? '+' . $item->headcount_delta : $item->headcount_delta }}</td>
                                    <td class="text-end">{{ number_format((float) $item->monthly_rate_delta, 2) }}</td>
                                    <td>{{ optional($item->invoiceNew)->invoice_prefix_id ?? '-' }}</td>
                                    <td>
                                        @php
                                            $badge = match ($item->status) {
                                                'applied_to_billing' => 'bg-light-success text-success',
                                                'approved' => 'bg-light-info text-info',
                                                'void', 'superseded' => 'bg-light-danger text-danger',
                                                default => 'bg-light-warning text-warning',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }}">{{ __(\Illuminate\Support\Str::headline($item->status)) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('marketing.addendums.show', $item->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
