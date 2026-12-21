@extends('layouts.app')
@section('page-title')
    {{ __('ข้อมูลผู้ขาย (Vendors)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ข้อมูลผู้ขาย') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('รายการผู้ขาย') }}</h5>
                        </div>
                        <div class="col-12 col-lg-auto">
                            <div class="wh-toolbar">
                                <form method="GET" action="{{ route('vendor.index') }}" class="wh-filter-form">
                                    <div class="wh-input-wrap" style="--wh-input-w: 220px;">
                                        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="{{ __('ค้นหารหัส / ชื่อ / โทร') }}">
                                    </div>
                                    <div class="wh-select-wrap" style="--wh-select-w: 160px;">
                                        <select name="is_active" class="form-select form-select-sm basic-select">
                                            <option value="">{{ __('ทุกสถานะ') }}</option>
                                            <option value="1" @selected(request('is_active') === '1')>{{ __('ใช้งาน') }}</option>
                                            <option value="0" @selected(request('is_active') === '0')>{{ __('ปิดใช้งาน') }}</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('ค้นหา') }}</button>
                                </form>
                                @if (Auth::user()->can('create vendor selection') || Auth::user()->can('create purchase order'))
                                    <a href="{{ route('vendor.create') }}" class="btn btn-sm btn-secondary text-nowrap">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        {{ __('เพิ่มผู้ขาย') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('รหัสผู้ขาย') }}</th>
                                    <th>{{ __('ชื่อผู้ขาย') }}</th>
                                    <th>{{ __('เลขผู้เสียภาษี') }}</th>
                                    <th>{{ __('เบอร์โทร') }}</th>
                                    <th>{{ __('เงื่อนไขเครดิต') }}</th>
                                    <th class="text-center">{{ __('ประวัติราคา') }}</th>
                                    <th class="text-center">{{ __('PO') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($vendors as $vendor)
                                    <tr>
                                        <td><span class="fw-semibold">{{ $vendor->code }}</span></td>
                                        <td>
                                            <a href="{{ route('vendor.show', $vendor->id) }}" class="text-decoration-none fw-medium">
                                                {{ $vendor->name }}
                                            </a>
                                        </td>
                                        <td>{{ $vendor->tax_id ?? '-' }}</td>
                                        <td>{{ $vendor->phone ?? '-' }}</td>
                                        <td>{{ $vendor->credit_terms ?? '-' }}</td>
                                        <td class="text-center wh-num">{{ $vendor->item_prices_count }}</td>
                                        <td class="text-center wh-num">{{ $vendor->purchase_orders_count }}</td>
                                        <td>
                                            @if ($vendor->is_active)
                                                <span class="badge bg-success">{{ __('ใช้งาน') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ __('ปิดใช้งาน') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="wh-actions">
                                                <a href="{{ route('vendor.show', $vendor->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}">
                                                    <i data-feather="eye"></i>
                                                </a>
                                                @if (Auth::user()->can('edit vendor selection') || Auth::user()->can('edit purchase order'))
                                                    <a href="{{ route('vendor.edit', $vendor->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}">
                                                        <i data-feather="edit"></i>
                                                    </a>
                                                @endif
                                                @if (Auth::user()->can('delete vendor selection') || Auth::user()->can('delete purchase order'))
                                                    <form method="POST" action="{{ route('vendor.destroy', $vendor->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการลบข้อมูลผู้ขายนี้?') }}');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-link avtar avtar-xs btn-link-danger text-danger p-0 border-0" title="{{ __('Delete') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">{{ __('ยังไม่มีข้อมูลผู้ขาย') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $vendors->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
