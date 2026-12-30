@extends('layouts.app')

@section('page-title')
    {{ __('purchase_tax page_title_edit') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-tax.index') }}">{{ __('purchase_tax menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($report->id); @endphp
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('purchase_tax page_title_edit') }}</h5>
                            <div class="text-muted small">{{ $report->periodLabelBuddhist() }}</div>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                            <a href="{{ route('purchase-tax.show', $encId) }}" class="btn btn-light btn-sm"><i
                                    class="ti ti-eye"></i> {{ __('View') }}</a>
                            <a href="{{ route('purchase-tax.print', $encId) }}" target="_blank"
                                class="btn btn-outline-secondary btn-sm"><i class="ti ti-printer"></i>
                                {{ __('purchase_tax btn_print') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body border-bottom">
                    {{ Form::model($report, ['route' => ['purchase-tax.update', $encId], 'method' => 'PUT']) }}
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-6">
                            <label class="form-label">{{ __('purchase_tax period_label') }}</label>
                            <div class="d-flex gap-2 flex-wrap">
                                <select name="report_month"
                                    class="form-select @error('report_month') is-invalid @enderror"
                                    style="min-width: 140px;">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}"
                                            {{ (int) old('report_month', $report->report_month) === $m ? 'selected' : '' }}>
                                            {{ __('purchase_tax_month_'.$m) }}</option>
                                    @endfor
                                </select>
                                <select name="report_year"
                                    class="form-select @error('report_year') is-invalid @enderror"
                                    style="min-width: 100px;">
                                    @for ($y = now()->year + 1; $y >= now()->year - 15; $y--)
                                        <option value="{{ $y }}"
                                            {{ (int) old('report_year', $report->report_year) === $y ? 'selected' : '' }}>
                                            {{ $y + 543 }}</option>
                                    @endfor
                                </select>
                            </div>
                            @error('report_month')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            @error('report_year')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">{{ __('purchase_tax notes') }}</label>
                            <textarea name="notes" rows="2"
                                class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $report->notes) }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="table-responsive mt-3">
                        <table class="table table-bordered table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 88px;">{{ __('purchase_tax column_doc_no') }}</th>
                                    <th style="width: 120px;">{{ __('purchase_tax column_tax_id') }}</th>
                                    <th>{{ __('purchase_tax column_vendor') }}</th>
                                    <th style="width: 140px;">{{ __('purchase_tax column_received_date') }}</th>
                                    <th style="width: 110px;" class="text-end">{{ __('purchase_tax column_amount') }}</th>
                                    <th style="width: 100px;" class="text-end">{{ __('purchase_tax column_vat') }}</th>
                                    <th style="width: 90px;" class="text-end">{{ __('purchase_tax column_penalty') }}</th>
                                    <th style="width: 100px;" class="text-end">{{ __('purchase_tax column_wht53') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lines as $i => $row)
                                    <tr>
                                        <td><input type="text" name="lines[{{ $i }}][receipt_no]"
                                                value="{{ old('lines.'.$i.'.receipt_no', $row['receipt_no'] ?? '') }}"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="lines[{{ $i }}][supplier_tax_id]"
                                                value="{{ old('lines.'.$i.'.supplier_tax_id', $row['supplier_tax_id'] ?? '') }}"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="lines[{{ $i }}][supplier_name]"
                                                value="{{ old('lines.'.$i.'.supplier_name', $row['supplier_name'] ?? '') }}"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="date" name="lines[{{ $i }}][document_date]"
                                                value="{{ old('lines.'.$i.'.document_date', $row['document_date'] ?? '') }}"
                                                class="form-control form-control-sm"></td>
                                        <td><input data-money-input type="number" step="0.01" name="lines[{{ $i }}][amount_ex_vat]"
                                                value="{{ old('lines.'.$i.'.amount_ex_vat', $row['amount_ex_vat'] ?? '') }}"
                                                class="form-control form-control-sm text-end"></td>
                                        <td><input data-money-input type="number" step="0.01" name="lines[{{ $i }}][vat_amount]"
                                                value="{{ old('lines.'.$i.'.vat_amount', $row['vat_amount'] ?? '') }}"
                                                class="form-control form-control-sm text-end"></td>
                                        <td><input data-money-input type="number" step="0.01" name="lines[{{ $i }}][penalty]"
                                                value="{{ old('lines.'.$i.'.penalty', $row['penalty'] ?? '') }}"
                                                class="form-control form-control-sm text-end"></td>
                                        <td><input data-money-input type="number" step="0.01" name="lines[{{ $i }}][wht_pnd53]"
                                                value="{{ old('lines.'.$i.'.wht_pnd53', $row['wht_pnd53'] ?? '') }}"
                                                class="form-control form-control-sm text-end"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-muted mt-2 mb-0">{{ __('purchase_tax totals_recomputed_on_save') }}</p>

                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('purchase-tax.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
                @if (Gate::check('edit purchase tax report'))
                    <div class="card-body">
                        <form method="POST" action="{{ route('purchase-tax.import-from-goods-receipts', $encId) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary"
                                onclick="return confirm(@json(__('purchase_tax confirm_import')))"><i
                                    class="ti ti-download"></i>
                                {{ __('purchase_tax btn_import_gr') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
