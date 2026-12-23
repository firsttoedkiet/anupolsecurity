@extends('layouts.app')
@section('page-title')
    {{ __('พื้นที่งานระหว่างแผนก (Marketing Workspace)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('marketing.dashboard') }}">{{ __('ระบบการตลาด') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พื้นที่งานระหว่างแผนก') }}</li>
    </ul>
@endsection
@section('content')
    <div class="mkt-page">
    <div class="row">
        <div class="col-12">
            {{-- Top Quick Actions Bar --}}
            <div class="card mkt-card mb-3">
                <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-1"><i class="ti ti-briefcase me-1 text-primary"></i> {{ __('พื้นที่งานระหว่างแผนก (Marketing Workspace)') }}</h5>
                        <small class="text-muted">{{ __('ติดตามสถานะเอกสารทุกขั้นตอน แยกคิวงานที่ต้องดำเนินการและประวัติการส่งต่อชัดเจน') }}</small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('site-survey-info.create') }}" class="btn btn-sm btn-primary">
                            <i class="ti ti-map-pin me-1"></i> {{ __('สร้างใบสำรวจหน้างาน') }}
                        </a>
                        <a href="{{ route('quotation.create') }}" class="btn btn-sm btn-success">
                            <i class="ti ti-file-text me-1"></i> {{ __('สร้างใบเสนอราคา') }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- Tabs & Filters --}}
            <div class="card mkt-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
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
                                <a class="nav-link {{ $tab === $tKey ? 'active' : '' }}"
                                   href="{{ route('marketing.v24.workspace', ['tab' => $tKey, 'type' => $docType]) }}">
                                    {{ $tLabel }}
                                    <span class="badge {{ $tab === $tKey ? 'bg-white text-primary' : 'bg-light text-dark border' }} ms-1">{{ $tCount }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <div class="btn-group btn-group-sm">
                        @foreach (['all' => __('ทุกประเภท'), 'survey' => __('ใบสำรวจ'), 'quotation' => __('ใบเสนอราคา'), 'contract' => __('สัญญาจ้าง')] as $dtKey => $dtLabel)
                            <a href="{{ route('marketing.v24.workspace', ['tab' => $tab, 'type' => $dtKey]) }}"
                               class="btn {{ $docType === $dtKey ? 'btn-dark' : 'btn-outline-secondary' }}">{{ $dtLabel }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="card-body p-0">
                    @if ($items->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                            {{ __('ไม่มีรายการเอกสารในหมวดนี้') }}
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 mkt-table-compact">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('เลขที่เอกสาร') }}</th>
                                        <th>{{ __('ประเภท') }}</th>
                                        <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                        <th>{{ __('รายละเอียด') }}</th>
                                        <th>{{ __('สถานะปัจจุบัน') }}</th>
                                        <th>{{ __('อัปเดตล่าสุด') }}</th>
                                        <th class="text-end">{{ __('ดำเนินการ') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $row)
                                        @php
                                            $typeBadge = match ($row['type']) {
                                                'survey' => 'bg-info',
                                                'quotation' => 'bg-primary',
                                                'contract' => 'bg-success',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="fw-bold text-primary">{{ $row['code'] }}</td>
                                            <td><span class="badge {{ $typeBadge }}">{{ $row['type_label'] }}</span></td>
                                            <td class="fw-semibold">{{ $row['title'] }}</td>
                                            <td class="small text-muted">{{ \Illuminate\Support\Str::limit($row['subtitle'], 60) }}</td>
                                            <td><span class="badge bg-light text-dark border">{{ $row['status'] }}</span></td>
                                            <td class="small text-muted">{{ $row['updated_at']?->format('d/m/Y H:i') ?: '-' }}</td>
                                            <td class="text-end">
                                                <a href="{{ $row['url'] }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="ti ti-eye me-1"></i> {{ __('เปิดจัดการ') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
