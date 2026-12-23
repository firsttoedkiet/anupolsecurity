@extends('layouts.app')
@section('page-title')
    {{ __('รายการคำขอสำรวจหน้างาน (ฝ่ายปฏิบัติการ OP)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('คำขอสำรวจหน้างาน (OP)') }}</li>
    </ul>
@endsection
@section('content')
    <div class="mkt-page">
    <div class="card mkt-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0"><i class="ti ti-clipboard-check me-1 text-primary"></i> {{ __('รายการคำขอสำรวจหน้างาน (ฝ่ายปฏิบัติการ OP)') }}</h5>
                <small class="text-muted">{{ __('รับคำขอจากฝ่ายการตลาด มอบหมายสายตรวจ และตรวจสอบความครบถ้วนของผลสำรวจ') }}</small>
            </div>
            <div class="btn-group btn-group-sm">
                @foreach (['all' => __('ทั้งหมด'), 'requested' => __('รอมอบหมาย'), 'patrol_assigned' => __('มอบหมายแล้ว'), 'patrol_completed' => __('รอ OP ตรวจ'), 'patrol_returned' => __('ส่งกลับสายตรวจ'), 'returned' => __('ส่ง MK แล้ว')] as $stKey => $stLbl)
                    <a href="{{ route('operations.v24.surveys.index', ['status' => $stKey]) }}"
                       class="btn {{ $statusFilter === $stKey ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $stLbl }}</a>
                @endforeach
            </div>
        </div>
        <div class="card-body p-0">
            @if ($surveys->isEmpty())
                <div class="text-center py-5 text-muted">{{ __('ไม่มีรายการคำขอสำรวจในสถานะนี้') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 mkt-table-compact">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('เลขที่ใบสำรวจ') }}</th>
                                <th>{{ __('หน่วยงาน / สถานที่') }}</th>
                                <th>{{ __('สายตรวจที่มอบหมาย') }}</th>
                                <th>{{ __('วัน-เวลานัด') }}</th>
                                <th>{{ __('สถานะ') }}</th>
                                <th class="text-end">{{ __('จัดการ (OP)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($surveys as $sv)
                                @php
                                    $stMap = [
                                        'requested' => [__('รอมอบหมายสายตรวจ'), 'warning'],
                                        'scheduled' => [__('นัดหมายแล้ว'), 'info'],
                                        'patrol_assigned' => [__('มอบหมายสายตรวจแล้ว'), 'primary'],
                                        'in_progress' => [__('สายตรวจกำลังสำรวจ'), 'warning'],
                                        'patrol_completed' => [__('รอ OP ตรวจสอบ'), 'info'],
                                        'patrol_returned' => [__('ส่งกลับสายตรวจแก้ไข'), 'danger'],
                                        'returned' => [__('ส่งผลให้ MK แล้ว'), 'success'],
                                    ];
                                    [$sText, $sColor] = $stMap[$sv->status] ?? [$sv->status, 'secondary'];
                                @endphp
                                <tr>
                                    <td class="fw-bold text-primary">{{ $sv->survey_no ?: ('SUR-' . $sv->id) }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $sv->establishment_name ?: '-' }}</div>
                                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($sv->location ?: '-', 65) }}</small>
                                    </td>
                                    <td>{{ $sv->patrolUser->name ?? __('ยังไม่มอบหมาย') }}</td>
                                    <td class="small">{{ $sv->appointment_at?->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td><span class="badge bg-{{ $sColor }}">{{ $sText }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('operations.v24.surveys.show', $sv->id) }}" class="btn btn-sm btn-primary">
                                            <i class="ti ti-user-check me-1"></i> {{ __('จัดการ / ตรวจรับ') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $surveys->links() }}</div>
            @endif
        </div>
    </div>
    </div>
@endsection
