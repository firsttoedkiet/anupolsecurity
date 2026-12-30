@extends('layouts.app')

@section('page-title')
    {{ __('ใบวางบิล / แจ้งหนี้') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('ใบวางบิล / แจ้งหนี้') }}</li>
@endsection

@section('content')
    @php
        $invoiceNewIndexHasAction = Gate::check('edit invoice-new') || Gate::check('delete invoice-new') || Gate::check('show invoice-new') || Gate::check('create invoice-new');
        $invoiceNewShowBulk = Gate::check('create invoice-new');
    @endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center justify-content-between g-2">
                        <div class="col-auto">
                            <h5>{{ __('ใบวางบิล / แจ้งหนี้') }}</h5>
                        </div>
                        <div class="col-auto d-flex align-items-center gap-3 flex-wrap">
                            @can('create invoice-new')
                                <a class="btn btn-secondary" href="{{ route('invoice-new.create') }}" data-bs-toggle="tooltip" title="{{ __('Create New Invoice') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Invoice') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('invoice-new.index') }}" class="mb-3 invoice-new-filter-form px-3 pt-3">
                        <div class="row g-2 g-xl-3 align-items-end mx-0">
                            @if (\Auth::user()->type !== 'client')
                                <div class="col-12 col-sm-6 col-lg-4 col-xl">
                                    <label for="invoice_new_filter_client" class="form-label">{{ __('Customer') }}</label>
                                    <select name="client_id" id="invoice_new_filter_client" class="form-select invoice-new-filter-client-select">
                                        <option value="" @selected(! request()->filled('client_id'))></option>
                                        @foreach ($clients as $cid => $cname)
                                            @if ($cid !== '')
                                                <option value="{{ $cid }}" @selected(request('client_id') == $cid)>{{ $cname }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="col-6 col-md-4 col-lg-3 col-xl">
                                <label for="invoice_new_filter_status" class="form-label">{{ __('Status') }}</label>
                                <select name="status" id="invoice_new_filter_status" class="form-select">
                                    <option value="" @selected(! request()->filled('status'))>{{ __('All') }}</option>
                                    @foreach (\App\Models\InvoiceNew::$statuses as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}" @selected(request('status') === $statusKey)>{{ $statusLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-4 col-lg-3 col-xl">
                                <label for="invoice_new_filter_date_from" class="form-label">{{ __('Start Date') }}</label>
                                <input type="date" name="date_from" id="invoice_new_filter_date_from" class="form-control"
                                    value="{{ request('date_from') }}">
                            </div>
                            <div class="col-6 col-md-4 col-lg-3 col-xl">
                                <label for="invoice_new_filter_date_to" class="form-label">{{ __('End Date') }}</label>
                                <input type="date" name="date_to" id="invoice_new_filter_date_to" class="form-control"
                                    value="{{ request('date_to') }}">
                            </div>
                            <div class="col-6 col-md-4 col-lg-3 col-xl">
                                <label for="invoice_new_filter_ref_no" class="form-label">{{ __('Ref No') }}</label>
                                <input type="text" name="ref_no" id="invoice_new_filter_ref_no" class="form-control"
                                    value="{{ request('ref_no') }}" placeholder="{{ __('Ref No') }}">
                            </div>
                            <div class="col-12 col-md-auto col-lg-auto d-flex align-items-end gap-2 flex-shrink-0 invoice-new-filter-actions">
                                <button type="submit" class="btn btn-primary text-nowrap">
                                    <i class="ti ti-search align-text-bottom"></i> {{ __('Search') }}
                                </button>
                                <a href="{{ route('invoice-new.index') }}" class="btn btn-outline-secondary text-nowrap">
                                    <i class="ti ti-refresh align-text-bottom"></i> {{ __('Clear') }}
                                </a>
                            </div>
                        </div>
                    </form>
                    @if ($invoiceNewShowBulk)
                        <div class="mb-3 px-3 d-flex flex-wrap align-items-center gap-2">
                            <span class="text-muted small">{{ __('Invoice new bulk hint') }}</span>
                            <button type="button" id="invoice-new-bulk-approve-btn" class="btn btn-success btn-sm">
                                <i class="ti ti-check"></i> {{ __('Invoice new bulk approve selected') }}
                            </button>
                        </div>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($invoiceNewShowBulk)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="invoice-new-bulk-select-all" class="form-check-input"
                                                title="{{ __('Invoice new bulk select pending') }}"
                                                aria-label="{{ __('Invoice new bulk select pending') }}">
                                        </th>
                                    @endif
                                    <th>{{ __('Ref No') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th>{{ __('ไซต์หลัก') }}</th>
                                    <th>{{ __('Invoice Date') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    @if ($invoiceNewIndexHasAction)
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoices as $item)
                                    @php $totals = $item->getTotals(); @endphp
                                    <tr>
                                        @if ($invoiceNewShowBulk)
                                            <td class="text-center">
                                                @if (($item->status ?? 'pending') === 'pending')
                                                    <input type="checkbox" class="form-check-input invoice-new-bulk-cb"
                                                        value="{{ encrypt($item->id) }}"
                                                        aria-label="{{ __('Approve') }}">
                                                @endif
                                            </td>
                                        @endif
                                        <td>{{ $item->ref_no ?? invoiceNewPrefix() . $item->invoice_prefix_id }}</td>
                                        <td>{{ $item->getDisplayCustomerName() }}</td>
                                        <td>{{ $item->client_location_id && trim($item->main_site_label) !== '' ? $item->main_site_label : '—' }}</td>
                                        <td>{{ dateFormatThaiBuddhist($item->invoice_date) }}</td>
                                        <td>
                                            @php $status = $item->status ?? 'pending'; @endphp
                                            <span class="badge bg-{{ $status === 'completed' ? 'success' : 'warning' }}">
                                                {{ \App\Models\InvoiceNew::$statuses[$status] ?? $status }}
                                            </span>
                                        </td>
                                        <td class="text-end wh-num">{{ priceFormat(number_format($totals['total_amount'], 2)) }}</td>
                                        @if ($invoiceNewIndexHasAction)
                                            <td>
                                                <div class="cart-action">
                                                    @can('show invoice-new')
                                                        <a class="avtar avtar-xs btn-link-secondary text-info"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Show') }}"
                                                            href="{{ route('invoice-new.print', encrypt($item->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @can('edit invoice-new')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary"
                                                            data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                            href="{{ route('invoice-new.edit', encrypt($item->id)) }}">
                                                            <i data-feather="edit"></i></a>
                                                    @endcan
                                                    @can('create invoice-new')
                                                        @if (($item->status ?? 'pending') === 'pending')
                                                            <a class="avtar avtar-xs btn-link-success text-success approve-invoice-new"
                                                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Approve') }}"
                                                                data-id="{{ encrypt($item->id) }}" href="#">
                                                                <i data-feather="check-circle"></i></a>
                                                        @endif
                                                    @endcan
                                                    @can('delete invoice-new')
                                                        @if ($item->isPending())
                                                            {!! Form::open(['method' => 'DELETE', 'class' => 'd-inline js-void-form', 'route' => ['invoice-new.destroy', encrypt($item->id)]]) !!}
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
                            <tfoot>
                                <tr class="table-light">
                                    @if ($invoiceNewShowBulk)
                                        <th></th>
                                    @endif
                                    <th scope="row" colspan="5" class="text-end">{{ __('รวมจำนวนเงิน') }}</th>
                                    <th class="text-end wh-num">{{ priceFormat(number_format($invoicesGrandTotal ?? 0, 2)) }}</th>
                                    @if ($invoiceNewIndexHasAction)
                                        <th></th>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $invoices])

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function () {
            function initInvoiceNewClientSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $sel = $('#invoice_new_filter_client');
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
                document.addEventListener('DOMContentLoaded', initInvoiceNewClientSelect2);
            } else {
                initInvoiceNewClientSelect2();
            }

            function initInvoiceNewBulkSelectAll() {
                var master = document.getElementById('invoice-new-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function () {
                    return document.querySelectorAll('input.invoice-new-bulk-cb');
                };
                master.addEventListener('change', function () {
                    boxes().forEach(function (cb) {
                        cb.checked = master.checked;
                    });
                });
                boxes().forEach(function (cb) {
                    cb.addEventListener('change', function () {
                        var list = boxes();
                        var allChecked = list.length > 0;
                        list.forEach(function (b) {
                            if (!b.checked) {
                                allChecked = false;
                            }
                        });
                        master.checked = allChecked;
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initInvoiceNewBulkSelectAll);
            } else {
                initInvoiceNewBulkSelectAll();
            }
        })();
    </script>
    <style>
        .invoice-new-filter-form > .row {
            margin-left: 0;
            margin-right: 0;
        }
        @media (min-width: 992px) {
            .invoice-new-filter-form > .row {
                flex-wrap: nowrap;
            }
            .invoice-new-filter-form > .row > [class*="col-lg"],
            .invoice-new-filter-form > .row > [class*="col-xl"] {
                flex: 1 1 0;
                min-width: 0;
                max-width: none;
            }
            .invoice-new-filter-form .invoice-new-filter-actions {
                flex: 0 0 auto;
                width: auto;
                margin-left: auto;
                padding-bottom: 0.125rem;
            }
        }
        /* Select2 + Bootstrap input-group: ให้กล่องค้นหากับไอคอนอยู่แถวเดียว */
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
    @php($invoiceNewPrintRouteTemplate = route('invoice-new.print', ['id' => '__INVOICE_NEW_ENC_ID__']))
    <script>
        var invoiceNewPrintRouteTemplate = @json($invoiceNewPrintRouteTemplate);

        $(document).on('click', '.approve-invoice-new', function(e) {
            e.preventDefault();
            var id = $(this).attr('data-id');
            var url = "{{ route('invoice-new.approve', ':id') }}".replace(':id', id);

            Swal.fire({
                title: '{{ __('Are you sure?') }}',
                text: '{{ __('Are you sure you want to approve this invoice?') }}',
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
                                    var printUrl = invoiceNewPrintRouteTemplate.replace('__INVOICE_NEW_ENC_ID__', id);
                                    window.location.href = printUrl;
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

        $('#invoice-new-bulk-approve-btn').on('click', function(e) {
            e.preventDefault();
            var ids = [];
            $('.invoice-new-bulk-cb:checked').each(function() {
                ids.push($(this).val());
            });
            if (ids.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: '{{ __('Warning') }}',
                    text: '{{ __('Invoice new bulk none selected') }}'
                });
                return;
            }

            Swal.fire({
                title: '{{ __('Are you sure?') }}',
                text: '{{ __('Invoice new bulk approve confirm') }}',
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
                        url: "{{ route('invoice-new.bulk-approve') }}",
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            ids: ids
                        },
                        success: function(response) {
                            if (response.status == 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '{{ __('Success') }}',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                                setTimeout(function() {
                                    window.location.reload();
                                }, 2000);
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
