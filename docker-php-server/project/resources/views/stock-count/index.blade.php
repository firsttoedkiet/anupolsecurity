@extends('layouts.app')
@section('page-title')
    {{ __('ตรวจนับสินค้า (Blind Stock Count)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ตรวจนับสินค้า') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ __('รายการใบตรวจนับสต็อก') }}</h5>
                    @if (Auth::user()->can('manage stock') || Auth::user()->can('count stock'))
                        <a href="{{ route('stock-count.create') }}" class="btn btn-secondary btn-sm text-nowrap">
                            <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('สร้างใบตรวจนับ') }}
                        </a>
                    @endif
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('วันที่นับ') }}</th>
                                    <th>{{ __('ผู้ดูแลคลัง') }}</th>
                                    <th>{{ __('ผู้ตรวจนับ') }}</th>
                                    <th>{{ __('ผู้ยืนยันระดับ 2') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($counts as $count)
                                    <tr>
                                        <td><span class="fw-semibold">{{ $count->count_no }}</span></td>
                                        <td>{{ $count->warehouse?->name ?? '-' }}</td>
                                        <td>{{ btDate($count->count_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $count->warehouseKeeper?->name ?? '-' }}</td>
                                        <td>{{ $count->counter?->name ?? '-' }}</td>
                                        <td>{{ $count->verifier?->name ?? ($count->status === 'verified' ? __('ไม่ต้องตรวจซ้ำ (นับตรง)') : '-') }}</td>
                                        <td>
                                            @php
                                                $badge = match($count->status) {
                                                    'verified' => 'success',
                                                    'counted' => 'warning',
                                                    'verified_pending_approval' => 'info',
                                                    'recount' => 'warning',
                                                    'on_hold' => 'danger',
                                                    'rejected' => 'danger',
                                                    default => 'secondary',
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $badge }}">{{ $count->statusLabel() }}</span>
                                            @if ($count->needsAccounting())
                                                <span class="badge bg-warning">{{ __('รอบันทึกบัญชี') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="wh-actions">
                                                <a href="{{ route('stock-count.show', $count->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}">
                                                    <i data-feather="eye"></i>
                                                </a>
                                                @if (in_array($count->status, ['draft', 'recount', 'rejected'], true) && Auth::user()->can('count stock'))
                                                    <a href="{{ route('stock-count.count-form', $count->id) }}" class="btn btn-sm btn-outline-primary text-nowrap">{{ __('กรอกผลนับ') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">{{ __('ยังไม่มีใบตรวจนับสินค้า') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $counts->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
