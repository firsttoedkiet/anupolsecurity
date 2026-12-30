@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดค่าใช้จ่าย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        @can('manage expense')
            <li class="breadcrumb-item"><a href="{{ route('expense.index') }}">{{ __('Expense') }}</a></li>
        @endcan
        <li class="breadcrumb-item active">{{ __('รายละเอียด') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('รายละเอียดค่าใช้จ่าย') }} #{{ $expense->id }}</h5>
                </div>
                <div class="card-body">
                    @php
                        [$statusLabel, $statusClass] = match (strtolower((string) $expense->approval_status)) {
                            'approve', 'approved' => [__('Approved'), 'bg-success'],
                            'reject', 'rejected' => [__('Reject'), 'bg-danger'],
                            'pending', 'manager_conform' => [__('Pending'), 'bg-warning text-dark'],
                            default => ['-', 'bg-secondary'],
                        };
                    @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">{{ __('Title') }}</th>
                                <td>{{ $expense->title }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Date') }}</th>
                                <td>{{ btDate($expense->date) ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('ประเภทบัญชี') }}</th>
                                <td>{{ \App\Support\AccountTypeCatalog::label($expense->account_type) }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Amount') }}</th>
                                <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($expense->amount)) }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Notes') }}</th>
                                <td>{{ $expense->notes ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Attachment') }}</th>
                                <td>
                                    @if ($expense->attachment)
                                        <a href="{{ Storage::url('upload/expense/' . $expense->attachment) }}" target="_blank">{{ __('View') }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('ผู้ขอ') }}</th>
                                <td>{{ $names[$expense->created_by] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Status') }}</th>
                                <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('ผู้อนุมัติ') }}</th>
                                <td>{{ $names[$expense->approved_by] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('เหตุผลการปฏิเสธ') }}</th>
                                <td>{{ $expense->reject_reason ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
