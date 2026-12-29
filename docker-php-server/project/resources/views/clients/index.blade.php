@extends('layouts.app')
@php
    $profile = asset(Storage::url('upload/profile/'));
    $contractStatusLabels = [
        'Pending' => __('รอดำเนินการ'),
        'Runing' => __('กำลังดำเนินการ'),
        'Running' => __('กำลังดำเนินการ'),
        'Completed' => __('สิ้นสุดสัญญา'),
    ];
    $canManageClient = $canManageClient ?? Gate::check('manage client');
    $canManageLeads = $canManageLeads ?? Gate::check('manage website quote request');
    $activeTab = $activeTab ?? ($canManageClient && $canManageLeads ? 'all' : ($canManageClient ? 'current' : 'leads'));
@endphp
@section('page-title')
    {{ __('ข้อมูลลูกค้า') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('ข้อมูลลูกค้า') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <style>
        .client-avatar-box {
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
            flex-shrink: 0;
        }
        .client-initials-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e0ecff 0%, #c7dcff 100%);
            color: #1e40af;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.02em;
            user-select: none;
        }
        .client-initials-avatar.lead-avatar {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        .cmk-customer-tabs {
            border-bottom: 2px solid #e2e8f0;
            gap: 0.25rem;
        }
        .cmk-customer-tabs .nav-link {
            border: 0;
            border-bottom: 3px solid transparent;
            color: #64748b;
            font-weight: 600;
            padding: 0.75rem 1.25rem;
            margin-bottom: -2px;
            border-radius: 0;
            transition: color 0.15s ease, border-color 0.15s ease;
        }
        .cmk-customer-tabs .nav-link:hover {
            color: #0f172a;
        }
        .cmk-customer-tabs .nav-link.active {
            color: #0f3d63;
            border-bottom-color: #0f3d63;
            background: transparent;
        }
        .cmk-tab-count {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.1rem 0.5rem;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            margin-left: 0.35rem;
        }
        .cmk-customer-tabs .nav-link.active .cmk-tab-count {
            background: #e0f2fe;
            color: #0369a1;
        }
    </style>

    <div class="mkt-page">
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>{{ __('Import failed') }}:</strong> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>{{ __('Import failed') }}:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card mkt-card mb-3">
            <div class="card-header pb-0 border-bottom-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h5 class="mkt-card-title mb-1">
                            <i class="ti ti-address-book"></i>{{ __('ข้อมูลลูกค้า') }}
                        </h5>
                        <div class="text-muted small">{{ __('จัดการข้อมูลลูกค้าปัจจุบันและติดตามลูกค้าเป้าหมายในหน้าเดียว') }}</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        @if ($canManageLeads && \Illuminate\Support\Facades\Route::has('website-quote-request.create'))
                            <a class="btn btn-outline-primary" href="{{ route('website-quote-request.create') }}">
                                <i class="ti ti-user-search align-text-bottom me-1"></i>{{ __('เพิ่มลูกค้าเป้าหมาย') }}
                            </a>
                        @endif
                        @if ($canManageClient && Gate::check('create client'))
                            <a class="btn mkt-btn-primary" href="{{ route('client.create') }}" data-title="{{ __('Create Client') }}">
                                <i class="ti ti-circle-plus align-text-bottom me-1"></i>{{ __('เพิ่มลูกค้า') }}
                            </a>
                        @endif
                    </div>
                </div>

                {{-- CMK-24: 3-Tab Switcher (ลูกค้าทั้งหมด / ลูกค้าเป้าหมาย / ลูกค้าปัจจุบัน) --}}
                <ul class="nav nav-tabs cmk-customer-tabs" id="customerHubTabs" role="tablist">
                    @if ($canManageClient && $canManageLeads)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $activeTab === 'all' ? 'active' : '' }}"
                                id="tab-btn-all"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-pane-all"
                                data-tab-key="all"
                                type="button"
                                role="tab"
                                aria-controls="tab-pane-all"
                                aria-selected="{{ $activeTab === 'all' ? 'true' : 'false' }}">
                                {{ __('ลูกค้าทั้งหมด') }}
                                <span class="cmk-tab-count">{{ number_format($totalAllCount ?? 0) }}</span>
                            </button>
                        </li>
                    @endif
                    @if ($canManageLeads)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $activeTab === 'leads' ? 'active' : '' }}"
                                id="tab-btn-leads"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-pane-leads"
                                data-tab-key="leads"
                                type="button"
                                role="tab"
                                aria-controls="tab-pane-leads"
                                aria-selected="{{ $activeTab === 'leads' ? 'true' : 'false' }}">
                                {{ __('ลูกค้าเป้าหมาย') }}
                                <span class="cmk-tab-count">{{ number_format($totalLeads ?? 0) }}</span>
                            </button>
                        </li>
                    @endif
                    @if ($canManageClient)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $activeTab === 'current' ? 'active' : '' }}"
                                id="tab-btn-current"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-pane-current"
                                data-tab-key="current"
                                type="button"
                                role="tab"
                                aria-controls="tab-pane-current"
                                aria-selected="{{ $activeTab === 'current' ? 'true' : 'false' }}">
                                {{ __('ลูกค้าปัจจุบัน') }}
                                <span class="cmk-tab-count">{{ number_format($totalClientsCount ?? 0) }}</span>
                            </button>
                        </li>
                    @endif
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content" id="customerHubTabContent">
                    {{-- TAB 1: ลูกค้าทั้งหมด (All Customers: Current + Leads) --}}
                    @if ($canManageClient && $canManageLeads)
                        <div class="tab-pane fade {{ $activeTab === 'all' ? 'show active' : '' }}" id="tab-pane-all" role="tabpanel" aria-labelledby="tab-btn-all">
                            <form method="GET" action="{{ route('client.index') }}" class="row g-3 align-items-end mb-3">
                                <input type="hidden" name="tab" value="all">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="all_customer_search">{{ __('ค้นหา') }}</label>
                                    <input type="text" name="all_search" id="all_customer_search" class="form-control"
                                        value="{{ $allSearch ?? '' }}"
                                        placeholder="{{ __('ชื่อบริษัท, ผู้ติดต่อ, อีเมล, เบอร์โทร') }}"
                                        autocomplete="off">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="all_customer_type">{{ __('ประเภทลูกค้า') }}</label>
                                    <select name="all_type" id="all_customer_type" class="form-select">
                                        <option value="">{{ __('ทุกประเภท') }}</option>
                                        <option value="current" {{ ($allType ?? '') === 'current' ? 'selected' : '' }}>{{ __('ลูกค้าปัจจุบัน') }}</option>
                                        <option value="lead" {{ ($allType ?? '') === 'lead' ? 'selected' : '' }}>{{ __('ลูกค้าเป้าหมาย') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-auto d-flex gap-2">
                                    <button type="submit" class="btn mkt-btn-navy">
                                        <i class="ti ti-filter"></i>{{ __('กรอง') }}
                                    </button>
                                    <a href="{{ route('client.index', ['tab' => 'all']) }}" class="btn mkt-btn-ghost">
                                        {{ __('ล้าง') }}
                                    </a>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle mkt-table-compact">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                            <th>{{ __('ประเภทลูกค้า') }}</th>
                                            <th>{{ __('ผู้ติดต่อ / เบอร์โทร') }}</th>
                                            <th>{{ __('ช่องทาง / โซน') }}</th>
                                            <th>{{ __('สถานะ') }}</th>
                                            <th>{{ __('วันที่เพิ่ม') }}</th>
                                            <th class="text-end">{{ __('จัดการ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($unifiedCustomers ?? [] as $row)
                                            @php
                                                $nm = trim((string) ($row['name'] ?? ''));
                                                $parts = preg_split('/\s+/u', $nm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                                $initials = count($parts) >= 2
                                                    ? mb_strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8'), 'UTF-8')
                                                    : ($nm !== '' ? mb_strtoupper(mb_substr($nm, 0, 2, 'UTF-8'), 'UTF-8') : 'CU');
                                                $isLeadRow = ($row['customer_type'] ?? '') === 'lead';
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="client-avatar-box me-3">
                                                            <span class="client-initials-avatar {{ $isLeadRow ? 'lead-avatar' : '' }} d-flex align-items-center justify-content-center" aria-hidden="true">{{ $initials }}</span>
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold">{{ $row['name'] }}</div>
                                                            <div class="text-muted small">{{ $row['code'] }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    @if ($isLeadRow)
                                                        <span class="mkt-badge mkt-badge-amber">{{ __('ลูกค้าเป้าหมาย') }}</span>
                                                    @else
                                                        <span class="mkt-badge mkt-badge-green">{{ __('ลูกค้าปัจจุบัน') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div>{{ $row['contact'] }}</div>
                                                    <div class="text-muted small">{{ $row['phone'] }}</div>
                                                </td>
                                                <td>{{ $row['channel_or_zone'] }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $row['status_badge'] }}">{{ $row['status_label'] }}</span>
                                                </td>
                                                <td class="mkt-num text-muted small">
                                                    {{ !empty($row['created_at']) ? $row['created_at']->format('d/m/Y H:i') : '-' }}
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ $row['view_url'] }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="ti ti-eye me-1"></i>{{ __('ดูรายละเอียด') }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4">{{ __('ไม่พบข้อมูลลูกค้า') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- TAB 2: ลูกค้าเป้าหมาย (Leads / Prospective Customers) --}}
                    @if ($canManageLeads)
                        <div class="tab-pane fade {{ $activeTab === 'leads' ? 'show active' : '' }}" id="tab-pane-leads" role="tabpanel" aria-labelledby="tab-btn-leads">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-sm-6">
                                    <div class="card mkt-stat-card mkt-accent-navy">
                                        <div class="card-body">
                                            <div>
                                                <div class="mkt-stat-label">{{ __('ลูกค้าเป้าหมายทั้งหมด') }}</div>
                                                <div class="mkt-stat-value">{{ number_format($totalLeads ?? 0) }}</div>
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
                                                <div class="mkt-stat-value">{{ number_format($openCount ?? 0) }}</div>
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
                                                <div class="mkt-stat-value">{{ number_format($wonCount ?? 0) }}</div>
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
                                                <div class="mkt-stat-value">{{ number_format($lostCount ?? 0) }}</div>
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
                                                <div class="mkt-stat-value">{{ number_format($winRate ?? 0, 1) }}<span class="mkt-stat-unit">%</span></div>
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
                                                <div class="mkt-stat-label">{{ __('ค้างติดตาม') }} (&gt;{{ $staleDays ?? 14 }} {{ __('วัน') }})</div>
                                                <div class="mkt-stat-value">{{ number_format($staleCount ?? 0) }}</div>
                                                <div class="mkt-stat-sub">{{ __('ไม่ได้ติดต่อเกิน') }} {{ $staleDays ?? 14 }} {{ __('วัน') }}</div>
                                            </div>
                                            <div class="mkt-stat-icon"><i class="ti ti-clock"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <form method="GET" action="{{ route('client.index') }}" class="row g-3 align-items-end mb-3 p-3 bg-light rounded">
                                <input type="hidden" name="tab" value="leads">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="pipeline_status">{{ __('สถานะการติดตาม') }}</label>
                                    <select name="lead_status" id="pipeline_status" class="form-select">
                                        <option value="">{{ __('ทุกสถานะ') }}</option>
                                        @foreach ($statusOptions ?? [] as $key => $label)
                                            <option value="{{ $key }}" {{ ($statusFilter ?? '') === $key ? 'selected' : '' }}>
                                                {{ __($label) }} ({{ $statusCounts[$key] ?? 0 }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="pipeline_channel">{{ __('ช่องทางรับลูกค้า') }}</label>
                                    <select name="lead_channel" id="pipeline_channel" class="form-select">
                                        <option value="">{{ __('ทุกช่องทาง') }}</option>
                                        @foreach ($channelOptions ?? [] as $key => $label)
                                            <option value="{{ $key }}" {{ ($channelFilter ?? '') === $key ? 'selected' : '' }}>
                                                {{ __($label) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="pipeline_search">{{ __('ค้นหา') }}</label>
                                    <input type="text" name="lead_search" id="pipeline_search" class="form-control"
                                        value="{{ $leadSearch ?? '' }}" placeholder="{{ __('ชื่อบริษัท, ผู้ติดต่อ, เบอร์โทร, หัวข้อ') }}">
                                </div>
                                <div class="col-md-2 d-flex gap-2">
                                    <button type="submit" class="btn mkt-btn-navy w-100">
                                        <i class="ti ti-filter"></i>{{ __('กรอง') }}
                                    </button>
                                    <a href="{{ route('client.index', ['tab' => 'leads']) }}" class="btn mkt-btn-ghost">
                                        {{ __('ล้าง') }}
                                    </a>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle mkt-table-compact mkt-table-wrap-head">
                                    <thead class="table-light">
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
                                        @forelse ($leads ?? [] as $lead)
                                            @php
                                                $billing = ($billingByLeadId ?? [])[$lead->id] ?? ['label' => __('ยังไม่เชื่อมบิล'), 'badge' => 'secondary', 'invoice_count' => 0, 'receipt_count' => 0];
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
                                                        {{ __(($channelOptions ?? [])[$lead->lead_channel ?? 'website'] ?? ($lead->lead_channel ?? 'website')) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-{{ $statusBadge }}">
                                                        {{ __(($statusOptions ?? [])[$statusVal] ?? $statusVal) }}
                                                    </span>
                                                    @if (!empty($lead->deal_stage))
                                                        <div class="text-muted small">{{ __(($stageOptions ?? [])[$lead->deal_stage] ?? (\App\Models\WebsiteQuoteRequest::DEAL_STAGES[$lead->deal_stage] ?? $lead->deal_stage)) }}</div>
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
                                                    <a href="{{ route('marketing.pipeline.show', $lead->id) }}" class="btn btn-sm btn-primary"
                                                        title="{{ __('ดูรายละเอียด') }}" aria-label="{{ __('ดูรายละเอียด') }}">
                                                        <i class="ti ti-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center text-muted py-4">{{ __('ไม่พบข้อมูลลูกค้าเป้าหมาย') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- TAB 3: ลูกค้าปัจจุบัน (Current Clients) --}}
                    @if ($canManageClient)
                        <div class="tab-pane fade {{ $activeTab === 'current' ? 'show active' : '' }}" id="tab-pane-current" role="tabpanel" aria-labelledby="tab-btn-current">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div class="text-muted small">{{ __('รายชื่อลูกค้าปัจจุบันที่มีสัญญาหรือบัญชีผู้ใช้งานในระบบ') }}</div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a class="btn btn-sm btn-outline-success"
                                        href="{{ route('client.export.excel', request()->only(['search', 'contract_status', 'parameter_zone_id'])) }}">
                                        <i class="ti ti-file-export align-text-bottom me-1"></i>{{ __('Export Excel') }}
                                    </a>
                                    @can('create client')
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
                                            data-bs-target="#clientImportModal">
                                            <i class="ti ti-file-import align-text-bottom me-1"></i>{{ __('Import Client') }}
                                        </button>
                                    @endcan
                                </div>
                            </div>

                            {{ Form::open(['route' => 'client.index', 'method' => 'get']) }}
                            <input type="hidden" name="tab" value="current">
                            <div class="row g-3 align-items-end mb-3 p-3 bg-light rounded">
                                <div class="col-md-3 col-lg-3">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="client_index_search">{{ __('Search') }}</label>
                                    <input type="text" name="search" id="client_index_search" class="form-control"
                                        value="{{ request('search') }}"
                                        placeholder="{{ __('Search') }}"
                                        title="{{ __('Client') }} / {{ __('Email') }} / {{ __('Phone Number') }}"
                                        maxlength="255" autocomplete="off">
                                </div>
                                <div class="col-md-3 col-lg-2">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="client_index_contract_status">{{ __('Contract Status') }}</label>
                                    <select name="contract_status" id="client_index_contract_status" class="form-select">
                                        <option value="">{{ __('All') }}</option>
                                        @foreach ($contractStatuses as $key => $label)
                                            <option value="{{ $key }}" {{ (string) request('contract_status') === (string) $key ? 'selected' : '' }}>
                                                {{ $contractStatusLabels[$key] ?? $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 col-lg-3">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="client_index_zone">{{ __('Define Zone') }}</label>
                                    <select name="parameter_zone_id" id="client_index_zone" class="form-select">
                                        <option value="">{{ __('All') }}</option>
                                        @foreach ($parameterZones as $z)
                                            <option value="{{ $z->id }}" {{ (string) request('parameter_zone_id') === (string) $z->id ? 'selected' : '' }}>{{ $z->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-auto d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn mkt-btn-navy">
                                        <i class="ti ti-filter align-text-bottom"></i>
                                        {{ __('Filter') }}
                                    </button>
                                    <a href="{{ route('client.index', ['tab' => 'current']) }}" class="btn mkt-btn-ghost">{{ __('Clear') }}</a>
                                </div>
                            </div>
                            {{ Form::close() }}

                            <div class="dt-responsive table-responsive">
                                <table class="table table-hover align-middle mkt-table-compact advance-datatable-laravel-page">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('Client') }}</th>
                                            <th>{{ __('Email') }}</th>
                                            <th>{{ __('Phone Number') }}</th>
                                            <th>{{ __('Contract Start Date') }}</th>
                                            <th>{{ __('Contract End Date') }}</th>
                                            <th>{{ __('Contract Status') }}</th>
                                            <th>{{ __('Define Zone') }}</th>
                                            <th>{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($clients ?? [] as $client)
                                            @php
                                                $clientNameTrimmed = trim((string) ($client->name ?? ''));
                                                $nameParts = preg_split('/\s+/u', $clientNameTrimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                                if (count($nameParts) >= 2) {
                                                    $clientInitials = mb_strtoupper(
                                                        mb_substr($nameParts[0], 0, 1, 'UTF-8') . mb_substr($nameParts[1], 0, 1, 'UTF-8'),
                                                        'UTF-8'
                                                    );
                                                } elseif ($clientNameTrimmed !== '') {
                                                    $clientInitials = mb_strtoupper(mb_substr($clientNameTrimmed, 0, 2, 'UTF-8'), 'UTF-8');
                                                } else {
                                                    $clientInitials = 'CL';
                                                }
                                                $profileFile = trim((string) ($client->profile ?? ''));
                                                $hasProfileImage = $profileFile !== ''
                                                    && (Storage::exists('upload/profile/' . $profileFile)
                                                        || Storage::disk('public')->exists('upload/profile/' . $profileFile));
                                                $profileImgUrl = $hasProfileImage
                                                    ? asset(Storage::url('upload/profile')) . '/' . $profileFile
                                                    : '';
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="client-avatar-box overflow-hidden rounded-circle me-3">
                                                            @if ($hasProfileImage)
                                                                <img src="{{ $profileImgUrl }}"
                                                                    alt="{{ $client->name }}"
                                                                    class="w-100 h-100"
                                                                    style="object-fit: cover; object-position: center;"
                                                                    onerror="this.style.display='none'; if (this.nextElementSibling) { this.nextElementSibling.classList.remove('d-none'); this.nextElementSibling.classList.add('d-flex'); }">
                                                                <span class="client-initials-avatar d-none align-items-center justify-content-center" aria-hidden="true">{{ $clientInitials }}</span>
                                                            @else
                                                                <span class="client-initials-avatar d-flex align-items-center justify-content-center" aria-hidden="true">{{ $clientInitials }}</span>
                                                            @endif
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-0">{{ $client->name }}</h6>
                                                            <div class="text-muted m-b-0 small">
                                                                {{ !empty($client->clients) ? clientPrefix() . $client->clients->client_id : '-' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>{{ $client->email }}</td>
                                                <td>{{ !empty($client->phone_number) ? $client->phone_number : '-' }}</td>
                                                <td>{{ $client->clients ? dateFormat($client->clients->contract_start_date) : '-' }}</td>
                                                <td>{{ $client->clients ? dateFormat($client->clients->contract_end_date) : '-' }}</td>
                                                <td>
                                                    @php
                                                        $status = $client->clients?->contract_status ?? '-';
                                                        if ($status === 'Completed') {
                                                            $color = 'badge text-bg-danger';
                                                        } elseif ($status === 'Runing' || $status === 'Running') {
                                                            $color = 'badge text-bg-success';
                                                        } elseif ($status === 'Pending') {
                                                            $color = 'badge text-bg-info';
                                                        } else {
                                                            $color = 'badge text-bg-secondary';
                                                        }
                                                        $statusLabel = $contractStatusLabels[$status] ?? $status;
                                                    @endphp
                                                    <span class="{{ $color }}">{{ $statusLabel }}</span>
                                                </td>
                                                <td>{{ $client->clients?->parameterZone?->name ?? '-' }}</td>
                                                <td>
                                                    <div class="cart-action">
                                                        {!! Form::open(['method' => 'DELETE', 'route' => ['client.destroy', encrypt($client->id)]]) !!}
                                                        @can('edit client')
                                                            <a class="avtar avtar-xs btn-link-warning text-warning" data-bs-toggle="tooltip"
                                                                data-bs-original-title="{{ __('Detail') }}"
                                                                href="{{ route('client.show', \Illuminate\Support\Facades\Crypt::encrypt($client->id)) }}">
                                                                <i data-feather="eye"></i></a>
                                                        @endcan
                                                        @can('edit client')
                                                            <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                                href="{{ route('client.edit', \Illuminate\Support\Facades\Crypt::encrypt($client->id)) }}">
                                                                <i data-feather="edit"></i></a>
                                                        @endcan
                                                        @can('delete client')
                                                            <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}"
                                                                href="#"> <i data-feather="trash-2"></i></a>
                                                        @endcan
                                                        {!! Form::close() !!}
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">{{ __('No records found.') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if ($clients && $clients->hasPages())
                                <div class="d-flex justify-content-end mt-3">
                                    {{ $clients->appends(array_merge(request()->query(), ['tab' => 'current']))->links() }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($canManageClient && Gate::check('create client'))
        <div class="modal fade" id="clientImportModal" tabindex="-1" aria-labelledby="clientImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    {{ Form::open(['url' => route('client.import'), 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <div class="modal-header">
                        <h5 class="modal-title" id="clientImportModalLabel">{{ __('Import Client') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <a href="{{ route('client.import.template') }}" class="btn btn-outline-secondary w-100">
                                <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                            </a>
                        </div>
                        <div class="mb-3">
                            <label for="client_import_file" class="form-label">{{ __('Select CSV or Excel File') }}</label>
                            <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="clientImportDropzone">
                                <input type="file" name="import_file" id="client_import_file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                <i class="ti ti-file-upload text-muted mb-2" id="clientImportDropIcon"></i>
                                <span class="small text-muted" id="clientImportDropText">{{ __('Click or drag CSV or Excel file here') }}</span>
                                <span class="small text-muted mt-1" id="clientImportFileName"></span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="update_existing" id="client_update_existing" value="1" class="form-check-input">
                                <label for="client_update_existing" class="form-check-label">{{ __('Update existing clients when email matches') }}</label>
                            </div>
                        </div>
                        <div class="mb-0">
                            <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#clientImportFormatCollapse">
                                <i class="ti ti-chevron-down"></i> {{ __('Format & Columns') }}
                            </a>
                            <div class="collapse mt-2 small text-muted" id="clientImportFormatCollapse">
                                <strong>{{ __('ชีตลูกค้า:') }}</strong> ชื่อ, อีเมล, หมายเลขโทรศัพท์, ที่อยู่, เลขประจำตัวผู้เสียภาษี, วันที่เริ่มสัญญา, วันที่สิ้นสุดสัญญา, บันทึกสัญญา, ละติจูด, ลองจิจูด, โซน<br>
                                <strong>{{ __('ชีตไซต์ (เฉพาะไฟล์ Excel):') }}</strong> ประเภท หลัก/ย่อย, อีเมล (ต้องตรงกับลูกค้าในชีตแรก), ชื่อไซต์หลัก, ชื่อไซต์ย่อย (เฉพาะแถวย่อย), คำแนะนำไซต์, ละติจูด, ลองจิจูด, รัศมี(เมตร)<br>
                                <span class="text-primary">{{ __('Excel template has zone dropdown for easy selection') }}</span><br>
                                <span class="text-muted">{{ __('Contract status is set to Runing automatically') }}</span><br>
                                <span class="text-danger">{{ __('Date format: DD/MM/YYYY') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success">
                            <i class="ti ti-file-import align-text-bottom me-1"></i>{{ __('Import') }}
                        </button>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    @endif

    @push('script-page')
        <script>
            (function () {
                // Keep URL ?tab=... synced on client-side tab switch without page reload
                var tabButtons = document.querySelectorAll('#customerHubTabs button[data-bs-toggle="tab"]');
                tabButtons.forEach(function (btn) {
                    btn.addEventListener('shown.bs.tab', function (event) {
                        var tabKey = event.target.getAttribute('data-tab-key');
                        if (!tabKey || !window.history || !window.history.replaceState) return;
                        try {
                            var url = new URL(window.location.href);
                            url.searchParams.set('tab', tabKey);
                            window.history.replaceState({}, '', url.toString());
                        } catch (e) {}
                    });
                });

                // Import dropzone wiring
                var drop = document.getElementById('clientImportDropzone');
                var input = document.getElementById('client_import_file');
                var text = document.getElementById('clientImportDropText');
                var nameEl = document.getElementById('clientImportFileName');
                var icon = document.getElementById('clientImportDropIcon');
                if (drop && input) {
                    drop.onclick = function () { input.click(); };
                    input.onchange = function () {
                        var f = input.files[0];
                        if (f) {
                            text.textContent = f.name;
                            nameEl.textContent = '';
                            icon.className = 'ti ti-file-check text-success mb-2';
                            drop.classList.add('border-success');
                        } else {
                            text.textContent = '{{ __("Click or drag CSV or Excel file here") }}';
                            nameEl.textContent = '';
                            icon.className = 'ti ti-file-upload text-muted mb-2';
                            drop.classList.remove('border-success');
                        }
                    };
                    drop.ondragover = function (e) { e.preventDefault(); drop.classList.add('border-secondary'); };
                    drop.ondragleave = function () { drop.classList.remove('border-secondary'); };
                    drop.ondrop = function (e) {
                        e.preventDefault();
                        drop.classList.remove('border-secondary');
                        if (e.dataTransfer.files.length) {
                            input.files = e.dataTransfer.files;
                            input.dispatchEvent(new Event('change'));
                        }
                    };
                }
            })();
        </script>
    @endpush
@endsection
