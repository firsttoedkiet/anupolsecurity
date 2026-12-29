@extends('layouts.app')
@section('page-title')
    {{ __('Invoice') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Invoice') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Invoice') }}</h5>
                        </div>
                        @can('create invoice')
                            <div class="col-auto">
                                <a class="btn btn-secondary" href="{{ route('invoice.create') }}" data-toggle="tooltip"
                                    data-bs-original-title="{{ __('Create New Invoice') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Invoice') }}</a>
                            </div>
                        @endcan

                    </div>
                </div>
                <div class="card-body pt-0">
                    @include('partials.list-search-form', ['action' => route('invoice.index'), 'placeholder' => 'เลขที่ใบวางบิล / ลูกค้า / หมายเหตุ'])
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'id', 'label' => __('ID')])
                                    <th>{{ __('Client') }}</th>
                                    @include('partials.sortable-th', ['col' => 'invoice_date', 'label' => __('Invoice Date')])
                                    @include('partials.sortable-th', ['col' => 'due_date', 'label' => __('Due Date')])
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    @if (Gate::check('edit invoice') || Gate::check('delete invoice') || Gate::check('show invoice'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($Invoices as $item)
                                    @php
                                        $InvoicePaymentData = $item->InvoicePaymentData();
                                    @endphp
                                    <tr>
                                        <td>{{ invoicePrefix() . $item->invoice_prefix_id }} </td>
                                        <td>{{ optional($item->clients)->name ?? '' }} </td>
                                        <td>{{ dateFormat($item->invoice_date) }} </td>
                                        <td>{{ dateFormat($item->due_date) }} </td>
                                        <td>{{ $InvoicePaymentData['total_amount'] }} </td>
                                        <td>{!! $InvoicePaymentData['status'] !!} </td>
                                        @if (Gate::check('edit invoice') || Gate::check('delete invoice') || Gate::check('show invoice'))
                                            <td>
                                                <div class="cart-action">
                                                    @can('show invoice')
                                                        <a class="avtar avtar-xs btn-link-secondary text-info"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Show') }}"
                                                            href="{{ route('invoice.show', encrypt($item->id)) }}"> <i
                                                                data-feather="eye"></i></a>
                                                    @endcan
                                                    @can('edit invoice')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('invoice.edit', encrypt($item->id)) }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endcan
                                                    @can('delete invoice')
                                                        {!! Form::open(['method' => 'DELETE', 'class' => 'd-inline', 'route' => ['invoice.destroy', encrypt($item->id)]]) !!}
                                                        <a class=" avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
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
                    @include('partials.pagination', ['paginator' => $Invoices])

                </div>
            </div>
        </div>
    </div>
@endsection
