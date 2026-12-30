@extends('layouts.app')
@section('page-title')
    {{ __('Expense') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">

                {{ __('Expense') }}
            </a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Expense List') }}</h5>
                        </div>
                        @if (Gate::check('create expense'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('expense.create') }}" data-title="{{ __('Create Expense') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create Expense') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="row mb-3">
                        <div class="col-12">
                            <form method="GET" action="{{ route('expense.index') }}" class="border rounded-3 p-3 p-md-4 bg-light">
                                <p class="small text-muted mb-3 mb-md-2 fw-semibold">{{ __('Day to day') }}</p>
                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <label for="date_from" class="form-label mb-1">{{ __('Start day') }}</label>
                                        <input type="date" name="date_from" id="date_from"
                                            class="form-control w-100 @error('date_from') is-invalid @enderror"
                                            value="{{ old('date_from', $selectedDateFrom ?? '') }}">
                                        @error('date_from')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-12 col-sm-6 col-xl-3">
                                        <label for="date_to" class="form-label mb-1">{{ __('End day') }}</label>
                                        <input type="date" name="date_to" id="date_to"
                                            class="form-control w-100 @error('date_to') is-invalid @enderror"
                                            value="{{ old('date_to', $selectedDateTo ?? '') }}">
                                        @error('date_to')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-12 col-xl-auto">
                                        <div class="d-grid gap-2 d-sm-flex flex-sm-row flex-sm-wrap">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="ti ti-filter align-text-bottom"></i>
                                                {{ __('Filter') }}
                                            </button>
                                            <a href="{{ route('expense.index') }}" class="btn btn-light">
                                                {{ __('Reset') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <hr class="my-3 text-secondary opacity-25">
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label for="titles" class="form-label mb-1">{{ __('Expense Item') }}</label>
                                        <select name="titles[]" id="titles" class="form-select expense-title-filter" multiple>
                                            @foreach ($expenseTitles as $title)
                                                <option value="{{ $title }}" @selected(in_array($title, old('titles', $selectedTitles ?? []), true))>
                                                    {{ $title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Title') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('ประเภทบัญชี') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    <th>{{ __('Attachment') }}</th>
                                    @if (Gate::check('edit expense') || Gate::check('delete expense'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $expense)
                                    <tr>
                                        <td><a href="{{ route('expense.show', encrypt($expense->id)) }}">{{ $expense->title }}</a></td>
                                        <td>{{ dateFormat($expense->date) }} </td>
                                        <td>{{ \App\Support\AccountTypeCatalog::label($expense->account_type) }}</td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($expense->amount)) }}</td>
                                        <td>
                                            @if ($expense->attachment)
                                                <a href="{{ Storage::url('upload/expense/' . $expense->attachment) }}"
                                                    target="_blank"><i data-feather="file"></i></a>
                                            @endif
                                        </td>
                                        @if (Gate::check('edit expense') || Gate::check('delete expense'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'class' => 'js-void-form', 'route' => ['expense.destroy', encrypt($expense->id)]]) !!}
                                                    @if (Gate::check('edit expense'))
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Edit') }}" href="#"
                                                            data-url="{{ route('expense.edit', encrypt($expense->id)) }}"
                                                            data-title="{{ __('Edit expense') }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete expense'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endif
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th scope="row" colspan="3" class="text-end">{{ __('Total expenses') }}</th>
                                    <th class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($expensesTotalAmount ?? 0)) }}</th>
                                    <th></th>
                                    @if (Gate::check('edit expense') || Gate::check('delete expense'))
                                        <th></th>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $expenses])

                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        var expenseExportUrl = '{{ route('expense.excel-export') }}';

        $(function() {
            if ($.fn.select2) {
                $('.expense-title-filter').select2({
                    width: '100%',
                    placeholder: "{{ __('Select expense items') }}",
                });
            }

            // Override DataTables Excel button action using polling
            var _dtExcelInterval = setInterval(function () {
                if (!$.fn.dataTable || !$.fn.dataTable.isDataTable('.advance-datatable-laravel-page')) return;

                var dt = $('.advance-datatable-laravel-page').DataTable();
                var excelBtn = dt.buttons('.buttons-excel');
                if (!excelBtn || excelBtn.length === 0) return;

                clearInterval(_dtExcelInterval);

                excelBtn.action(function (e, dt2, button, config) {
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }

                    var expenseFilterDateFrom = $('#date_from').val();
                    var expenseFilterDateTo = $('#date_to').val();
                    var expenseFilterTitles = $('#titles').val() || [];
                    var params = new URLSearchParams();
                    if (expenseFilterDateFrom) params.set('date_from', expenseFilterDateFrom);
                    if (expenseFilterDateTo) params.set('date_to', expenseFilterDateTo);
                    expenseFilterTitles.forEach(function(t) { params.append('titles[]', t); });

                    var url = expenseExportUrl + (params.toString() ? '?' + params.toString() : '');
                    var $button = $(button && button.node ? button.node() : button);

                    $button.removeClass('processing dt-button-processing disabled');
                    $button.blur();

                    setTimeout(function () {
                        $button.removeClass('processing dt-button-processing disabled');
                        window.location.href = url;
                    }, 0);

                    return false;
                });
            }, 200);
        });

        $(document).on("change", "#client", function(e) {
            var csrf = $("meta[name=csrf-token]").attr("content");
            var value = $(this).val();
            var action = $(this).data("url");
            $.ajax({
                type: "POST",
                url: "{{ route('client.location') }}",
                data: {
                    _token: csrf,
                    value: value,
                },
                success: function(response) {
                    var html = '';
                    $.each(response.location, function(i, v) {
                        html += '<option value="' + i + '">' + v + '</option>';
                    });
                    $('#location').html(html);
                    $('select').select2();
                },
            });
        });
    </script>
@endpush
