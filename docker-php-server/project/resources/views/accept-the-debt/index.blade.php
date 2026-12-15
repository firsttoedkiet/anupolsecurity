@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือยอมรับสภาพหนี้') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รับสภาพหนี้') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('หนังสือยอมรับสภาพหนี้') }}</h5>
                        </div>
                        @if (Gate::check('create accept the debt'))
                        <div class="col-auto">
                            <a href="{{ route('accept-the-debt.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('Create') }}
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่เอกสาร') }}</th>
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('ชื่อผู้รับสภาพหนี้') }}</th>
                                    <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th width="140">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    <tr>
                                        <td>{{ $record->document_no ?? '-' }}</td>
                                        <td>{{ $record->document_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $record->debtor_name ?? '-' }}</td>
                                        <td class="text-end">{{ number_format($record->amount ?? 0, 2) }}</td>
                                        <td>
                                            @if (($record->status ?? 'pending') === 'completed')
                                                <span class="badge bg-success">{{ __('เสร็จสิ้น') }}</span>
                                            @else
                                                <span class="badge bg-warning text-dark">{{ __('รอดำเนินการ') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('accept-the-debt.show', encrypt($record->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('accept-the-debt.print', encrypt($record->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit accept the debt') && ($record->status ?? 'pending') === 'pending')
                                            <a href="{{ route('accept-the-debt.edit', encrypt($record->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete accept the debt') && ($record->status ?? 'pending') === 'pending')
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['accept-the-debt.destroy', encrypt($record->id)], 'class' => 'd-inline']) !!}
                                            <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                            {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($records->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $records->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
