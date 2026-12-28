@extends('layouts.app')

@section('page-title')
    {{ __('ใบตกลงอัตราค่าจ้าง') }} — {{ $agreement->agreement_no }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.wage-rates.index') }}">{{ __('ใบตกลงอัตราค่าจ้าง') }}</a></li>
    <li class="breadcrumb-item active">{{ $agreement->agreement_no }}</li>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">{{ $agreement->agreement_no }}</h5>
                <span class="badge bg-light-primary text-primary mt-1">{{ __(\Illuminate\Support\Str::headline($agreement->status)) }}</span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('marketing.wage-rates.print', $agreement->id) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                    <i class="ti ti-printer me-1"></i>{{ __('พิมพ์เอกสาร PDF') }}
                </a>
                @if ($agreement->isDraft())
                    <form method="POST" action="{{ route('marketing.wage-rates.approve', $agreement->id) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="ti ti-check me-1"></i>{{ __('อนุมัติ') }}
                        </button>
                    </form>
                @endif
                @if (!in_array($agreement->status, ['void', 'superseded'], true))
                    <form method="POST" action="{{ route('marketing.revisions.revise', ['wage_rate_agreement', $agreement->id]) }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="reason" value="{{ __('แก้ไขรายละเอียดอัตราค่าจ้าง') }}">
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="ti ti-copy me-1"></i>{{ __('สร้างฉบับแก้ไข') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('marketing.revisions.void', ['wage_rate_agreement', $agreement->id]) }}" class="d-inline" onsubmit="return confirm(@json(__('ยืนยันการยกเลิกเอกสารนี้?')));">
                        @csrf
                        <input type="hidden" name="reason" value="{{ __('ยกเลิกใบตกลงอัตราค่าจ้าง') }}">
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="ti ti-ban me-1"></i>{{ __('ยกเลิกเอกสาร') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><strong>{{ __('ลูกค้า') }}:</strong> {{ optional(optional($agreement->client)->users)->name ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('หน่วยงาน') }}:</strong> {{ optional($agreement->clientLocation)->site_name ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('สัญญา') }}:</strong> {{ optional($agreement->contract)->contract_no ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('ใบเสนอราคา') }}:</strong> {{ optional($agreement->quotation)->quotation_prefix_id ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('จำนวนกำลังพล') }}:</strong> {{ number_format($agreement->headcount) }} {{ __('คน') }}</div>
                <div class="col-md-4"><strong>{{ __('ผลัดงาน') }}:</strong> {{ $agreement->shift_info ?? '-' }}</div>
                <div class="col-md-4"><strong>{{ __('อัตรา/คน/เดือน') }}:</strong> {{ number_format((float) $agreement->monthly_rate_per_guard, 2) }} {{ __('บาท') }}</div>
                <div class="col-md-4"><strong>{{ __('ยอดรวม/เดือน') }}:</strong> <span class="text-primary fw-bold">{{ number_format((float) $agreement->total_monthly_amount, 2) }} {{ __('บาท') }}</span></div>
                <div class="col-md-4"><strong>{{ __('วันที่มีผล') }}:</strong> {{ optional($agreement->effective_date)->format('d/m/Y') ?? '-' }}</div>
                <div class="col-12"><strong>{{ __('หมายเหตุ') }}:</strong> {{ $agreement->notes ?? '-' }}</div>
            </div>
        </div>
    </div>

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
