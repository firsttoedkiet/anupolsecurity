@extends('layouts.app')
@section('page-title')
    {{ __('Invoice') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice.create') }}">{{ __('Invoice') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Invoice Edit') }}</li>
@endsection
@push('script-page')
    <script>

        $(document).on('click', '.schedule_remove', function() {
            if ($(this).closest('.card-body').find('.schedule').length > 1) {
                $(this).closest('.schedule').remove();
            }
        });

        $(document).on('click', '.schedule_clone', function() {
            var clonelist = $(this).closest('.card').find('.schedule').first().clone();
            console.log($('.schedule_clone').closest('.card-body'));
            clonelist.find('input').val('');
            clonelist.appendTo('.schedule_results');
            $('.select2-container').remove();
            select2();

        });

        $(document).on('change', 'select[name="client"]', function() {
            let clientId = $(this).val();

            if (clientId) {
                $.ajax({
                    url: '{{ route('client.site') }}',
                    type: 'GET',
                    data: {
                        client_id: clientId
                    },
                    success: function(response) {
                        $('select[name="location[]"]').html(response.location_option);
                        select2();
                    }
                });
            }
        });
    </script>
@endpush
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Invoice') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
            {{ Form::model($Invoice, ['route' => ['invoice.update', encrypt($Invoice->id)], 'method' => 'PUT']) }}
            <div class="card">
                <div class="card-body">
                    <div class="info-group">
                        <div class="row">
                            <div class="form-group col-md-6 col-lg-3">
                                <div class="form-group">
                                    <label for="invoice_id" class="form-label">{{ __('Invoice Number') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text ">
                                            {{ invoicePrefix() }}
                                        </span>
                                        {!! Form::text('invoice_prefix_id', null, [
                                            'class' => 'form-control',
                                            'id' => 'invoice_id',
                                            'placeholder' => 'Enter Invoice Number',
                                            'readonly' => true,
                                        ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="form-group col-md-6 col-lg-3">
                                <label for="property_id" class="form-label">{{ __('Client') }}</label>
                                {!! Form::select('client', $User, null, ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
                            </div>
                            <div class="form-group col-md-6 col-lg-3">
                                <label for="invoice_date" class="form-label">{{ __('Invoice Date') }}</label>
                                {{ Form::date('invoice_date', null, ['class' => 'form-control', 'placeholder' => __('Enter date'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-6 col-lg-3">
                                <label for="due_date" class="form-label">{{ __('Due Date') }}</label>
                                {{ Form::date('due_date', null, ['class' => 'form-control', 'placeholder' => __('Enter date'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-12 col-lg-12">
                                <label for="notes" class="form-label">{{ __('Note') }}</label>
                                {!! Form::textarea('notes', null, [
                                    'class' => 'form-control',
                                    'rows' => 2,
                                    'cols' => 50,
                                    'id' => 'notes',
                                    'placeholder' => 'Enter Notes',
                                ]) !!}

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h4 class="card-title">{{ __('Invoice Items') }}</h4>
                        </div>
                        <div class="col-auto">
                            <a href="javascript:void(0)" class="btn btn-secondary btn-xs schedule_clone float-end">
                                <i class="ti ti-plus"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    @if (!empty($Invoice->InvoiceItems))
                        @foreach ($Invoice->InvoiceItems as $item)
                            <div class="row schedule align-items-center">
                                <div class="form-group col-md-4">
                                    <label for="location" class="form-label">{{ __('location') }}</label>
                                    {!! Form::select('location[]', $ClientLocation, $item->site_id ?? '', ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="amount" class="form-label">{{ __('Amount') }}</label>
                                    {!! Form::number('amount[]', $item->amount ?? 0, ['class' => 'form-control', 'step' => '0.01']) !!}
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="note" class="form-label">{{ __('Description') }}</label>
                                    {!! Form::text('note[]', $item->description ?? null, ['class' => 'form-control']) !!}
                                </div>
                                <div class="col-auto mt-30">
                                    <a href="#!" class="fs-20 text-danger schedule_remove btn-sm"><i
                                            data-feather='trash-2'></i></a>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="row schedule align-items-center">
                            <div class="form-group col-md-4">
                                <label for="location" class="form-label">{{ __('location') }}</label>
                                {!! Form::select('location[]', $ClientLocation, null, ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
                            </div>
                            <div class="form-group col-md-3">
                                <label for="amount" class="form-label">{{ __('Amount') }}</label>
                                {!! Form::number('amount[]', null, ['class' => 'form-control', 'step' => '0.01']) !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="note" class="form-label">{{ __('Description') }}</label>
                                {!! Form::text('note[]', null, ['class' => 'form-control']) !!}
                            </div>
                            <div class="col-auto mt-30">
                                <a href="#!" class="fs-20 text-danger schedule_remove btn-sm"><i
                                        data-feather='trash-2'></i></a>
                            </div>
                        </div>
                    @endif
                    <div class="schedule_results"></div>
                </div>

            </div>
            <div class="col-lg-12 mb-3">
                <div class="group-button text-end">
                    <input class="btn btn-secondary btn-rounded" type="submit">
                </div>

            </div>
            {{ Form::close() }}
        </div>
    </div>
@endsection
