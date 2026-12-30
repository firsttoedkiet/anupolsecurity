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
                    <form method="GET" action="{{ route('stock-count.index') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-6 col-lg-3">
                            <label for="f_warehouse" class="form-label">{{ __('คลัง') }}</label>
                            <select name="warehouse_id" id="f_warehouse" class="form-select">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                @foreach ($warehouses as $id => $name)
                                    <option value="{{ $id }}" @selected((string) request('warehouse_id') === (string) $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-lg-3">
                            <label for="f_cycle" class="form-label">{{ __('รอบการตรวจนับ') }}</label>
                            <select name="cycle_type" id="f_cycle" class="form-select">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                @foreach (\App\Models\StockCount::$cycleTypes as $key => $name)
                                    <option value="{{ $key }}" @selected(request('cycle_type') === $key)>{{ __($name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-lg-3">
                            <label for="f_status" class="form-label">{{ __('สถานะ') }}</label>
                            <select name="status" id="f_status" class="form-select">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                @foreach (\App\Models\StockCount::$statuses as $key => $name)
                                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ __($name) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-lg-3">
                            <label for="f_user" class="form-label">{{ __('ผู้ตรวจนับ/ผู้ร่วมตรวจนับ') }}</label>
                            <select name="user_id" id="f_user" class="form-control form-select basic-select">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                @foreach ($users as $id => $name)
                                    <option value="{{ $id }}" @selected((string) request('user_id') === (string) $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-lg-3">
                            <label for="f_from" class="form-label">{{ __('วันที่นับตั้งแต่') }}</label>
                            <input type="date" name="date_from" id="f_from" class="form-control" value="{{ request('date_from') }}">
                        </div>
                        <div class="col-6 col-lg-3">
                            <label for="f_to" class="form-label">{{ __('ถึงวันที่') }}</label>
                            <input type="date" name="date_to" id="f_to" class="form-control" value="{{ request('date_to') }}">
                        </div>
                        <div class="col-12 col-lg-3">
                            <div class="form-check mb-2">
                                <input type="checkbox" name="has_variance" id="f_variance" value="1" class="form-check-input" @checked(request('has_variance'))>
                                <label for="f_variance" class="form-check-label">{{ __('เฉพาะใบที่มีผลต่าง') }}</label>
                            </div>
                        </div>
                        <div class="col-12 col-lg-3 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-secondary">{{ __('กรอง') }}</button>
                            <a href="{{ route('stock-count.index') }}" class="btn btn-light">{{ __('ล้าง') }}</a>
                            <button type="submit" formaction="{{ route('stock-count.export-history') }}" class="btn btn-outline-secondary">{{ __('ส่งออก Excel') }}</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('รอบการตรวจนับ') }}</th>
                                    <th>{{ __('วันที่นับ') }}</th>
                                    <th>{{ __('วันเวลาที่นับ') }}</th>
                                    <th>{{ __('ผู้ดูแลคลัง') }}</th>
                                    <th>{{ __('ผู้ตรวจนับ') }}</th>
                                    <th>{{ __('ผู้ร่วมตรวจนับ') }}</th>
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
                                        <td>{{ $count->cycle_label ?? $count->cycleTypeLabel() }}</td>
                                        <td>{{ btDate($count->count_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ btDate($count->counted_at, 'd/m/Y H:i') ?: '-' }}</td>
                                        <td>{{ $count->warehouseKeeper?->name ?? '-' }}</td>
                                        <td>{{ $count->counter?->name ?? '-' }}</td>
                                        <td>{{ $count->coCounters->pluck('name')->implode(', ') ?: '-' }}</td>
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
                                        <td colspan="11" class="text-center text-muted py-4">{{ __('ยังไม่มีใบตรวจนับสินค้า') }}</td>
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
