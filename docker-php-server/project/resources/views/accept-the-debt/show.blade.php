@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือยอมรับสภาพหนี้') }} - {{ $record->document_no ?? $record->id }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('accept-the-debt.index') }}">{{ __('รับสภาพหนี้') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Show') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ __('หนังสือยินยอมรับสภาพหนี้') }}
                        @if (($record->status ?? 'pending') === 'completed')
                            <span class="badge bg-success ms-2">{{ __('เสร็จสิ้น') }}</span>
                        @else
                            <span class="badge bg-warning text-dark ms-2">{{ __('รอดำเนินการ') }}</span>
                        @endif
                    </h5>
                    <div>
                        @if (Gate::check('edit accept the debt') && ($record->status ?? 'pending') === 'pending')
                        <a href="{{ route('accept-the-debt.edit', encrypt($record->id)) }}" class="btn btn-secondary btn-sm">
                            <i class="ti ti-edit"></i> {{ __('Edit') }}
                        </a>
                        @endif
                        <a href="{{ route('accept-the-debt.print', encrypt($record->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('เลขที่เอกสาร') }}:</strong> {{ $record->document_no ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('วันที่เอกสาร') }}:</strong> {{ $record->document_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ข้อมูลพนักงาน') }}</h6>
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('ชื่อผู้รับสภาพหนี้') }}:</strong> {{ $record->debtor_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('รหัสพนักงาน') }}:</strong> {{ $record->employee_code ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('วันเริ่มงาน') }}:</strong> {{ $record->start_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>{{ __('ประจำหน่วยงาน') }}:</strong> {{ $record->department ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>{{ __('บริษัท') }}:</strong> {{ $record->company_name ?? '-' }}</p>
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('รายละเอียดหนี้') }}</h6>
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <p><strong>{{ __('เรื่อง') }}:</strong> {{ $record->description ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('เหตุเกิดเมื่อวันที่') }}:</strong> {{ $record->incident_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('ค่าเสียหายที่ต้องรับผิดชอบเป็นเงิน') }}:</strong> {{ number_format($record->amount ?? 0, 2) }} {{ __('บาท') }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('Amount in Words') }}:</strong> {{ bahtText($record->amount ?? 0) }}</p>
                        </div>
                    </div>

                    @if ($record->installments->isNotEmpty())
                    <h6 class="mb-2">{{ __('ตารางผ่อนชำระ') }}</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 60px;">{{ __('ลำดับ') }}</th>
                                    <th class="text-center">{{ __('ค่าแรงงวดวันที่') }}</th>
                                    <th class="text-end">{{ __('จำนวนเงิน') }} (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($record->installments as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $item->installment_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="text-end">{{ number_format($item->amount ?? 0, 2) }}</td>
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

@endsection
