@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('vendor_selection_menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('vendor_selection_menu') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('vendor_selection_menu') }}</h5>
                            <p class="small text-muted mb-0">{{ __('vendor_selection_index_hint') }}</p>
                        </div>
                        @if (Gate::check('create vendor selection'))
                            <div class="col-auto">
                                <a href="{{ route('vendor-selection.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                        @if (Gate::check('manage vendor selection'))
                            <div class="col-auto">
                                <form method="get" action="{{ route('vendor-selection.report-avl') }}" target="_blank"
                                    class="d-flex flex-wrap align-items-end gap-2">
                                    <div>
                                        <label class="form-label mb-0 small">{{ __('vendor_selection_report_year_filter') }}</label>
                                        <select name="year" class="form-select form-select-sm" style="min-width:11rem">
                                            @for ($off = -5; $off <= 5; $off++)
                                                @php
                                                    $optionCe = $reportYearCe + $off;
                                                    $optionBe = $optionCe + 543;
                                                    $selected = ($optionCe === $reportYearCe);
                                                @endphp
                                                <option value="{{ $optionBe }}" @selected($selected)>{{ __('vendor_selection_year_be_option', ['year' => $optionBe]) }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="ti ti-table-export"></i> {{ __('vendor_selection_report_avl_btn') }}
                                    </button>
                                </form>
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
                                    <th>{{ __('vendor_selection_field_company') }}</th>
                                    <th>{{ __('vendor_selection_field_informant') }}</th>
                                    <th>{{ __('vendor_selection_field_informant_date') }}</th>
                                    <th width="280">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $r)
                                    <tr>
                                        <td>{{ $r->document_no }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($r->company_name, 80) }}</td>
                                        <td>{{ $r->informant_name }}</td>
                                        <td>{{ $r->informant_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                <a href="{{ route('vendor-selection.show', encrypt($r->id)) }}"
                                                    class="avtar avtar-xs btn-link bg-light-success text-success rounded-3 text-decoration-none"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('vendor-selection.print', encrypt($r->id)) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                                @if (Gate::check('edit vendor selection'))
                                                    <a href="{{ route('vendor-selection.edit', encrypt($r->id)) }}"
                                                        class="avtar avtar-xs btn-link-secondary text-info" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete vendor selection'))
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['vendor-selection.destroy', encrypt($r->id)], 'class' => 'd-inline']) !!}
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
