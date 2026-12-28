@extends('layouts.app')
@section('page-title')
    {{ __('คำขอสำรวจหน้างาน (ฝ่ายปฏิบัติการ)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('แดชบอร์ด') }}</a></li>
        <li class="breadcrumb-item active">{{ __('คำขอสำรวจหน้างาน (ฝ่ายปฏิบัติการ)') }}</li>
    </ul>
@endsection
@section('content')
    <div class="mkt-page">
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
                @foreach (['all' => __('ทั้งหมด'), 'requested' => __('รอมอบหมาย'), 'patrol_assigned' => __('มอบหมายแล้ว'), 'patrol_completed' => __('รอฝ่ายปฏิบัติการตรวจ'), 'patrol_returned' => __('ส่งกลับสายตรวจ'), 'returned' => __('ส่งฝ่ายการตลาดแล้ว')] as $stKey => $stLbl)
                    @php
                        $cnt = $stKey === 'all' ? array_sum($opCounts) : (int) ($opCounts[$stKey] ?? 0);
                        $isAlert = in_array($stKey, $opAlertKeys, true) && $cnt > 0;
                    @endphp
                    <a href="{{ route('operations.v24.surveys.index', ['status' => $stKey]) }}"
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
                    <table class="table table-hover align-middle mb-0 mkt-table-compact w-100" id="opSurveyTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 155px;">{{ __('เลขที่ / วันที่') }}</th>
                                <th>{{ __('หน่วยงาน / สถานที่') }}</th>
                                <th style="width: 200px;">{{ __('สายตรวจ / วันนัด') }}</th>
                                <th style="width: 175px;">{{ __('สถานะ') }}</th>
                                <th class="text-end" style="width: 145px;">{{ __('จัดการ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($surveys as $sv)
                                @php
                                    $stMap = [
                                        'requested' => [__('รอมอบหมายสายตรวจ'), 'mkt-pill-warning'],
                                        'scheduled' => [__('นัดหมายแล้ว'), 'mkt-pill-info'],
                                        'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'mkt-pill-primary'],
                                        'in_progress' => [__('สายตรวจกำลังสำรวจ'), 'mkt-pill-warning'],
                                        'patrol_completed' => [__('รอฝ่ายปฏิบัติการตรวจสอบ'), 'mkt-pill-info'],
                                        'patrol_returned' => [__('ส่งกลับสายตรวจแก้ไข'), 'mkt-pill-danger'],
                                        'returned' => [__('ส่งผลให้ฝ่ายการตลาดแล้ว'), 'mkt-pill-success'],
                                    ];
                                    [$sText, $sPill] = $stMap[$sv->status] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];
                                    $svCode = $sv->survey_no ?: ('SUR-' . $sv->id);
                                    $svDateDisplay = $sv->survey_date
                                        ? sprintf('%02d/%02d/%d', $sv->survey_date->day, $sv->survey_date->month, $sv->survey_date->year + 543)
                                        : ($sv->created_at ? sprintf('%02d/%02d/%d', $sv->created_at->day, $sv->created_at->month, $sv->created_at->year + 543) : '-');
                                    $apptDisplay = $sv->appointment_at
                                        ? sprintf('%02d/%02d/%d %s น.', $sv->appointment_at->day, $sv->appointment_at->month, $sv->appointment_at->year + 543, $sv->appointment_at->format('H:i'))
                                        : __('ยังไม่ระบุวันนัด');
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
                                        <div class="fw-bold" style="color: var(--mkt-navy);">{{ $svCode }}</div>
                                        <small class="text-muted"><i class="ti ti-calendar me-1"></i>{{ $svDateDisplay }}</small>
                                    </td>
                                    <td style="max-width: 300px;">
                                        <div class="fw-semibold text-truncate" title="{{ $estName }}">{{ $estName }}</div>
                                        <small class="text-muted d-block text-truncate" title="{{ $locText }}">
                                            <i class="ti ti-map-pin me-1"></i>{{ $locText }}
                                        </small>
                                    </td>
                                    <td style="max-width: 200px;">
                                        <div class="text-truncate" title="{{ $sv->patrolUser->name ?? __('ยังไม่มอบหมาย') }}">
                                            @if ($sv->patrolUser)
                                                <span class="fw-medium">{{ $sv->patrolUser->name }}</span>
                                            @else
                                                <span class="text-muted small">{{ __('ยังไม่มอบหมาย') }}</span>
                                            @endif
                                        </div>
                                        <small class="text-muted d-block text-nowrap">
                                            <i class="ti ti-clock me-1"></i>{{ btDate($sv->appointment_at, 'd/m/Y H:i') ?: __('ยังไม่ระบุวันนัด') }}
                                        </small>
                                    </td>
                                    <td class="text-nowrap"><span class="mkt-pill {{ $sPill }}">{{ $sText }}</span></td>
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
@endsection
@push('script-page')
<script>
    (function () {
        const input = document.getElementById('opSurveySearch');
        const table = document.getElementById('opSurveyTable');
        const noMatch = document.getElementById('opSurveyNoMatch');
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
