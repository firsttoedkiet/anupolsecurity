@extends('layouts.app')

@section('page-title')
    {{ __('Calibration history record') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('calibration-history.index') }}">{{ __('Calibration history record') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('Calibration history record') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('calibration-history.print', ['calibration_history' => $calibrationHistory->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit calibration history'))
                            <a href="{{ route('calibration-history.edit', $calibrationHistory->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-3">{{ __('calibration history department') }}</dt>
                        <dd class="col-sm-9">{{ $calibrationHistory->department ?: '-' }}</dd>
                        <dt class="col-sm-3">{{ __('calibration history page no') }}</dt>
                        <dd class="col-sm-9">{{ $calibrationHistory->page_no ?: '-' }}</dd>
                        <dt class="col-sm-3">{{ __('calibration history equipment type') }}</dt>
                        <dd class="col-sm-9">{{ $calibrationHistory->equipment_type ?: '-' }}</dd>
                        <dt class="col-sm-3">{{ __('calibration history equipment name') }}</dt>
                        <dd class="col-sm-9">{{ $calibrationHistory->equipment_name ?: '-' }}</dd>
                    </dl>
                    <h6 class="mb-2">{{ __('calibration history col date') }} / {{ __('calibration history col code') }} …</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('calibration history col date') }}</th>
                                    <th>{{ __('calibration history col code') }}</th>
                                    <th>{{ __('calibration history col brand') }}</th>
                                    <th>{{ __('calibration history col registration') }}</th>
                                    <th>{{ __('calibration history col price') }}</th>
                                    <th>{{ __('calibration history col acquisition') }}</th>
                                    <th>{{ __('calibration history col stationed') }}</th>
                                    <th>{{ __('calibration history col payment') }}</th>
                                    <th>{{ __('calibration history col changes') }}</th>
                                    <th>{{ __('calibration history col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($calibrationHistory->rows ?? [] as $r)
                                    <tr>
                                        <td>{{ $r['date'] ?? '' }}</td>
                                        <td>{{ $r['code_no'] ?? '' }}</td>
                                        <td>{{ $r['brand_model'] ?? '' }}</td>
                                        <td>{{ $r['registration_no'] ?? '' }}</td>
                                        <td>{{ $r['unit_price_baht'] ?? '' }}</td>
                                        <td>{{ $r['acquisition_method'] ?? '' }}</td>
                                        <td>{{ $r['stationed_at'] ?? '' }}</td>
                                        <td>{{ $r['payment_proof'] ?? '' }}</td>
                                        <td>{{ $r['changes'] ?? '' }}</td>
                                        <td>{{ $r['remarks'] ?? '' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
