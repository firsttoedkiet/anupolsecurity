@extends('layouts.app')
@section('page-title')
    {{ __('Quotation') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Quotation') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="card table-card">
            <div class="card-header">
                <div class="row align-items-center g-2">
                    <div class="col">
                        <h5>{{ __('Quotation') }}</h5>
                    </div>
                    @can('create quotation')
                        <div class="col-auto">
                            <a class="btn btn-secondary" href="{{ route('quotation.create') }}" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Create Quotation') }}">
                                <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Quotation') }}
                            </a>
                        </div>
                    @endcan
                </div>
            </div>
            <div class="card-body pt-0">
                <div class="table-responsive">
                    <table class="table table-hover advance-datatable-laravel-page">
                        <thead>
                            <tr>
                                <th>{{ __('ID') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Total Amount') }}</th>
                                @if (Gate::check('edit quotation') || Gate::check('delete quotation') || Gate::check('show quotation'))
                                    <th>{{ __('Action') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($quotations as $item)
                                <tr>
                                    <td>{{ $item->quotation_prefix_id }}</td>
                                    <td>{{ $item->customer_name ?? optional($item->client)->name }}</td>
                                    <td>{{ dateFormat($item->quotation_date) }}</td>
                                    <td>{{ priceFormat(number_format($item->grand_total, 2)) }}</td>
                                    @if (Gate::check('edit quotation') || Gate::check('delete quotation') || Gate::check('show quotation'))
                                        <td>
                                            <div class="cart-action">
                                                @can('show quotation')
                                                    <a class="avtar avtar-xs btn-link-secondary text-info" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Show') }}"
                                                        href="{{ route('quotation.show', encrypt($item->id)) }}"><i data-feather="eye"></i></a>
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Document') }}"
                                                        href="{{ route('quotation.document', encrypt($item->id)) }}" target="_blank"><i data-feather="file-text"></i></a>
                                                    {{-- <a class="avtar avtar-xs btn-link-danger text-danger" data-bs-toggle="tooltip" data-bs-original-title="PDF"
                                                        href="{{ route('quotation.pdf', encrypt($item->id)) }}" target="_blank"><i data-feather="file"></i></a> --}}
                                                @endcan
                                                @can('edit quotation')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('quotation.edit', encrypt($item->id)) }}"><i data-feather="edit"></i></a>
                                                @endcan
                                                @can('delete quotation')
                                                    {!! Form::open(['method' => 'DELETE', 'class' => 'd-inline js-void-form', 'route' => ['quotation.destroy', encrypt($item->id)]]) !!}
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}" href="#"><i data-feather="trash-2"></i></a>
                                                    {!! Form::close() !!}
                                                @endcan
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                    @include('partials.pagination', ['paginator' => $quotations])

            </div>
        </div>
    </div>
</div>
@endsection
