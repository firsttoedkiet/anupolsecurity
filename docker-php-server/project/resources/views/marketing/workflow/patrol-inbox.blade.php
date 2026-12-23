@extends('layouts.app')
@section('page-title')
    {{ __('พื้นที่งานสายตรวจ (สำรวจหน้างาน)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.dashboard') }}">{{ __('ระบบการตลาด') }}</a></li>
        <li class="breadcrumb-item active">{{ __('งานสำรวจสายตรวจ') }}</li>
    </ul>
@endsection
@section('content')
    <div class="mkt-page">
    <div class="row">
        <div class="col-12">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0"><i class="ti ti-map-pin me-1"></i> {{ __('รายการงานสำรวจหน้างาน') }} ({{ $isPatrolOnly ? __('เฉพาะงานที่ได้รับมอบหมาย') : __('ทั้งหมด') }})</h5>
                    @if (!$isPatrolOnly)
                        <div class="btn-group btn-group-sm">
                            @foreach (['all' => __('ทั้งหมด'), 'patrol_assigned' => __('มอบหมายแล้ว'), 'in_progress' => __('กำลังสำรวจ'), 'patrol_completed' => __('รอ OP ตรวจ'), 'patrol_returned' => __('ส่งกลับแก้ไข'), 'returned' => __('ผ่านตรวจแล้ว')] as $stKey => $stLbl)
                                <a href="{{ route('marketing.workflow.patrol.inbox', ['status' => $stKey]) }}"
                                   class="btn {{ $statusFilter === $stKey ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $stLbl }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    @if ($surveys->isEmpty())
                        <div class="mkt-empty-state text-center py-4 text-muted">
                            <i class="ti ti-clipboard-check fs-2 d-block mb-2"></i>
                            {{ __('ไม่มีรายการงานสำรวจหน้างานในสถานะนี้') }}
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($surveys as $sv)
                                @php
                                    $stMap = [
                                        'requested' => [__('รอ OP มอบหมาย'), 'secondary'],
                                        'scheduled' => [__('นัดหมายแล้ว'), 'info'],
                                        'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'primary'],
                                        'in_progress' => [__('กำลังลงพื้นที่สำรวจ'), 'warning'],
                                        'patrol_completed' => [__('ส่งผลแล้ว — รอ OP ตรวจ'), 'info'],
                                        'patrol_returned' => [__('OP ส่งกลับแก้ไข'), 'danger'],
                                        'returned' => [__('ผ่านการตรวจสอบแล้ว'), 'success'],
                                    ];
                                    [$stText, $stColor] = $stMap[$sv->status] ?? [$sv->status, 'secondary'];
                                    $mapQuery = ($sv->latitude && $sv->longitude) ? ($sv->latitude . ',' . $sv->longitude) : ($sv->location ?: $sv->establishment_name);
                                @endphp
                                <div class="col-md-6 col-xl-4">
                                    <div class="card border h-100 shadow-sm">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <span class="fw-bold text-primary">{{ $sv->survey_no ?: ('SUR-' . $sv->id) }}</span>
                                                <span class="badge bg-{{ $stColor }}">{{ $stText }}</span>
                                            </div>
                                            <h6 class="mb-1">{{ $sv->establishment_name ?: '-' }}</h6>
                                            <p class="small text-muted mb-2"><i class="ti ti-map-pin me-1"></i>{{ \Illuminate\Support\Str::limit($sv->location ?: '-', 90) }}</p>
                                            @if ($sv->patrolUser)
                                                <div class="small mb-1"><strong>{{ __('สายตรวจ') }}:</strong> {{ $sv->patrolUser->name }}</div>
                                            @endif
                                            @if ($sv->appointment_at)
                                                <div class="small mb-1"><strong>{{ __('เวลานัด') }}:</strong> {{ $sv->appointment_at->format('d/m/Y H:i') }}</div>
                                            @endif
                                            @if ($sv->op_review_status === 'rejected' && $sv->op_review_note)
                                                <div class="alert alert-danger py-1 px-2 small mb-2">
                                                    <strong>{{ __('หมายเหตุตีกลับ') }}:</strong> {{ $sv->op_review_note }}
                                                </div>
                                            @endif
                                            <div class="mt-auto pt-2 d-flex flex-wrap gap-2">
                                                @if ($sv->contact_phone || $sv->representative_phone)
                                                    <a href="tel:{{ $sv->contact_phone ?: $sv->representative_phone }}" class="btn btn-sm btn-outline-success">
                                                        <i class="ti ti-phone"></i> {{ __('โทรติดต่อ') }}
                                                    </a>
                                                @endif
                                                @if ($mapQuery)
                                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                                        <i class="ti ti-map"></i> {{ __('เปิดแผนที่') }}
                                                    </a>
                                                @endif
                                                <a href="{{ route('marketing.v24.patrol.survey', $sv->id) }}" class="btn btn-sm btn-primary ms-auto">
                                                    {{ __('บันทึกผลสำรวจ') }}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3">{{ $surveys->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
