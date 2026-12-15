@extends('layouts.app')
@section('page-title')
    {{ __('Edit Contract Clause Setting') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract-settings.index') }}">{{ __('Contract Clause Settings') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit Contract Clause Setting') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($item, ['route' => ['contract-settings.update', encrypt($item->id)], 'method' => 'PUT']) }}
                    @include('contract-settings._form', ['item' => $item])
                    <div class="mt-3">
                        <a href="{{ route('contract-settings.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script-page')
<script>
    ckediter('#contract_sec');
    $(document).ready(function() {
        $('.clause_wrapper').on('click', '.clause_clone', function() {
            var $clone = $('.clause_list_wrapper .clause_list').first().clone();
            $clone.find('input, textarea').val('');
            $('.clause_list_wrapper').append($clone);
        });
        $('.clause_wrapper').on('click', '.clause_list_remove', function() {
            if ($('.clause_list_wrapper .clause_list').length > 1) {
                $(this).closest('.clause_list').remove();
            }
        });
    });
</script>
@endpush
