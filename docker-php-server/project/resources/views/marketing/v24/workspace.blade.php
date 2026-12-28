@extends('layouts.app')
@section('page-title')
    {{ __('พื้นที่งานระหว่างแผนก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.dashboard') }}">{{ __('ระบบการตลาด') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พื้นที่งานระหว่างแผนก') }}</li>
    </ul>
@endsection
@section('content')
    @php
        $user = auth()->user();
        $canCreateSurvey = $user && $user->can('create site survey info');
        $canCreateQuotation = $user && $user->can('create quotation');

        $formatWorkspaceStatus = static function (string $raw, string $docType): array {
            $parts = array_map('trim', explode('/', strtolower($raw)));
            $primary = $parts[0] ?? '';
            $secondary = $parts[1] ?? null;

            if ($docType === 'survey') {
                return match ($primary) {
                    'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
                    'requested' => [__('รอฝ่ายปฏิบัติการมอบหมายสายตรวจ'), 'mkt-pill-warning'],
                    'scheduled' => [__('นัดหมายเข้าสำรวจแล้ว'), 'mkt-pill-info'],
                    'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'mkt-pill-primary'],
                    'in_progress' => [__('สายตรวจกำลังลงพื้นที่'), 'mkt-pill-warning'],
                    'patrol_completed' => [__('รอฝ่ายปฏิบัติการตรวจผลสำรวจ'), 'mkt-pill-info'],
                    'patrol_returned' => [__('ฝ่ายปฏิบัติการส่งกลับสายตรวจแก้ไข'), 'mkt-pill-danger'],
                    'returned' => [__('ผลสำรวจผ่านตรวจแล้ว'), 'mkt-pill-success'],
                    default => [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'],
                };
            }

            if ($docType === 'quotation') {
                if ($secondary === 'accepted') {
                    return [__('ลูกค้ายอมรับข้อเสนอแล้ว'), 'mkt-pill-success'];
                }
                if ($secondary === 'rejected') {
                    return [__('ลูกค้าไม่ยอมรับข้อเสนอ'), 'mkt-pill-danger'];
                }
                return match ($primary) {
                    'draft' => [__('ฉบับร่าง'), 'mkt-pill-muted'],
                    'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
                    'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
                    'pending_executive' => [__('รอผู้บริหารอนุมัติ'), 'mkt-pill-warning'],
                    'approved' => [__('อนุมัติแล้ว · รอผลลูกค้า'), 'mkt-pill-primary'],
                    'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
                    default => [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'],
                };
            }

            if ($secondary === 'signed') {
                return [__('ลูกค้าลงนามสัญญาแล้ว'), 'mkt-pill-success'];
            }
            if ($secondary === 'sent_to_client') {
                return [__('ส่งสัญญาให้ลูกค้าแล้ว'), 'mkt-pill-primary'];
            }
            if ($secondary === 'revision_requested') {
                return [__('ลูกค้าขอแก้ไขสัญญา'), 'mkt-pill-danger'];
            }
            return match ($primary) {
                'draft' => [__('ฉบับร่างสัญญา'), 'mkt-pill-muted'],
                'pending_mk_manager' => [__('รอหัวหน้าการตลาดตรวจ'), 'mkt-pill-info'],
                'mk_manager_rejected' => [__('หัวหน้าการตลาดส่งกลับแก้ไข'), 'mkt-pill-danger'],
                'pending_executive' => [__('รอผู้บริหารอนุมัติสัญญา'), 'mkt-pill-warning'],
                'approved' => [__('อนุมัติแล้ว · พร้อมส่งลูกค้า'), 'mkt-pill-primary'],
                'rejected' => [__('ผู้บริหารส่งกลับแก้ไข'), 'mkt-pill-danger'],
                default => [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'],
            };
        };
    @endphp

    <div class="mkt-page">
    <div class="row">
        <div class="col-12">
            {{-- Header & Role-Aware Quick Actions --}}
            <div class="card mkt-card mb-3">
                <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h5 class="mb-1 fw-bold" style="color: var(--mkt-navy);">
                            <i class="ti ti-briefcase me-1 text-primary"></i> {{ __('พื้นที่งานระหว่างแผนก') }}
                        </h5>
                        <div class="small text-muted">{{ __('ติดตามคิวงานที่ต้องดำเนินการและสถานะเอกสารการตลาด ปฏิบัติการ และผู้บริหารในที่เดียว') }}</div>
                    </div>
                    @if ($canCreateSurvey || $canCreateQuotation)
                        <div class="d-flex flex-wrap gap-2">
                            @if ($canCreateSurvey)
                                <a href="{{ route('site-survey-info.create') }}" class="btn btn-sm mkt-btn-navy">
                                    <i class="ti ti-map-pin me-1"></i> {{ __('สร้างใบสำรวจหน้างาน') }}
                                </a>
                            @endif
                            @if ($canCreateQuotation)
                                <a href="{{ route('quotation.create') }}" class="btn btn-sm mkt-btn-primary">
                                    <i class="ti ti-file-text me-1"></i> {{ __('สร้างใบเสนอราคา') }}
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Guided Next-Step Banner when user has pending inbox items --}}
            @if (($counts['inbox'] ?? 0) > 0)
                @php $firstInboxItem = $tab === 'inbox' ? $items->first() : null; @endphp
                <div class="mkt-section-box-muted mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="mkt-pill mkt-pill-warning"><i class="ti ti-bell-ringing"></i> {{ __('รอคุณดำเนินการ') }} {{ $counts['inbox'] }} {{ __('รายการ') }}</span>
                        <span class="small text-dark">
                            @if ($firstInboxItem)
                                {{ __('รายการถัดไป') }}: <strong>{{ $firstInboxItem['code'] }}</strong> ({{ $firstInboxItem['title'] }})
                            @else
                                {{ __('คลิกดูแท็บ "งานที่ได้รับ / รอตรวจ" เพื่อดำเนินการขั้นถัดไปทันที') }}
                            @endif
                        </span>
                    </div>
                    <div>
                        @if ($firstInboxItem)
                            <a href="{{ $firstInboxItem['url'] }}" class="btn btn-sm btn-primary">
                                <i class="ti ti-player-play me-1"></i> {{ __('ดำเนินการรายการนี้ทันที') }}
                            </a>
                        @else
                            <a href="{{ route('marketing.v24.workspace', ['tab' => 'inbox']) }}" class="btn btn-sm btn-primary">
                                <i class="ti ti-inbox me-1"></i> {{ __('เปิดคิวงานที่รอตรวจ') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Tabs, Type Filters & Quick Search --}}
            <div class="card mkt-card">
                <div class="card-header d-flex flex-column gap-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <ul class="nav nav-pills nav-sm gap-1">
                            @php
                                $tabs = [
                                    'inbox' => [__('งานที่ได้รับ / รอตรวจ'), $counts['inbox'] ?? 0],
                                    'active' => [__('กำลังดำเนินการ'), $counts['active'] ?? 0],
                                    'outbox' => [__('งานที่ส่งออก'), $counts['outbox'] ?? 0],
                                    'history' => [__('เสร็จสิ้น / ประวัติ'), $counts['history'] ?? 0],
                                    'all' => [__('ทั้งหมด'), $counts['all'] ?? 0],
                                ];
                            @endphp
                            @foreach ($tabs as $tKey => [$tLabel, $tCount])
                                <li class="nav-item">
                                    <a class="nav-link d-inline-flex align-items-center gap-1 {{ $tab === $tKey ? 'active' : '' }}"
                                       href="{{ route('marketing.v24.workspace', ['tab' => $tKey, 'type' => $docType]) }}">
                                        <span>{{ $tLabel }}</span>
                                        @if ($tKey === 'inbox' && $tCount > 0)
                                            <span class="mkt-notif-dot ms-1">{{ $tCount }}</span>
                                        @else
                                            <span class="badge {{ $tab === $tKey ? 'bg-white text-primary' : 'bg-light text-dark border' }} ms-1">{{ $tCount }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <div style="min-width: 220px; max-width: 280px; width: 100%;">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
                                <input type="search" id="mktWorkspaceSearch" class="form-control border-start-0" placeholder="{{ __('ค้นหาเลขเอกสาร หรือชื่อลูกค้า...') }}">
                            </div>
                        </div>
                    </div>

                    <div class="mkt-filter-pills">
                        @foreach (['all' => __('ทุกประเภทเอกสาร'), 'survey' => __('ใบสำรวจหน้างาน'), 'quotation' => __('ใบเสนอราคา'), 'contract' => __('สัญญาจ้าง')] as $dtKey => $dtLabel)
                            <a href="{{ route('marketing.v24.workspace', ['tab' => $tab, 'type' => $dtKey]) }}"
                               class="btn {{ $docType === $dtKey ? 'btn-dark' : 'btn-outline-secondary' }}">{{ $dtLabel }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="card-body p-0">
                    @if ($items->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="ti ti-inbox fs-1 d-block mb-2 opacity-50"></i>
                            <div class="fw-semibold text-dark mb-1">{{ __('ไม่มีรายการเอกสารในหมวดนี้') }}</div>
                            <div class="small">{{ __('ลองสลับแท็บด้านบน หรือสร้างใบสำรวจหน้างานและใบเสนอราคาใหม่') }}</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 mkt-table-compact" id="mktWorkspaceTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('เลขที่เอกสาร') }}</th>
                                        <th>{{ __('ประเภท') }}</th>
                                        <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                        <th>{{ __('รายละเอียด') }}</th>
                                        <th>{{ __('สถานะปัจจุบัน') }}</th>
                                        <th>{{ __('อัปเดตล่าสุด') }}</th>
                                        <th class="text-end">{{ __('จัดการ') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $row)
                                        @php
                                            $typePill = match ($row['type']) {
                                                'survey' => 'mkt-pill-info',
                                                'quotation' => 'mkt-pill-primary',
                                                'contract' => 'mkt-pill-success',
                                                default => 'mkt-pill-muted',
                                            };
                                            [$stLabel, $stPill] = $formatWorkspaceStatus((string) $row['status'], (string) $row['type']);
                                        @endphp
                                        <tr data-search="{{ strtolower(($row['code'] ?? '') . ' ' . ($row['title'] ?? '') . ' ' . ($row['subtitle'] ?? '') . ' ' . $stLabel) }}">
                                            <td class="fw-bold text-nowrap" style="color: var(--mkt-navy);">{{ $row['code'] }}</td>
                                            <td><span class="mkt-pill {{ $typePill }}">{{ $row['type_label'] }}</span></td>
                                            <td class="fw-semibold">{{ \Illuminate\Support\Str::limit($row['title'], 36) }}</td>
                                            <td class="small text-muted mkt-col-desc">{{ \Illuminate\Support\Str::limit($row['subtitle'], 48) }}</td>
                                            <td><span class="mkt-pill {{ $stPill }}">{{ $stLabel }}</span></td>
                                            <td class="small text-muted text-nowrap">{{ $row['updated_at']?->format('d/m/Y H:i') ?: '-' }}</td>
                                            <td class="text-end text-nowrap">
                                                <a href="{{ $row['url'] }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="ti ti-arrow-up-right me-1"></i> {{ __('เปิดจัดการ') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div id="mktWorkspaceNoMatch" class="text-center py-4 text-muted small d-none">
                            {{ __('ไม่พบรายการที่ตรงกับคำค้นหา') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
@push('script-page')
<script>
    (function () {
        const input = document.getElementById('mktWorkspaceSearch');
        const table = document.getElementById('mktWorkspaceTable');
        const noMatch = document.getElementById('mktWorkspaceNoMatch');
        if (!input || !table) return;
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            let visible = 0;
            table.querySelectorAll('tbody tr').forEach(function (tr) {
                const hay = tr.getAttribute('data-search') || '';
                const show = !q || hay.indexOf(q) !== -1;
                tr.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (noMatch) noMatch.classList.toggle('d-none', visible > 0);
        });
    })();
</script>
@endpush
