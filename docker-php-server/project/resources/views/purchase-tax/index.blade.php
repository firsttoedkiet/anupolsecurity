@extends('layouts.app')

@section('page-title')
    {{ __('purchase_tax page_title_list') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item active">{{ __('purchase_tax menu_title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('purchase_tax page_title_list') }}</h5>
                        </div>
                        @if (Gate::check('create purchase tax report'))
                            <div class="col-auto">
                                <a href="{{ route('purchase-tax.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('purchase_tax index_col_period') }}</th>
                                    <th class="text-end">{{ __('purchase_tax index_col_lines') }}</th>
                                    <th width="160">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    <tr>
                                        <td>{{ $record->periodLabelBuddhist() }}</td>
                                        <td class="text-end">{{ (int) ($record->lines_count ?? 0) }}</td>
                                        <td>
                                            <a href="{{ route('purchase-tax.show', encrypt($record->id)) }}"
                                                class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i
                                                    data-feather="eye"></i></a>
                                            <a href="{{ route('purchase-tax.print', encrypt($record->id)) }}"
                                                target="_blank" class="avtar avtar-xs btn-link-secondary"
                                                title="{{ __('purchase_tax btn_print') }}"><i
                                                    data-feather="printer"></i></a>
                                            @if (Gate::check('edit purchase tax report'))
                                                <a href="{{ route('purchase-tax.edit', encrypt($record->id)) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete purchase tax report'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['purchase-tax.destroy', encrypt($record->id)], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog"
                                                    title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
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
