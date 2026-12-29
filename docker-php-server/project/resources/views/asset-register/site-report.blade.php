@extends('layouts.app')
@section('page-title')
    {{ __('รายงานทรัพย์สินแยกตามหน้างาน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('unit-asset-register.index') }}">{{ __('ทะเบียนทรัพย์สินหน่วยงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายงานรายหน้างาน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('unit-asset-register.site-report') }}" class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">{{ __('กรองตามไซต์งาน') }}</label>
                            <select name="client_location_id" class="form-select basic-select">
                                <option value="">{{ __('ทุกไซต์งาน') }}</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ (int) ($locationId ?? 0) === (int) $loc->id ? 'selected' : '' }}>
                                        {{ $loc->mainSiteOptionLabel() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-secondary text-nowrap">{{ __('กรองข้อมูล') }}</button>
                            <a href="{{ route('unit-asset-register.site-report') }}" class="btn btn-light text-nowrap">{{ __('ล้างตัวกรอง') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('สรุปทรัพย์สินประจำหน้างาน') }}</h5>
                </div>
                <div class="card-body pt-0">
                    @forelse ($groupedByLocation as $locId => $group)
                        @php
                            $firstLoc = $group->first()->clientLocation;
                            $label = $firstLoc ? $firstLoc->mainSiteShortLabel() : __('ยังไม่ผูกไซต์งาน');
                        @endphp
                        <div class="wh-section-bar">
                            <h6 class="mb-0 text-primary fw-semibold">{{ $label }}</h6>
                            <span class="badge bg-light text-dark border wh-num">{{ $group->count() }} {{ __('ทะเบียน') }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('ชื่อหน่วยงาน') }}</th>
                                        <th>{{ __('บริษัท') }}</th>
                                        <th>{{ __('วันที่ตรวจล่าสุด') }}</th>
                                        <th class="text-end">{{ __('จำนวนรายการ') }}</th>
                                        <th>{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group as $reg)
                                        <tr>
                                            <td>{{ $reg->unit_name }}</td>
                                            <td>{{ $reg->company_name ?? '-' }}</td>
                                            <td>{{ $reg->check_date?->format('Y-m-d') ?? '-' }}</td>
                                            <td class="text-end">{{ $reg->lines->count() }}</td>
                                            <td>
                                                @if (config('warehouse.asset_transfer_enabled'))
                                                <a href="{{ route('unit-asset-register.transfer-form', $reg->id) }}" class="btn btn-sm btn-outline-primary">{{ __('ย้าย/ถอน') }}</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @empty
                        <p class="text-muted text-center py-4 mb-0">{{ __('ไม่พบข้อมูลทะเบียนทรัพย์สิน') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ประวัติการย้าย / ถอนล่าสุด') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('หน่วยงาน') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th>{{ __('จากไซต์') }}</th>
                                    <th>{{ __('ไปไซต์') }}</th>
                                    <th>{{ __('ผู้ทำรายการ') }}</th>
                                    <th>{{ __('เหตุผล') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentTransfers as $t)
                                    <tr>
                                        <td>{{ $t->transfer_date?->format('Y-m-d') }}</td>
                                        <td>{{ $t->register?->unit_name ?? '-' }}</td>
                                        <td>{{ __(\App\Models\AssetTransfer::$types[$t->transfer_type] ?? $t->transfer_type) }}</td>
                                        <td>{{ $t->fromLocation ? $t->fromLocation->mainSiteShortLabel() : '-' }}</td>
                                        <td>{{ $t->toLocation ? $t->toLocation->mainSiteShortLabel() : '-' }}</td>
                                        <td>{{ $t->transferredByUser?->name ?? '-' }}</td>
                                        <td>{{ $t->reason ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">{{ __('ยังไม่มีประวัติการเคลื่อนย้าย') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
