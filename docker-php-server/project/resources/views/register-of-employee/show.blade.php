@extends('layouts.app')
@section('page-title')
    {{ __('permanent employee register title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-employee.index') }}">{{ __('permanent employee register title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php
        use App\Models\PermanentEmployeeRegister as PermEmpReg;
        $printFilters = [];
        if ($entry->source_type === PermEmpReg::SOURCE_ZONE && $entry->parameter_zone_id) {
            $printFilters = ['filter_source' => 'zone', 'filter_zone_id' => $entry->parameter_zone_id];
        } elseif ($entry->source_type === PermEmpReg::SOURCE_CLIENT && $entry->client_user_id) {
            $printFilters = ['filter_source' => 'client', 'filter_client_user_id' => $entry->client_user_id];
        } elseif ($entry->source_type === PermEmpReg::SOURCE_ALL) {
            $printFilters = ['filter_source' => 'all'];
        }
    @endphp
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ $entry->full_name }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @if (Gate::check('manage permanent employee register'))
                            <a href="{{ route('register-of-employee.print', $printFilters) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            <a href="{{ route('register-of-employee.export-excel', $entry->id) }}" class="btn btn-sm btn-outline-success">
                                <i class="ti ti-file-export align-text-bottom"></i> {{ __('Export Excel') }}
                            </a>
                        @endif
                        @if (Gate::check('edit permanent employee register'))
                            <a href="{{ route('register-of-employee.edit', $entry->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <p class="fw-semibold mb-3">{{ $entry->resolvePrintHeadingForRecord() }}</p>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('permanent employee register field source') }}</dt>
                        <dd class="col-sm-8">{{ $entry->displaySourceLabel() }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field date joined') }}</dt>
                        <dd class="col-sm-8">{{ $entry->date_joined?->format('d/m/Y') ?? '-' }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field employee code') }}</dt>
                        <dd class="col-sm-8">{{ $entry->employee_code }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field full name') }}</dt>
                        <dd class="col-sm-8">{{ $entry->full_name }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field domicile') }}</dt>
                        <dd class="col-sm-8">{{ $entry->domicile ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field national id') }}</dt>
                        <dd class="col-sm-8">{{ $entry->national_id ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field position department') }}</dt>
                        <dd class="col-sm-8">{{ $entry->position_department ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field work unit') }}</dt>
                        <dd class="col-sm-8">{{ $entry->work_unit ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field phone') }}</dt>
                        <dd class="col-sm-8">{{ $entry->phone ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('permanent employee register field date left') }}</dt>
                        <dd class="col-sm-8">{{ $entry->date_left?->format('d/m/Y') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
