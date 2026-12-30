@extends('layouts.app')
@section('page-title')
    {{ __('งานสำรวจหน้างาน (สายตรวจ)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        @if (in_array(Auth::user()->type ?? '', ['super admin', 'owner'], true) || Gate::any(['manage marketing dashboard', 'view billing status', 'manage quotation', 'manage security employment contract']))
        <li class="breadcrumb-item"><a href="{{ route('marketing.dashboard') }}">{{ __('ระบบการตลาด') }}</a></li>
        @endif
        <li class="breadcrumb-item active">{{ __('งานสำรวจสายตรวจ') }}</li>
    </ul>
@endsection
@section('content')
    <div class="mkt-page">
    <div class="row">
        <div class="col-12">
            <div class="card mkt-card mb-3">
                <div class="card-header d-flex flex-column gap-3">
                    @php
                        $patrolPendingActionCount = $surveys->getCollection()->whereIn('status', ['patrol_assigned', 'in_progress', 'patrol_returned'])->count();
                    @endphp
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                                <i class="ti ti-map-pin me-1 text-primary"></i> {{ __('รายการงานสำรวจหน้างาน') }}
                            </h5>
                            @if ($patrolPendingActionCount > 0)
                                <span class="mkt-notif-dot">{{ $patrolPendingActionCount }}</span>
                            @endif
                        </div>
                        <div class="small text-muted">
                            {{ $isPatrolOnly ? __('แสดงเฉพาะงานสำรวจที่ได้รับมอบหมายให้คุณลงพื้นที่') : __('ติดตามงานสำรวจหน้างานของสายตรวจทั้งหมด') }}
                        </div>
                    </div>
                    @if (!$isPatrolOnly)
                        <div class="mkt-filter-pills">
                            @foreach (['all' => __('ทั้งหมด'), 'patrol_assigned' => __('มอบหมายแล้ว'), 'in_progress' => __('กำลังสำรวจ'), 'patrol_completed' => __('รอฝ่ายปฏิบัติการตรวจ'), 'patrol_returned' => __('ส่งกลับแก้ไข'), 'returned' => __('ผ่านตรวจแล้ว')] as $stKey => $stLbl)
                                <a href="{{ route('marketing.workflow.patrol.inbox', ['status' => $stKey]) }}"
                                   class="btn {{ $statusFilter === $stKey ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $stLbl }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    @if ($surveys->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="ti ti-clipboard-check fs-1 d-block mb-2 opacity-50"></i>
                            <div class="fw-semibold text-dark mb-1">{{ __('ไม่มีรายการงานสำรวจหน้างานในสถานะนี้') }}</div>
                            <div class="small">{{ __('เมื่องานสำรวจใหม่ถูกมอบหมาย ระบบจะแจ้งเตือนและแสดงที่นี่') }}</div>
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($surveys as $sv)
                                @php
                                    $stMap = [
                                        'requested' => [__('รอฝ่ายปฏิบัติการมอบหมาย'), 'mkt-pill-muted'],
                                        'scheduled' => [__('นัดหมายแล้ว'), 'mkt-pill-info'],
                                        'patrol_assigned' => [__('มอบหมายแล้ว · รอรับงาน'), 'mkt-pill-primary'],
                                        'in_progress' => [__('กำลังลงพื้นที่สำรวจ'), 'mkt-pill-warning'],
                                        'patrol_completed' => [__('ส่งผลแล้ว · รอฝ่ายปฏิบัติการตรวจ'), 'mkt-pill-info'],
                                        'patrol_returned' => [__('ฝ่ายปฏิบัติการส่งกลับแก้ไข'), 'mkt-pill-danger'],
                                        'returned' => [__('ผ่านการตรวจสอบแล้ว'), 'mkt-pill-success'],
                                    ];
                                    [$stText, $stPill] = $stMap[$sv->status] ?? [__('ไม่ระบุสถานะ'), 'mkt-pill-muted'];
                                    $mapQuery = ($sv->latitude && $sv->longitude) ? ($sv->latitude . ',' . $sv->longitude) : ($sv->location ?: $sv->establishment_name);
                                    $isDone = in_array($sv->status, ['patrol_completed', 'returned'], true);
                                @endphp
                                <div class="col-md-6 col-xl-4">
                                    <div class="card border h-100 shadow-none" style="border-radius: 10px;">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                                <span class="fw-bold text-nowrap" style="color: var(--mkt-navy);">{{ $sv->survey_no ?: ('SUR-' . $sv->id) }}</span>
                                                <span class="mkt-pill text-wrap {{ $stPill }}">{{ $stText }}</span>
                                            </div>
                                            <h6 class="fw-bold mb-1">{{ $sv->establishment_name ?: '-' }}</h6>
                                            <p class="small text-muted mb-2"><i class="ti ti-map-pin me-1"></i>{{ \Illuminate\Support\Str::limit($sv->location ?: '-', 90) }}</p>
                                            <div class="small text-muted mb-2">
                                                @if ($sv->patrolUser)
                                                    <div><strong class="text-dark">{{ __('สายตรวจ') }}:</strong> {{ $sv->patrolUser->name }}</div>
                                                @endif
                                                @if ($sv->appointment_at)
                                                    <div><strong class="text-dark">{{ __('เวลานัด') }}:</strong> {{ btDate($sv->appointment_at, 'd/m/Y H:i') }}</div>
                                                @endif
                                            </div>
                                            @if ($sv->op_review_status === 'rejected' && $sv->op_review_note)
                                                <div class="alert alert-danger py-1 px-2 small mb-2">
                                                    <strong>{{ __('ฝ่ายปฏิบัติการส่งกลับแก้ไข') }}:</strong> {{ $sv->op_review_note }}
                                                </div>
                                            @endif
                                            <div class="mt-auto pt-2 border-top d-flex flex-wrap gap-2">
                                                @if ($sv->contact_phone || $sv->representative_phone)
                                                    <a href="tel:{{ $sv->contact_phone ?: $sv->representative_phone }}" class="btn btn-sm btn-outline-success">
                                                        <i class="ti ti-phone"></i> {{ __('โทร') }}
                                                    </a>
                                                @endif
                                                @if ($mapQuery)
                                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapQuery) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="ti ti-map"></i> {{ __('แผนที่') }}
                                                    </a>
                                                @endif
                                                @if ($sv->canOpenPatrolForm(auth()->user()))
                                                    <a href="{{ route('marketing.v24.patrol.survey', $sv->id) }}" class="btn btn-sm {{ $isDone ? 'btn-outline-secondary' : 'btn-primary' }} ms-auto">
                                                        {{ $isDone ? __('ดูผลที่ส่งแล้ว') : ($sv->needsPatrolAcceptance() ? __('เปิดเพื่อรับงาน') : __('บันทึกผลสำรวจ')) }}
                                                    </a>
                                                @endif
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
