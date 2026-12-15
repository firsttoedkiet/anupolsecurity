@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือส่งมอบทรัพย์สิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</h5>
                        </div>
                        @if (Gate::check('create asset handover'))
                            <div class="col-auto">
                                <a href="{{ route('asset-handover.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="56">{{ __('No.') }}</th>
                                    <th>{{ __('asset_handover customer_name') }}</th>
                                    <th>{{ __('asset_handover cancellation_date') }}</th>
                                    <th>{{ __('asset_handover employee_name') }}</th>
                                    <th width="160" class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $idx => $row)
                                    @php $encId = encrypt($row->id); @endphp
                                    <tr>
                                        <td>{{ $records->firstItem() + $idx }}</td>
                                        <td>{{ $row->customer_name }}</td>
                                        <td>{{ $row->cancellation_date?->format('d/m/Y') }}</td>
                                        <td>{{ $row->employee_name }}</td>
                                        <td class="text-end">
                                            @if (Gate::check('manage asset handover'))
                                                <a href="{{ route('asset-handover.show', $encId) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('asset-handover.print', $encId) }}"
                                                    target="_blank"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @endif
                                            @if (Gate::check('edit asset handover'))
                                                <a href="{{ route('asset-handover.edit', $encId) }}"
                                                    class="avtar avtar-xs btn-link-secondary"
                                                    title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete asset handover'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['asset-handover.destroy', $encId], 'class' => 'd-inline']) !!}
                                                    <button type="submit" class="avtar avtar-xs btn-link-secondary btn-confirm border-0 bg-transparent text-danger"
                                                        title="{{ __('Delete') }}"><i data-feather="trash"></i></button>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-muted text-center py-4">{{ __('No records found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($records->hasPages())
                        <div class="mt-3">{{ $records->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
