@extends('layouts.app')

@section('page-title')
    {{ __('ใบตกลงอัตราค่าจ้าง') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('ใบตกลงอัตราค่าจ้าง') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.wage-rates.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1" for="wra_status">{{ __('สถานะ') }}</label>
                    <select name="status" id="wra_status" class="form-control basic-select">
                        <option value="">{{ __('ทั้งหมด') }}</option>
                        <option value="pre_contract_draft" {{ ($statusFilter ?? '') === 'pre_contract_draft' ? 'selected' : '' }}>{{ __('ร่างก่อนทำสัญญา') }}</option>
                        <option value="draft" {{ ($statusFilter ?? '') === 'draft' ? 'selected' : '' }}>{{ __('ร่าง') }}</option>
                        <option value="approved" {{ ($statusFilter ?? '') === 'approved' ? 'selected' : '' }}>{{ __('อนุมัติแล้ว') }}</option>
                        <option value="superseded" {{ ($statusFilter ?? '') === 'superseded' ? 'selected' : '' }}>{{ __('ถูกแทนที่') }}</option>
                        <option value="void" {{ ($statusFilter ?? '') === 'void' ? 'selected' : '' }}>{{ __('ยกเลิก') }}</option>
                    </select>
                </div>
                <div class="col-md-8 d-flex gap-2 justify-content-md-end flex-wrap">
                    <button type="submit" class="btn mkt-btn-navy">
                        <i class="ti ti-filter"></i>{{ __('Filter') }}
                    </button>
                    <a href="{{ route('marketing.wage-rates.create') }}" class="btn mkt-btn-primary">
                        <i class="ti ti-plus"></i>{{ __('สร้างใบตกลงอัตราค่าจ้าง') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mkt-card-title"><i class="ti ti-coin"></i>{{ __('รายการใบตกลงอัตราค่าจ้าง') }}</h5>
            <span class="mkt-badge mkt-badge-teal">{{ $agreements->count() }} {{ __('items') }}</span>
        </div>
        <div class="card-body">
            @if ($agreements->isEmpty())
                <div class="mkt-empty-state">
                    <div class="mkt-empty-icon"><i class="ti ti-file-dollar"></i></div>
                    <div class="mkt-empty-title">{{ __('ยังไม่มีข้อมูลใบตกลงอัตราค่าจ้าง') }}</div>
                    <div class="mkt-empty-desc">{{ __('สามารถจัดทำร่างใบตกลงอัตราค่าจ้างล่วงหน้าก่อนเซ็นสัญญาเพื่อส่งให้ผู้บริหารหรือฝ่ายการเงินอนุมัติ') }}</div>
                    <a href="{{ route('marketing.wage-rates.create') }}" class="btn btn-sm mkt-btn-primary">
                        <i class="ti ti-plus"></i>{{ __('สร้างใบตกลงอัตราค่าจ้าง') }}
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('เลขที่เอกสาร') }}</th>
                                <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                <th>{{ __('สัญญาอ้างอิง') }}</th>
                                <th class="text-end">{{ __('จำนวน (คน)') }}</th>
                                <th class="text-end">{{ __('อัตรา/คน/เดือน') }}</th>
                                <th class="text-end">{{ __('รวมต่อเดือน') }}</th>
                                <th>{{ __('สถานะ') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($agreements as $item)
                                <tr>
                                    <td><a href="{{ route('marketing.wage-rates.show', $item->id) }}">{{ $item->agreement_no }}</a></td>
                                    <td>
                                        {{ optional(optional($item->client)->users)->name ?? '-' }}
                                        @if ($item->clientLocation)
                                            <div class="small text-muted">{{ $item->clientLocation->site_name }}</div>
                                        @endif
                                    </td>
                                    <td>{{ optional($item->contract)->contract_no ?? '-' }}</td>
                                    <td class="text-end">{{ number_format($item->headcount) }}</td>
                                    <td class="text-end">{{ number_format((float) $item->monthly_rate_per_guard, 2) }}</td>
                                    <td class="text-end fw-semibold">{{ number_format((float) $item->total_monthly_amount, 2) }}</td>
                                    <td>
                                        @php
                                            $badge = match ($item->status) {
                                                'approved' => 'bg-light-success text-success',
                                                'void', 'superseded' => 'bg-light-danger text-danger',
                                                default => 'bg-light-warning text-warning',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }}">{{ __(\Illuminate\Support\Str::headline($item->status)) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('marketing.wage-rates.show', $item->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                        <a href="{{ route('marketing.wage-rates.print', $item->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                            <i class="ti ti-printer"></i>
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
