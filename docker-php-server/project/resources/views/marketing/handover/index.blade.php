@extends('layouts.app')

@section('page-title')
    {{ __('Role Handover') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('Role Handover') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="row">
        <div class="col-12">
            <div class="card mkt-card mkt-filter-bar mb-3">
                <div class="card-header">
                    <h5 class="mkt-card-title"><i class="ti ti-filter"></i>{{ __('กรองรายการงานค้างตามตำแหน่ง') }}</h5>
                </div>
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('marketing.handover.index') }}" class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-muted mb-1" for="handover_doc_type">{{ __('ประเภทเอกสาร') }}</label>
                            <select name="doc_type" id="handover_doc_type" class="form-control basic-select">
                                @foreach ($documentTypes as $key => $meta)
                                    <option value="{{ $key }}" {{ $selectedType === $key ? 'selected' : '' }}>
                                        {{ __($meta['label']) }} ({{ $counts[$key] ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-muted mb-1" for="handover_from_role">{{ __('ตำแหน่งผู้รับผิดชอบปัจจุบัน') }}</label>
                            <select name="from_role_id" id="handover_from_role" class="form-control basic-select">
                                <option value="">{{ __('ทุกตำแหน่ง') }}</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" {{ (string) $fromRoleId === (string) $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn mkt-btn-navy w-100">
                                <i class="ti ti-filter"></i>{{ __('Filter') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mkt-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mkt-card-title"><i class="ti ti-arrows-exchange"></i>{{ __($documentTypes[$selectedType]['label'] ?? $selectedType) }}</h5>
                    <span class="mkt-badge mkt-badge-teal">{{ $records->count() }} {{ __('items') }}</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.handover.reassign') }}">
                        @csrf
                        <input type="hidden" name="doc_type" value="{{ $selectedType }}">

                        <div class="row g-3 align-items-end mb-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-muted mb-1" for="handover_to_role">{{ __('โอนย้ายไปยังตำแหน่ง') }}</label>
                                <select name="to_role_id" id="handover_to_role" class="form-control basic-select" required>
                                    <option value="">{{ __('เลือกตำแหน่งปลายทาง') }}</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" id="handover_submit_btn" class="btn mkt-btn-primary" disabled>
                                    <i class="ti ti-transfer"></i><span id="handover_submit_label">{{ __('โยกย้าย 0 รายการ') }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mkt-table-compact">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;">
                                            <input type="checkbox" class="form-check-input" id="handover_check_all" {{ $records->isEmpty() ? 'disabled' : '' }}>
                                        </th>
                                        <th>#</th>
                                        <th>{{ __('เลขที่เอกสาร') }}</th>
                                        <th>{{ __('สถานะ') }}</th>
                                        <th>{{ __('ตำแหน่งที่รับผิดชอบ') }}</th>
                                        <th>{{ __('วันที่สร้าง') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($records as $row)
                                        <tr>
                                            <td>
                                                <input type="checkbox" class="form-check-input handover-row-check"
                                                    name="document_ids[]" value="{{ $row->id }}">
                                            </td>
                                            <td class="mkt-num">{{ $row->id }}</td>
                                            <td class="fw-semibold">{{ $row->doc_number ?? ('#' . $row->id) }}</td>
                                            <td><span class="mkt-badge mkt-badge-slate">{{ __(\Illuminate\Support\Str::headline($row->status ?? 'draft')) }}</span></td>
                                            <td>
                                                @if (!empty($row->assigned_role_id) && isset($roleMap[$row->assigned_role_id]))
                                                    <span class="mkt-badge mkt-badge-sky">{{ $roleMap[$row->assigned_role_id] }}</span>
                                                @else
                                                    <span class="text-muted">{{ __('ยังไม่ระบุตำแหน่ง') }}</span>
                                                @endif
                                            </td>
                                            <td class="mkt-num">{{ isset($row->created_at) ? btDate(\Illuminate\Support\Carbon::parse($row->created_at), 'd/m/Y H:i') : '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="p-0 border-0">
                                                <div class="mkt-empty-state">
                                                    <div class="mkt-empty-icon"><i class="ti ti-inbox"></i></div>
                                                    <div class="mkt-empty-title">{{ __('ไม่พบเอกสารงานค้างตามเงื่อนไขที่เลือก') }}</div>
                                                    <div class="mkt-empty-desc mb-0">{{ __('ลองเปลี่ยนประเภทเอกสารหรือตำแหน่งผู้รับผิดชอบจากตัวกรองด้านบน') }}</div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script-page')
    <script>
        (function () {
            var checkAll = document.getElementById('handover_check_all');
            var submitBtn = document.getElementById('handover_submit_btn');
            var submitLabel = document.getElementById('handover_submit_label');
            var rowChecks = Array.prototype.slice.call(document.querySelectorAll('.handover-row-check'));

            function syncHandoverSelection() {
                var selectedCount = 0;
                rowChecks.forEach(function (cb) {
                    if (cb.checked) {
                        selectedCount += 1;
                    }
                });

                if (submitBtn) {
                    submitBtn.disabled = selectedCount === 0;
                }
                if (submitLabel) {
                    submitLabel.textContent = @json(__('โยกย้าย :count รายการ')).replace(':count', selectedCount);
                }
                if (checkAll) {
                    checkAll.checked = rowChecks.length > 0 && selectedCount === rowChecks.length;
                    checkAll.indeterminate = selectedCount > 0 && selectedCount < rowChecks.length;
                }
            }

            if (checkAll) {
                checkAll.addEventListener('change', function () {
                    rowChecks.forEach(function (cb) {
                        cb.checked = checkAll.checked;
                    });
                    syncHandoverSelection();
                });
            }

            rowChecks.forEach(function (cb) {
                cb.addEventListener('change', syncHandoverSelection);
            });

            syncHandoverSelection();
        })();
    </script>
@endpush
