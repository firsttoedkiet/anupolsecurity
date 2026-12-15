@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('vendor_eval_menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('vendor_eval_menu') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('vendor_eval_menu') }}</h5>
                            <p class="small text-muted mb-0">{{ __('vendor_eval_index_hint') }}</p>
                        </div>
                        @if (Gate::check('create vendor evaluation record'))
                            <div class="col-auto">
                                <a href="{{ route('vendor-evaluation-record.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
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
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('vendor_eval_period_from') }}</th>
                                    <th>{{ __('vendor_eval_period_to') }}</th>
                                    <th>{{ __('vendor_eval_report_year') }}</th>
                                    <th width="260">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $r)
                                    <tr>
                                        <td>{{ $r->document_no }}</td>
                                        <td>{{ $r->period_from?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ $r->period_to?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ $r->report_year_label ?: '—' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                <a href="{{ route('vendor-evaluation-record.show', encrypt($r->id)) }}"
                                                    class="avtar avtar-xs btn-link bg-light-success text-success rounded-3 text-decoration-none"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('vendor-evaluation-record.print', encrypt($r->id)) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                                @if (Gate::check('edit vendor evaluation record'))
                                                    <a href="{{ route('vendor-evaluation-record.edit', encrypt($r->id)) }}"
                                                        class="avtar avtar-xs btn-link-secondary text-info" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete vendor evaluation record'))
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['vendor-evaluation-record.destroy', encrypt($r->id)], 'class' => 'd-inline']) !!}
                                                    <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                    {!! Form::close() !!}
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $records->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
