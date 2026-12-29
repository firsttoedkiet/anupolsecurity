@extends('layouts.app')
@include('partials.flatpickr-dmy-form-assets')
@php
use Collective\Html\FormFacade as Form;
$isOpOrAdmin = \App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff(\Auth::user());
@endphp
@section('page-title')
    {{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</li>
    </ul>
@endsection

@section('content')
    <style>
        .ec-table {
            table-layout: fixed;
            width: 100%;
            min-width: 900px;
        }
        .ec-company-name {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            word-break: break-word;
            line-height: 1.45;
            max-height: calc(1.45em * 2);
            cursor: help;
        }
        .ec-company-name:focus-visible {
            outline: 2px solid #0d6efd;
            outline-offset: 2px;
            border-radius: 4px;
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</h5>
                        </div>
                        @if (Gate::check('create security employment contract'))
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('security-employment-contract.create') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('สร้างสัญญา') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <form method="GET" action="{{ route('security-employment-contract.index') }}" class="mb-3">
                        <div class="row g-2 align-items-end flex-wrap">
                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="form-label" for="employment-contract-filter-search">{{ __('ค้นหา') }}</label>
                                <input type="text" name="search" id="employment-contract-filter-search" class="form-control"
                                    value="{{ $filters['search'] }}"
                                    placeholder="{{ __('เลขที่สัญญา / ผู้ว่าจ้าง') }}" maxlength="255" autocomplete="off">
                            </div>
                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label" for="employment-contract-filter-status">{{ __('สถานะ') }}</label>
                                <select name="status" id="employment-contract-filter-status" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>{{ __('ร่าง') }}</option>
                                    <option value="published" {{ ($filters['status'] ?? '') === 'published' ? 'selected' : '' }}>{{ __('เผยแพร่') }}</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label" for="employment-contract-filter-date-from">{{ __('วันที่ทำสัญญา ตั้งแต่') }}</label>
                                <input type="date" name="date_from" id="employment-contract-filter-date-from" class="form-control"
                                    value="{{ $filters['date_from'] }}">
                            </div>
                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label" for="employment-contract-filter-date-to">{{ __('ถึง') }}</label>
                                <input type="date" name="date_to" id="employment-contract-filter-date-to" class="form-control"
                                    value="{{ $filters['date_to'] }}">
                            </div>
                            <div class="col-12 col-md-auto d-flex flex-wrap gap-2 pb-1">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter align-text-bottom"></i> {{ __('ค้นหา') }}
                                </button>
                                <a href="{{ route('security-employment-contract.index') }}" class="btn btn-outline-secondary">{{ __('ล้าง') }}</a>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle ec-table">
                            <thead>
                                <tr>
                                    <th style="width: 16%;">{{ __('เลขที่สัญญา') }}</th>
                                    <th style="width: 30%;">{{ __('ผู้ว่าจ้าง') }}</th>
                                    <th style="width: 12%;">{{ __('วันที่ทำสัญญา') }}</th>
                                    <th style="width: 12%;">{{ __('วันสิ้นสุด') }}</th>
                                    <th style="width: 10%;">{{ __('สถานะ') }}</th>
                                    <th style="width: 20%;">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $row->contract_no }}</td>
                                        <td>
                                            @if (filled($row->employer_company_name))
                                                <div class="ec-company-name"
                                                    title="{{ $row->employer_company_name }}"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    tabindex="0"
                                                    aria-label="{{ $row->employer_company_name }}">
                                                    {{ $row->employer_company_name }}
                                                </div>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ btDate($row->contract_date, 'd/m/Y') }}</td>
                                        <td class="text-nowrap">{{ btDate($row->contract_end_date, 'd/m/Y') }}</td>
                                        <td>
                                            <span class="badge bg-{{ $row->status === 'published' ? 'success' : 'secondary' }}">
                                                {{ $row->status === 'published' ? __('เผยแพร่') : __('ร่าง') }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <a href="{{ route('security-employment-contract.show', encrypt($row->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('security-employment-contract.print', encrypt($row->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                                @if (!$row->isPendingApproval() && !$row->isApprovalLocked() && Gate::check('edit security employment contract'))
                                                    <a href="{{ route('security-employment-contract.edit', encrypt($row->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if ($row->status === 'draft' && !$row->isPendingApproval() && !$row->isApprovalLocked() && Gate::check('delete security employment contract'))
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['security-employment-contract.destroy', encrypt($row->id)], 'class' => 'd-inline js-void-form']) !!}
                                                    <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                    {!! Form::close() !!}
                                                @endif
                                                @if ($isOpOrAdmin && ($row->customer_sign_status ?? '') === 'signed')
                                                    @if (\Illuminate\Support\Facades\Route::has('operations.v24.contract.work.equipment'))
                                                        <a href="{{ route('operations.v24.contract.work.equipment', $row->id) }}"
                                                           class="btn btn-sm btn-warning text-dark rounded-pill py-0 px-2 d-inline-flex align-items-center gap-1"
                                                           data-bs-toggle="tooltip"
                                                           data-bs-placement="top"
                                                           title="{{ __('เบิกอุปกรณ์') }}">
                                                            <i class="ti ti-package"></i><span>{{ __('เบิกอุปกรณ์') }}</span>
                                                        </a>
                                                    @endif
                                                    @if (\Illuminate\Support\Facades\Route::has('operations.v24.contract.work.manpower'))
                                                        <a href="{{ route('operations.v24.contract.work.manpower', $row->id) }}"
                                                           class="btn btn-sm btn-primary rounded-pill py-0 px-2 d-inline-flex align-items-center gap-1"
                                                           data-bs-toggle="tooltip"
                                                           data-bs-placement="top"
                                                           title="{{ __('ขอกำลังพล') }}">
                                                            <i class="ti ti-users"></i><span>{{ __('ขอกำลังพล') }}</span>
                                                        </a>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($items->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $items->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
