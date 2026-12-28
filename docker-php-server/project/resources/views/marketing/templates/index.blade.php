@extends('layouts.app')

@section('page-title')
    {{ __('Document Templates') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Document Templates') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <form method="GET" action="{{ route('marketing.templates.index') }}">
                        <label class="form-label small fw-semibold text-muted mb-1">{{ __('ประเภทเอกสาร') }}</label>
                        <select name="doc_type" class="form-control basic-select" onchange="this.form.submit()">
                            <option value="">{{ __('ทุกประเภทเอกสาร') }}</option>
                            @foreach ($docTypes as $value => $label)
                                <option value="{{ $value }}" {{ ($docType ?? '') === $value ? 'selected' : '' }}>
                                    {{ __($label) }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="col-md-8 d-flex gap-2 justify-content-md-end flex-wrap">
                    @canany(['manage document template', 'manage contract template', 'edit document template', 'edit contract template'])
                        <form method="POST" action="{{ route('marketing.templates.sync-contract-settings') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn mkt-btn-ghost">
                                <i class="ti ti-refresh"></i>{{ __('ดึงแม่แบบสัญญาเดิมเข้าระบบ') }}
                            </button>
                        </form>
                    @endcanany

                    @canany(['manage document template', 'manage contract template', 'create document template', 'create contract template'])
                        <a href="{{ route('marketing.templates.create') }}" class="btn mkt-btn-primary">
                            <i class="ti ti-circle-plus"></i>{{ __('สร้างแม่แบบใหม่') }}
                        </a>
                    @endcanany
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="card mkt-card table-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mkt-card-title"><i class="ti ti-folders"></i>{{ __('ศูนย์แม่แบบเอกสารและข้อมูลแนะนำบริษัท') }}</h5>
                    <span class="mkt-badge mkt-badge-teal">{{ $templates->total() }} {{ __('items') }}</span>
                </div>
                <div class="card-body pt-0">
                    @if ($templates->isEmpty())
                        <div class="mkt-empty-state py-5">
                            <div class="mkt-empty-icon"><i class="ti ti-folders"></i></div>
                            <div class="mkt-empty-title">{{ __('ยังไม่มีแม่แบบเอกสาร') }}</div>
                            <div class="mkt-empty-desc">
                                {{ __('ยังไม่มีแม่แบบเอกสารในระบบหรือตามประเภทที่เลือก คุณสามารถสร้างแม่แบบใหม่เพื่อเริ่มต้นใช้งานได้ทันที') }}
                            </div>
                            @canany(['manage document template', 'manage contract template', 'create document template', 'create contract template'])
                                <a href="{{ route('marketing.templates.create') }}" class="btn mkt-btn-primary mt-2">
                                    <i class="ti ti-circle-plus"></i>{{ __('สร้างแม่แบบใหม่') }}
                                </a>
                            @endcanany
                        </div>
                    @else
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover mkt-table-compact advance-datatable-laravel-page">
                                <thead>
                                    <tr>
                                        <th>{{ __('ชื่อแม่แบบ') }}</th>
                                        <th>{{ __('ประเภทเอกสาร') }}</th>
                                        <th>{{ __('เวอร์ชันปัจจุบัน') }}</th>
                                        <th class="text-center">{{ __('จำนวนเวอร์ชัน') }}</th>
                                        <th>{{ __('สถานะ') }}</th>
                                        <th>{{ __('อัปเดตล่าสุด') }}</th>
                                        <th class="text-end">{{ __('จัดการ') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($templates as $template)
                                        <tr>
                                            <td class="fw-semibold">
                                                {{ $template->name }}
                                                @if($template->legacy_contract_setting_id)
                                                    <span class="mkt-badge mkt-badge-slate ms-1">
                                                        {{ __('เดิม #') }}{{ $template->legacy_contract_setting_id }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="mkt-badge mkt-badge-sky">
                                                    {{ __($docTypes[$template->doc_type] ?? $template->doc_type) }}
                                                </span>
                                            </td>
                                            <td class="mkt-num">
                                                @if($template->currentVersion)
                                                    <span class="mkt-badge mkt-badge-teal">v{{ $template->currentVersion->version_no }}</span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="text-center mkt-num">{{ $template->versions_count ?? 0 }}</td>
                                            <td>
                                                @if($template->is_active)
                                                    <span class="mkt-badge mkt-badge-green">{{ __('ใช้งานอยู่') }}</span>
                                                @else
                                                    <span class="mkt-badge mkt-badge-slate">{{ __('ปิดใช้งาน') }}</span>
                                                @endif
                                            </td>
                                            <td class="mkt-num">{{ $template->updated_at ? btDate($template->updated_at, 'd/m/Y H:i') : '-' }}</td>
                                            <td class="text-end">
                                                <div class="mkt-actions">
                                                    <a class="btn btn-sm btn-outline-primary mkt-action-btn" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('ดูรายละเอียดและประวัติเวอร์ชัน') }}"
                                                        href="{{ route('marketing.templates.show', $template->id) }}">
                                                        <i class="ti ti-eye"></i>
                                                    </a>
                                                    @if($template->currentVersion && $template->currentVersion->file_path)
                                                        <a class="btn btn-sm mkt-btn-ghost mkt-action-btn" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('ดาวน์โหลดเวอร์ชันล่าสุด') }}"
                                                            href="{{ signedDownloadUrl('marketing.templates.versions.download', $template->currentVersion->id) }}">
                                                            <i class="ti ti-download"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @include('partials.pagination', ['paginator' => $templates])
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
