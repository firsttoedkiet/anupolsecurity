@extends('layouts.app')
@section('page-title')
    {{ __('รับคืนชุดมือสอง (WH-05)') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รับคืนชุดมือสอง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ __('รายการรับคืนชุดมือสอง') }}</h5>
                    <a href="{{ route('uniform-return.create') }}" class="btn btn-secondary btn-sm text-nowrap">
                        <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('บันทึกรับคืนชุด') }}
                    </a>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('วันที่รับคืน') }}</th>
                                    <th>{{ __('พนักงาน') }}</th>
                                    <th>{{ __('รายการชุด') }}</th>
                                    <th class="text-center">{{ __('จำนวน') }}</th>
                                    <th class="text-end">{{ __('เงินคืน 50%') }}</th>
                                    <th class="text-end">{{ __('ราคาขายมือสอง') }}</th>
                                    <th>{{ __('สถานะบัญชี') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($returns as $ret)
                                    <tr>
                                        <td><span class="fw-semibold">{{ $ret->return_no }}</span></td>
                                        <td>{{ $ret->returned_at?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $ret->guardUser?->name ?? '-' }}</td>
                                        <td>{{ $ret->stockItem?->name ?? '-' }}</td>
                                        <td class="text-center wh-num">{{ $ret->quantity }}</td>
                                        <td class="text-end wh-num">{{ number_format((float) $ret->refund_amount, 2) }}</td>
                                        <td class="text-end wh-num">{{ number_format((float) $ret->resale_price, 2) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $ret->accounting_status === 'settled' ? 'success' : 'warning' }}">
                                                {{ \App\Models\UniformReturn::$accountingStatuses[$ret->accounting_status] ?? $ret->accounting_status }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('uniform-return.show', $ret->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}">
                                                <i data-feather="eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">{{ __('ยังไม่มีรายการรับคืนชุดมือสอง') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $returns->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
