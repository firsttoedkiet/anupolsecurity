@extends('layouts.app')

@section('page-title')
    {{ __('ติดตามลูกค้าเป้าหมาย') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('แดชบอร์ด') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('ติดตามลูกค้าเป้าหมาย') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="row g-3 mb-3">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-navy">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ลูกค้าเป้าหมายทั้งหมด') }}</div>
                        <div class="mkt-stat-value">{{ number_format($totalLeads) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-users"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-teal">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('กำลังติดตาม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($openCount) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-briefcase"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-green">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ปิดการขายสำเร็จ') }}</div>
                        <div class="mkt-stat-value">{{ number_format($wonCount) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-circle-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-danger">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ปิดการขายไม่สำเร็จ') }}</div>
                        <div class="mkt-stat-value">{{ number_format($lostCount) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-circle-x"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-sky">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('อัตราปิดการขาย') }}</div>
                        <div class="mkt-stat-value">{{ number_format($winRate, 1) }}<span class="mkt-stat-unit">%</span></div>
                        <div class="mkt-stat-sub">{{ __('สำเร็จเทียบกับปิดแล้วทั้งหมด') }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-chart-pie"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-amber">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ดีลค้างติดตาม') }} (&gt;{{ $staleDays }} {{ __('วัน') }})</div>
                        <div class="mkt-stat-value">{{ number_format($staleCount) }}</div>
                        <div class="mkt-stat-sub">{{ __('ไม่ได้ติดต่อเกิน') }} {{ $staleDays }} {{ __('วัน') }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-clock"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.pipeline.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1" for="pipeline_status">{{ __('สถานะการติดตาม') }}</label>
                    <select name="status" id="pipeline_status" class="form-control basic-select">
                        <option value="">{{ __('ทุกสถานะ') }}</option>
                        @foreach ($statusOptions as $key => $label)
                            <option value="{{ $key }}" {{ $statusFilter === $key ? 'selected' : '' }}>
                                {{ __($label) }} ({{ $statusCounts[$key] ?? 0 }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1" for="pipeline_channel">{{ __('ช่องทางรับลูกค้า') }}</label>
                    <select name="lead_channel" id="pipeline_channel" class="form-control basic-select">
                        <option value="">{{ __('ทุกช่องทาง') }}</option>
                        @foreach ($channelOptions as $key => $label)
                            <option value="{{ $key }}" {{ $channelFilter === $key ? 'selected' : '' }}>
                                {{ __($label) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1" for="pipeline_search">{{ __('ค้นหา') }}</label>
                    <input type="text" name="search" id="pipeline_search" class="form-control"
                        value="{{ $search }}" placeholder="{{ __('ชื่อบริษัท, ผู้ติดต่อ, เบอร์โทร, หัวข้อ') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn mkt-btn-navy w-100">
                        <i class="ti ti-filter"></i>{{ __('กรอง') }}
                    </button>
                    <a href="{{ route('marketing.pipeline.index') }}" class="btn mkt-btn-ghost">
                        {{ __('ล้าง') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mkt-card-title"><i class="ti ti-layout-kanban"></i>{{ __('รายการติดตามลูกค้าเป้าหมาย') }}</h5>
            <a href="{{ route('website-quote-request.create') }}" class="btn btn-sm mkt-btn-primary">
                <i class="ti ti-plus"></i>{{ __('เพิ่มลูกค้าเป้าหมาย') }}
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('บริษัท / ผู้ติดต่อ') }}</th>
                            <th>{{ __('หัวข้อ') }}</th>
                            <th>{{ __('ช่องทาง') }}</th>
                            <th>{{ __('สถานะการติดตาม') }}</th>
                            <th>{{ __('สถานะวางบิล') }}</th>
                            <th>{{ __('วันนัดติดตาม') }}</th>
                            <th>{{ __('ผู้รับผิดชอบ') }}</th>
                            <th class="text-end">{{ __('จัดการ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leads as $lead)
                            @php
                                $billing = $billingByLeadId[$lead->id] ?? ['label' => __('ยังไม่เชื่อมบิล'), 'badge' => 'secondary', 'invoice_count' => 0, 'receipt_count' => 0];
                                $statusVal = $lead->status ?? 'new';
                                $statusBadge = match ($statusVal) {
                                    'won' => 'success',
                                    'lost' => 'danger',
                                    'negotiating' => 'warning',
                                    'quoted' => 'info',
                                    'contacted' => 'primary',
                                    default => 'secondary',
                                };
                            @endphp
                            <tr>
                                <td>{{ $lead->id }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $lead->company_name }}</div>
                                    <div class="text-muted small">{{ $lead->name }} · {{ $lead->phone }}</div>
                                </td>
                                <td>{{ $lead->subject }}</td>
                                <td>
                                    <span class="badge bg-light-secondary text-dark">
                                        {{ __($channelOptions[$lead->lead_channel ?? 'website'] ?? ($lead->lead_channel ?? 'website')) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $statusBadge }}">
                                        {{ __($statusOptions[$statusVal] ?? $statusVal) }}
                                    </span>
                                    @if (!empty($lead->deal_stage))
                                        <div class="text-muted small">{{ __($stageOptions[$lead->deal_stage] ?? (\App\Models\WebsiteQuoteRequest::DEAL_STAGES[$lead->deal_stage] ?? $lead->deal_stage)) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $billing['badge'] }}">
                                        {{ __($billing['label']) }}
                                    </span>
                                    @if (($billing['invoice_count'] ?? 0) > 0 || ($billing['receipt_count'] ?? 0) > 0)
                                        <div class="text-muted small">
                                            {{ __('ใบวางบิล') }}: {{ $billing['invoice_count'] }} / {{ __('ใบเสร็จ') }}: {{ $billing['receipt_count'] }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($lead->follow_up_date)
                                        {{ $lead->follow_up_date->format('d/m/Y') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $lead->assignedUser?->name ?? '-' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('marketing.pipeline.show', $lead->id) }}" class="btn btn-sm btn-primary">
                                        <i class="ti ti-eye me-1"></i>{{ __('ดูรายละเอียด') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
