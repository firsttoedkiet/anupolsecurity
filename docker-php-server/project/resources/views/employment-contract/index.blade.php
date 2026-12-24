@extends('layouts.app')
@include('partials.flatpickr-dmy-form-assets')
@php
use Collective\Html\FormFacade as Form;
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
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่สัญญา') }}</th>
                                    <th>{{ __('ผู้ว่าจ้าง') }}</th>
                                    <th>{{ __('วันที่ทำสัญญา') }}</th>
                                    <th>{{ __('วันสิ้นสุด') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $row)
                                    <tr>
                                        <td>{{ $row->contract_no }}</td>
                                        <td>{{ \Str::limit($row->employer_company_name, 40) }}</td>
                                        <td>{{ $row->contract_date?->format('d/m/Y') }}</td>
                                        <td>{{ $row->contract_end_date?->format('d/m/Y') }}</td>
                                        <td>
                                            <span class="badge bg-{{ $row->status === 'published' ? 'success' : 'secondary' }}">
                                                {{ $row->status === 'published' ? __('เผยแพร่') : __('ร่าง') }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('security-employment-contract.show', encrypt($row->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('security-employment-contract.print', encrypt($row->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit security employment contract'))
                                                <a href="{{ route('security-employment-contract.edit', encrypt($row->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if ($row->status === 'draft' && Gate::check('delete security employment contract'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['security-employment-contract.destroy', encrypt($row->id)], 'class' => 'd-inline js-void-form']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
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
