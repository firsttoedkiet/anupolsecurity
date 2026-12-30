@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Credit note / Tax invoice') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Credit note / Tax invoice') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center justify-content-between g-2">
                        <div class="col-auto">
                            <h5>{{ __('Credit note / Tax invoice') }}</h5>
                        </div>
                        <div class="col-auto d-flex align-items-center gap-3 flex-wrap">
                            <form method="GET" action="{{ route('credit-note-tax-invoice.index') }}" class="m-0">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group doc-index-client-filter-group">
                                        <span class="input-group-text bg-transparent"><i class="ti ti-user"></i></span>
                                        <select name="client_id" id="credit_note_tax_invoice_filter_client" class="form-select" data-bs-toggle="tooltip" title="{{ __('เลือกลูกค้า') }}">
                                            <option value="" @selected(! request()->filled('client_id'))></option>
                                            @foreach ($clients as $cid => $cname)
                                                @if ($cid !== '')
                                                    <option value="{{ $cid }}" {{ request('client_id') == $cid ? 'selected' : '' }}>{{ $cname }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-primary" data-bs-toggle="tooltip" title="{{ __('ค้นหา') }}">
                                        <i class="ti ti-search"></i>
                                    </button>
                                    <a href="{{ route('credit-note-tax-invoice.index') }}" class="btn btn-danger" data-bs-toggle="tooltip" title="{{ __('ล้างค่า') }}">
                                        <i class="ti ti-refresh"></i>
                                    </a>
                                </div>
                            </form>

                            @can('create credit note tax invoice')
                                <a class="btn btn-secondary" href="{{ route('credit-note-tax-invoice.create') }}" data-bs-toggle="tooltip" title="{{ __('Create') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Ref No') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th>{{ __('Receipt Date') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    @if (Gate::check('edit credit note tax invoice') || Gate::check('delete credit note tax invoice') || Gate::check('show credit note tax invoice') || Gate::check('create credit note tax invoice'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($documents as $item)
                                    @php $totals = $item->getTotals(); @endphp
                                    <tr>
                                        <td>{{ $item->ref_no ?? 'CN' . $item->credit_note_prefix_id }}</td>
                                        <td>{{ $item->getDisplayCustomerName() }}</td>
                                        <td>{{ dateFormat($item->receipt_date) }}</td>
                                        <td>
                                            @php $status = $item->status ?? 'pending'; @endphp
                                            <span class="badge bg-{{ $status === 'completed' ? 'success' : 'warning' }}">
                                                {{ \App\Models\CreditNoteTaxInvoice::$statuses[$status] ?? $status }}
                                            </span>
                                        </td>
                                        <td class="text-end wh-num">{{ priceFormat(number_format($totals['total_amount'], 2)) }}</td>
                                        @if (Gate::check('edit credit note tax invoice') || Gate::check('delete credit note tax invoice') || Gate::check('show credit note tax invoice') || Gate::check('create credit note tax invoice'))
                                            <td>
                                                <div class="cart-action">
                                                    @can('show credit note tax invoice')
                                                        <a class="avtar avtar-xs btn-link-secondary text-info"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Show') }}"
                                                            href="{{ route('credit-note-tax-invoice.show', encrypt($item->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @can('edit credit note tax invoice')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('credit-note-tax-invoice.edit', encrypt($item->id)) }}">
                                                            <i data-feather="edit"></i></a>
                                                    @endcan
                                                    @can('create credit note tax invoice')
                                                        @if ($item->isPending())
                                                            <a class="avtar avtar-xs btn-link-success text-success approve-credit-note-tax-invoice"
                                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Approve') }}"
                                                                data-id="{{ encrypt($item->id) }}" href="#">
                                                                <i data-feather="check-circle"></i></a>
                                                        @endif
                                                    @endcan
                                                    @can('delete credit note tax invoice')
                                                        @if ($item->isPending())
                                                            {!! Form::open(['method' => 'DELETE', 'class' => 'd-inline js-void-form', 'route' => ['credit-note-tax-invoice.destroy', encrypt($item->id)]]) !!}
                                                            <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Delete') }}" href="#">
                                                                <i data-feather="trash-2"></i></a>
                                                            {!! Form::close() !!}
                                                        @endif
                                                    @endcan
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $documents])

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function () {
            function initCreditNoteTaxInvoiceClientSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $sel = $('#credit_note_tax_invoice_filter_client');
                if (!$sel.length) {
                    return;
                }
                if ($sel.hasClass('select2-hidden-accessible')) {
                    $sel.select2('destroy');
                }
                $sel.select2({
                    width: '100%',
                    placeholder: @json(__('-- เลือกลูกค้าทั้งหมด --')),
                    allowClear: true,
                    dropdownParent: $sel.closest('form'),
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initCreditNoteTaxInvoiceClientSelect2);
            } else {
                initCreditNoteTaxInvoiceClientSelect2();
            }
        })();
    </script>
    <style>
        .doc-index-client-filter-group {
            flex-wrap: nowrap;
            align-items: stretch;
            min-width: 260px;
        }
        .doc-index-client-filter-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }
        .doc-index-client-filter-group > .select2-container .select2-selection--single {
            height: 100%;
            min-height: 2.5rem;
            display: flex;
            align-items: center;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        .doc-index-client-filter-group .select2-selection__rendered {
            line-height: 1.5;
        }
        .swal2-confirm.swal2-confirm-custom-green {
            background-color: #28a745 !important;
            border-color: #28a745 !important;
        }

        .swal2-confirm.swal2-confirm-custom-green:hover {
            background-color: #218838 !important;
            border-color: #1e7e34 !important;
        }
    </style>
    <script>
        $(document).on('click', '.approve-credit-note-tax-invoice', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var url = "{{ route('credit-note-tax-invoice.approve', ':id') }}".replace(':id', id);

            Swal.fire({
                title: '{{ __('Are you sure?') }}',
                text: '{{ __('Are you sure you want to approve this document?') }}',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{ __('Yes, approve it!') }}',
                cancelButtonText: '{{ __('Cancel') }}',
                buttonsStyling: true,
                customClass: {
                    confirmButton: 'swal2-confirm-custom-green'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'PUT'
                        },
                        success: function(response) {
                            if (response.status == 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '{{ __('Success') }}',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                setTimeout(function() {
                                    location.reload();
                                }, 1500);
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '{{ __('Error') }}',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            var msg = '{{ __('Something went wrong') }}';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                icon: 'error',
                                title: '{{ __('Error') }}',
                                text: msg
                            });
                        }
                    });
                }
            });
        });
    </script>
@endpush
