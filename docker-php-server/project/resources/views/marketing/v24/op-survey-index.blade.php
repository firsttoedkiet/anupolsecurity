@extends('layouts.app')
@section('page-title')
    {{ __('ศูนย์งานฝ่ายปฏิบัติการ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('แดชบอร์ด') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ศูนย์งานฝ่ายปฏิบัติการ') }}</li>
    </ul>
@endsection
@section('content')
    @php
        $activeTab = $activeTab ?? request('tab', 'surveys');
        if (!in_array($activeTab, ['surveys', 'handoffs'], true)) {
            $activeTab = 'surveys';
        }
        $pendingSurveyCount = (int) ($pendingSurveyCount ?? 0);
        $pendingHandoffCount = (int) ($pendingHandoffCount ?? 0);
        $handoffRows = collect($handoffRows ?? []);
        $isOpOrAdmin = $isOpOrAdmin ?? true;
    @endphp
    <style>
        .op-hub-tabs {
            border-bottom: none;
            gap: 0.5rem;
        }
        .op-hub-tabs .nav-link {
            border: 1px solid #e2e8f0;
            border-radius: 0.65rem;
            background: #fff;
            color: #475569;
            font-weight: 600;
            padding: 0.65rem 1.1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.15s ease;
        }
        .op-hub-tabs .nav-link:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
            color: var(--mkt-navy, #1e3a5f);
        }
        .op-hub-tabs .nav-link.active {
            background: var(--mkt-navy, #1e3a5f);
            border-color: var(--mkt-navy, #1e3a5f);
            color: #fff;
            box-shadow: 0 2px 6px rgba(30, 58, 95, 0.18);
        }
        .op-hub-btn-navy {
            background-color: var(--mkt-navy, #1e3a5f);
            border-color: var(--mkt-navy, #1e3a5f);
            color: #fff;
        }
        .op-hub-btn-navy:hover,
        .op-hub-btn-navy:focus {
            background-color: #152b47;
            border-color: #152b47;
            color: #fff;
        }
    </style>

    <div class="mkt-page">
        {{-- Top 2-Tab Navigation Bar --}}
        <div class="card mkt-card mb-3">
            <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-1 fw-bold" style="color: var(--mkt-navy);">
                        <i class="ti ti-shield-check me-1 text-primary"></i> {{ __('ศูนย์งานฝ่ายปฏิบัติการ') }}
                    </h5>
                    <div class="small text-muted">{{ __('จัดการคำขอสำรวจหน้างานและเปิดหน่วยงานใหม่หลังลูกค้าลงนามสัญญาในที่เดียว') }}</div>
                </div>
                <ul class="nav nav-tabs op-hub-tabs" id="opHubTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'surveys' ? 'active' : '' }}"
                                id="op-tab-surveys-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#opTabSurveys"
                                data-tab-key="surveys"
                                type="button"
                                role="tab"
                                aria-controls="opTabSurveys"
                                aria-selected="{{ $activeTab === 'surveys' ? 'true' : 'false' }}">
                            <i class="ti ti-clipboard-check"></i>
                            <span>{{ __('คำขอสำรวจหน้างาน') }}</span>
                            <span class="badge rounded-pill {{ $pendingSurveyCount > 0 ? 'bg-danger text-white' : 'bg-light text-muted border' }}">
                                {{ $pendingSurveyCount }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'handoffs' ? 'active' : '' }}"
                                id="op-tab-handoffs-btn"
                                data-bs-toggle="tab"
                                data-bs-target="#opTabHandoffs"
                                data-tab-key="handoffs"
                                type="button"
                                role="tab"
                                aria-controls="opTabHandoffs"
                                aria-selected="{{ $activeTab === 'handoffs' ? 'true' : 'false' }}">
                            <i class="ti ti-building-estate"></i>
                            <span>{{ __('เปิดหน่วยงานหลังลงนามสัญญา') }}</span>
                            <span class="badge rounded-pill {{ $pendingHandoffCount > 0 ? 'bg-danger text-white' : 'bg-light text-muted border' }}">
                                {{ $pendingHandoffCount }}
                            </span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <div class="tab-content" id="opHubTabContent">
            {{-- TAB 1: Site Surveys --}}
            <div class="tab-pane fade {{ $activeTab === 'surveys' ? 'show active' : '' }}"
                 id="opTabSurveys"
                 role="tabpanel"
                 aria-labelledby="op-tab-surveys-btn">
                <div class="card mkt-card">
                    <div class="card-header d-flex flex-column gap-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h5 class="mb-1 fw-bold" style="color: var(--mkt-navy);">
                                    <i class="ti ti-clipboard-check me-1 text-primary"></i> {{ __('คำขอสำรวจหน้างาน (ฝ่ายปฏิบัติการ)') }}
                                </h5>
                                <div class="small text-muted">{{ __('รับคำขอจากฝ่ายการตลาด มอบหมายสายตรวจลงพื้นที่ และตรวจสอบความครบถ้วนของผลสำรวจ') }}</div>
                            </div>
                            <div style="min-width: 220px; max-width: 280px; width: 100%;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
                                    <input type="search" id="opSurveySearch" class="form-control border-start-0" placeholder="{{ __('ค้นหาเลขใบสำรวจ หน่วยงาน สายตรวจ...') }}">
                                </div>
                            </div>
                        </div>
                        <div class="mkt-filter-pills">
                            @php
                                $opCounts = $statusCounts ?? [];
                                $opAlertKeys = ['requested', 'patrol_completed'];
                            @endphp
                            @foreach (['all' => __('ทั้งหมด'), 'requested' => __('รอมอบหมาย'), 'patrol_assigned' => __('รอสายตรวจรับงาน'), 'in_progress' => __('สายตรวจรับงานแล้ว'), 'patrol_completed' => __('รอฝ่ายปฏิบัติการตรวจ'), 'patrol_returned' => __('ส่งกลับสายตรวจ'), 'returned' => __('ส่งฝ่ายการตลาดแล้ว')] as $stKey => $stLbl)
                                @php
                                    $cnt = $stKey === 'all' ? array_sum($opCounts) : (int) ($opCounts[$stKey] ?? 0);
                                    $isAlert = in_array($stKey, $opAlertKeys, true) && $cnt > 0;
                                @endphp
                                <a href="{{ route('operations.v24.surveys.index', ['status' => $stKey, 'tab' => 'surveys']) }}"
                                   class="btn d-inline-flex align-items-center gap-1 {{ $statusFilter === $stKey ? 'btn-primary' : 'btn-outline-secondary' }}">
                                    <span>{{ $stLbl }}</span>
                                    @if ($isAlert)
                                        <span class="mkt-notif-dot">{{ $cnt }}</span>
                                    @elseif ($cnt > 0)
                                        <span class="badge {{ $statusFilter === $stKey ? 'bg-white text-primary' : 'bg-light text-dark border' }}">{{ $cnt }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @if ($surveys->isEmpty())
                            <div class="text-center py-5 text-muted">
                                <i class="ti ti-clipboard-list fs-1 d-block mb-2 opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">{{ __('ไม่มีรายการคำขอสำรวจในสถานะนี้') }}</div>
                                <div class="small">{{ __('เลือกดูสถานะอื่นจากตัวกรองด้านบน') }}</div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 mkt-table-compact w-100" id="opSurveyTable" style="table-layout: fixed;">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 155px;">{{ __('เลขที่ / วันที่') }}</th>
                                            <th>{{ __('หน่วยงาน / สถานที่') }}</th>
                                            <th style="width: 200px;">{{ __('สายตรวจ / วันนัด') }}</th>
                                            <th style="width: 180px;">{{ __('สถานะ') }}</th>
                                            <th class="text-end" style="width: 145px;">{{ __('จัดการ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($surveys as $sv)
                                            @php
                                                $stMap = [
                                                    'requested' => [__('รอมอบหมายสายตรวจ'), 'mkt-pill-warning'],
                                                    'scheduled' => [__('นัดหมายแล้ว'), 'mkt-pill-info'],
                                                    'patrol_assigned' => [__('รอสายตรวจรับงาน'), 'mkt-pill-warning'],
                                                    'in_progress' => [__('รับงานแล้ว'), 'mkt-pill-info'],
                                                    'patrol_completed' => [__('รอฝ่ายปฏิบัติการตรวจสอบ'), 'mkt-pill-info'],
                                                    'patrol_returned' => [__('ส่งกลับสายตรวจแก้ไข'), 'mkt-pill-danger'],
                                                    'returned' => [__('ส่งผลให้ฝ่ายการตลาดแล้ว'), 'mkt-pill-success'],
                                                ];
                                                [$sText, $sPill] = $stMap[$sv->status] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];
                                                $svCode = $sv->survey_no ?: ('SUR-' . $sv->id);
                                                $svDateDisplay = $sv->survey_date
                                                    ? sprintf('%02d/%02d/%d', $sv->survey_date->day, $sv->survey_date->month, $sv->survey_date->year + 543)
                                                    : ($sv->created_at ? sprintf('%02d/%02d/%d', $sv->created_at->day, $sv->created_at->month, $sv->created_at->year + 543) : '-');
                                                $estName = $sv->establishment_name ?: '-';
                                                $locText = $sv->location ?: '-';
                                                $actionLabel = $sv->status === 'requested'
                                                    ? __('มอบหมาย')
                                                    : ($sv->status === 'patrol_completed' ? __('ตรวจผล') : __('รายละเอียด'));
                                                $actionTitle = $sv->status === 'requested'
                                                    ? __('มอบหมายสายตรวจ')
                                                    : ($sv->status === 'patrol_completed' ? __('ตรวจผลสำรวจ') : __('เปิดดูรายละเอียด'));
                                            @endphp
                                            <tr data-search="{{ strtolower($svCode . ' ' . $estName . ' ' . $locText . ' ' . ($sv->patrolUser->name ?? '') . ' ' . $sText) }}">
                                                <td class="text-nowrap">
                                                    <div class="fw-bold text-truncate" style="color: var(--mkt-navy);" title="{{ $svCode }}">{{ $svCode }}</div>
                                                    <small class="text-muted"><i class="ti ti-calendar me-1"></i>{{ $svDateDisplay }}</small>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-truncate" title="{{ $estName }}">{{ $estName }}</div>
                                                    <small class="text-muted d-block text-truncate" title="{{ $locText }}">
                                                        <i class="ti ti-map-pin me-1"></i>{{ $locText }}
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="text-truncate" title="{{ $sv->patrolUser->name ?? __('ยังไม่มอบหมาย') }}">
                                                        @if ($sv->patrolUser)
                                                            <span class="fw-medium">{{ $sv->patrolUser->name }}</span>
                                                        @else
                                                            <span class="text-muted small">{{ __('ยังไม่มอบหมาย') }}</span>
                                                        @endif
                                                    </div>
                                                    <small class="text-muted d-block text-truncate">
                                                        <i class="ti ti-clock me-1"></i>{{ btDate($sv->appointment_at, 'd/m/Y H:i') ?: __('ยังไม่ระบุวันนัด') }}
                                                    </small>
                                                </td>
                                                <td class="text-nowrap">
                                                    <span class="mkt-pill {{ $sPill }}">{{ $sText }}</span>
                                                    @if ($sv->status === 'in_progress' && $sv->patrol_accepted_at)
                                                        <small class="text-muted d-block mt-1">{{ __('รับเมื่อ :time', ['time' => btDate($sv->patrol_accepted_at, 'd/m/Y H:i')]) }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('operations.v24.surveys.show', $sv->id) }}"
                                                       title="{{ $actionTitle }}"
                                                       class="btn btn-sm {{ in_array($sv->status, ['requested', 'patrol_completed'], true) ? 'btn-primary' : 'btn-outline-primary' }}">
                                                        <i class="ti ti-user-check me-1"></i>{{ $actionLabel }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div id="opSurveyNoMatch" class="text-center py-4 text-muted small d-none">{{ __('ไม่พบรายการที่ตรงกับคำค้นหา') }}</div>
                            <div class="p-3">{{ $surveys->links() }}</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TAB 2: Post-Signing Site Opening Handoffs --}}
            <div class="tab-pane fade {{ $activeTab === 'handoffs' ? 'show active' : '' }}"
                 id="opTabHandoffs"
                 role="tabpanel"
                 aria-labelledby="op-tab-handoffs-btn">
                <div class="card mkt-card">
                    <div class="card-header d-flex flex-column gap-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h5 class="mb-1 fw-bold" style="color: var(--mkt-navy);">
                                    <i class="ti ti-building-estate me-1 text-primary"></i> {{ __('เปิดหน่วยงานหลังลงนามสัญญา') }}
                                </h5>
                                <div class="small text-muted">{{ __('สัญญาที่ลูกค้าลงนามแล้ว รอฝ่ายปฏิบัติการเบิกอุปกรณ์จากคลังและเตรียมกำลังพล รปภ.') }}</div>
                            </div>
                            <div style="min-width: 220px; max-width: 280px; width: 100%;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
                                    <input type="search" id="opHandoffSearch" class="form-control border-start-0" placeholder="{{ __('ค้นหาเลขที่สัญญา ลูกค้า สถานที่...') }}">
                                </div>
                            </div>
                        </div>
                        <div class="mkt-filter-pills" id="opHandoffFilterPills">
                            <button type="button"
                                    class="btn d-inline-flex align-items-center gap-1 btn-outline-secondary"
                                    data-handoff-filter="pending">
                                <span>{{ __('แสดงเฉพาะที่รอดำเนินการ') }}</span>
                                @if ($pendingHandoffCount > 0)
                                    <span class="mkt-notif-dot">{{ $pendingHandoffCount }}</span>
                                @else
                                    <span class="badge bg-light text-dark border">0</span>
                                @endif
                            </button>
                            <button type="button"
                                    class="btn d-inline-flex align-items-center gap-1 btn-primary"
                                    data-handoff-filter="all">
                                <span>{{ __('ทั้งหมด') }}</span>
                                <span class="badge bg-white text-primary">{{ $handoffRows->count() }}</span>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @if ($handoffRows->isEmpty())
                            <div class="text-center py-5 text-muted">
                                <i class="ti ti-file-check fs-1 d-block mb-2 opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">{{ __('ยังไม่มีสัญญาที่ลงนามแล้วสำหรับเปิดหน่วยงาน') }}</div>
                                <div class="small">{{ __('เมื่อลูกค้าลงนามสัญญาเรียบร้อย รายการจะปรากฏที่นี่อัตโนมัติ') }}</div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 mkt-table-compact w-100" id="opHandoffTable" style="table-layout: fixed;">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 165px;">{{ __('เลขที่สัญญา / วันที่ลงนาม') }}</th>
                                            <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                            <th style="width: 210px;">{{ __('ใบเบิกอุปกรณ์ → คลัง') }}</th>
                                            <th style="width: 250px;">{{ __('กำลังพล รปภ. → HR / สำรอง') }}</th>
                                            <th class="text-end" style="width: 115px;">{{ __('จัดการ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($handoffRows as $row)
                                            @php
                                                $c = $row['contract'];
                                                $linkedEqu = $row['linkedEqu'] ?? null;
                                                $linkedPr = $row['linkedPr'] ?? null;
                                                $manpowerReady = !empty($row['manpowerReady']);
                                                $guardNeed = (int) ($row['guardNeed'] ?? 0);
                                                $isPendingOp = !empty($row['isPendingOp']);

                                                $contractNo = $c->contract_no ?: ('#' . $c->id);
                                                $signedDate = $c->signed_received_date ?: $c->contract_date;
                                                $signedDateDisplay = $signedDate
                                                    ? sprintf('%02d/%02d/%d', $signedDate->day, $signedDate->month, $signedDate->year + 543)
                                                    : '-';
                                                $customerName = $c->employer_company_name ?: ($c->client?->users?->name ?? '-');
                                                $siteLocation = $c->site_location_detail ?: ($c->employer_address ?: '-');
                                            @endphp
                                            <tr data-pending="{{ $isPendingOp ? '1' : '0' }}"
                                                data-search="{{ strtolower($contractNo . ' ' . $customerName . ' ' . $siteLocation) }}">
                                                <td class="text-nowrap">
                                                    <div class="fw-bold text-truncate" style="color: var(--mkt-navy);" title="{{ $contractNo }}">{{ $contractNo }}</div>
                                                    <small class="text-muted"><i class="ti ti-calendar-check me-1"></i>{{ $signedDateDisplay }}</small>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-truncate" title="{{ $customerName }}">{{ $customerName }}</div>
                                                    <small class="text-muted d-block text-truncate" title="{{ $siteLocation }}">
                                                        <i class="ti ti-map-pin me-1"></i>{{ $siteLocation }}
                                                    </small>
                                                    <small class="text-primary fw-medium d-inline-flex align-items-center gap-1 mt-1">
                                                        <i class="ti ti-users"></i>
                                                        <span>{{ __('กำลังพล') }} {{ $guardNeed > 0 ? number_format($guardNeed) : '-' }} {{ __('นาย') }}</span>
                                                    </small>
                                                </td>
                                                <td>
                                                    @if ($linkedEqu && $linkedEqu->isContractDraft())
                                                        <div class="d-flex flex-column align-items-start gap-1">
                                                            <span class="mkt-pill mkt-pill-warning text-wrap">{{ __('ร่างรอตรวจ') }} {{ $linkedEqu->requisition_no }}</span>
                                                            @if ($isOpOrAdmin)
                                                                <a href="{{ route('operations.v24.contract.work.equipment', $c->id) }}" class="btn btn-sm btn-warning text-dark fw-semibold w-100">
                                                                    <i class="ti ti-edit me-1"></i>{{ __('ตรวจและส่งร่างใบเบิก') }}
                                                                </a>
                                                            @endif
                                                        </div>
                                                    @elseif ($linkedEqu)
                                                        <div class="d-flex flex-column align-items-start gap-1">
                                                            <span class="mkt-pill mkt-pill-success">
                                                                <i class="ti ti-circle-check me-1"></i>{{ __('ส่งคลังแล้ว') }}
                                                            </span>
                                                            <a href="{{ route('operations.v24.contract.work.equipment', $c->id) }}"
                                                               class="small text-decoration-none fw-medium text-truncate d-inline-block"
                                                               style="max-width: 100%;"
                                                               title="{{ $linkedEqu->requisition_no ?: __('ดูใบเบิกอุปกรณ์') }}">
                                                                <i class="ti ti-package me-1"></i>{{ $linkedEqu->requisition_no ?: __('ดูใบเบิกอุปกรณ์') }}
                                                            </a>
                                                        </div>
                                                    @elseif ($isOpOrAdmin)
                                                        <a href="{{ route('operations.v24.contract.work.equipment', $c->id) }}"
                                                           class="btn btn-sm btn-warning text-dark fw-semibold w-100">
                                                            <i class="ti ti-package me-1"></i>{{ __('สร้างใบเบิกอุปกรณ์') }}
                                                        </a>
                                                    @else
                                                        <span class="mkt-pill mkt-pill-muted">{{ __('รอฝ่ายปฏิบัติการ') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($linkedPr)
                                                        <div class="d-flex flex-column align-items-start gap-1">
                                                            <span class="mkt-pill mkt-pill-success">
                                                                <i class="ti ti-circle-check me-1"></i>{{ __('ออกใบขอกำลังพลแล้ว') }}
                                                            </span>
                                                            <a href="{{ route('personnel-request.show', $linkedPr->id) }}"
                                                               class="small text-decoration-none fw-medium text-truncate d-inline-block"
                                                               style="max-width: 100%;"
                                                               title="PR-#{{ $linkedPr->id }}">
                                                                <i class="ti ti-users me-1"></i>PR-#{{ $linkedPr->id }}
                                                            </a>
                                                        </div>
                                                    @elseif ($manpowerReady)
                                                        <span class="mkt-pill mkt-pill-success">
                                                            <i class="ti ti-shield-check me-1"></i>{{ __('ใช้กำลังพลเดิมพร้อมแล้ว') }}
                                                        </span>
                                                    @elseif ($isOpOrAdmin)
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <a href="{{ route('operations.v24.contract.work.manpower', $c->id) }}"
                                                               class="btn btn-sm op-hub-btn-navy fw-semibold">
                                                                <i class="ti ti-user-plus me-1"></i>{{ __('สร้างใบขอกำลังพล') }}
                                                            </a>
                                                            <form method="POST"
                                                                  action="{{ route('marketing.workflow.contract.manpower-internal-ready', $c->id) }}"
                                                                  class="d-inline"
                                                                  data-confirm-title="{{ __('ยืนยันใช้กำลังพลเดิม') }}"
                                                                  data-confirm-desc="{{ __('ระบบจะบันทึกว่ากำลังพลพร้อมแล้ว โดยไม่ต้องสร้างใบขอกำลังพลส่งฝ่ายบุคคล') }}"
                                                                  data-confirm-label="{{ __('ยืนยันใช้กำลังพลเดิม') }}"
                                                                  data-confirm-class="btn-success">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm btn-outline-success">
                                                                    <i class="ti ti-check me-1"></i>{{ __('ใช้กำลังพลเดิม') }}
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @else
                                                        <span class="mkt-pill mkt-pill-muted">{{ __('รอฝ่ายปฏิบัติการ') }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a href="{{ route('marketing.v24.contract.show', $c->id) }}"
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="ti ti-file-text me-1"></i>{{ __('ดูสัญญา') }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div id="opHandoffNoMatch" class="text-center py-4 text-muted small d-none">{{ __('ไม่พบรายการที่ตรงกับเงื่อนไข') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('marketing.partials.confirm-submit-modal')
@endsection
@push('script-page')
<script>
    (function () {
        // Sync active tab with ?tab=surveys|handoffs without reloading
        const tabButtons = document.querySelectorAll('#opHubTabs button[data-bs-toggle="tab"]');
        tabButtons.forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function () {
                const tabKey = btn.getAttribute('data-tab-key');
                if (!tabKey || !window.history || !window.history.replaceState) return;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabKey);
                window.history.replaceState(null, '', url.toString());
            });
        });

        // Tab 1: Survey live search
        const surveyInput = document.getElementById('opSurveySearch');
        const surveyTable = document.getElementById('opSurveyTable');
        const surveyNoMatch = document.getElementById('opSurveyNoMatch');
        if (surveyInput && surveyTable) {
            surveyInput.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                let visible = 0;
                surveyTable.querySelectorAll('tbody tr').forEach(function (tr) {
                    const hay = tr.getAttribute('data-search') || '';
                    const show = !q || hay.indexOf(q) !== -1;
                    tr.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                if (surveyNoMatch) surveyNoMatch.classList.toggle('d-none', visible > 0);
            });
        }

        // Tab 2: Handoff live search + pending/all toggle filter
        const handoffInput = document.getElementById('opHandoffSearch');
        const handoffTable = document.getElementById('opHandoffTable');
        const handoffNoMatch = document.getElementById('opHandoffNoMatch');
        const filterBtns = document.querySelectorAll('#opHandoffFilterPills [data-handoff-filter]');
        let currentHandoffFilter = 'all';

        function applyHandoffFilter() {
            if (!handoffTable) return;
            const q = handoffInput ? handoffInput.value.trim().toLowerCase() : '';
            let visible = 0;
            handoffTable.querySelectorAll('tbody tr').forEach(function (tr) {
                const hay = tr.getAttribute('data-search') || '';
                const isPending = tr.getAttribute('data-pending') === '1';
                const matchesSearch = !q || hay.indexOf(q) !== -1;
                const matchesMode = currentHandoffFilter !== 'pending' || isPending;
                const show = matchesSearch && matchesMode;
                tr.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (handoffNoMatch) handoffNoMatch.classList.toggle('d-none', visible > 0);
        }

        if (handoffInput) {
            handoffInput.addEventListener('input', applyHandoffFilter);
        }

        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                currentHandoffFilter = btn.getAttribute('data-handoff-filter') || 'all';
                filterBtns.forEach(function (b) {
                    const isActive = b === btn;
                    b.classList.toggle('btn-primary', isActive);
                    b.classList.toggle('btn-outline-secondary', !isActive);
                    const badge = b.querySelector('.badge');
                    if (badge) {
                        badge.className = isActive ? 'badge bg-white text-primary' : 'badge bg-light text-dark border';
                    }
                });
                applyHandoffFilter();
            });
        });
    })();
</script>
@endpush
