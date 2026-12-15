@extends('layouts.app')
@section('page-title')
    {{ __('Edit Satisfaction Assessment Form') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment-settings.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit Satisfaction Assessment Form') }}: {{ $form->name }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($form, ['route' => ['satisfaction-assessment-settings.update', encrypt($form->id)], 'method' => 'PUT']) }}
                    @include('satisfaction-assessment-settings._form', ['form' => $form])
                    <div class="mt-3">
                        <a href="{{ route('satisfaction-assessment-settings.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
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
$(document).ready(function() {
    $('.item_wrapper').on('click', '.item_clone', function() {
        var $clone = $('.item_list_wrapper .item_list').first().clone();
        $clone.find('input').val('');
        $('.item_list_wrapper').append($clone);
    });
    $('.item_wrapper').on('click', '.item_list_remove', function() {
        if ($('.item_list_wrapper .item_list').length > 1) {
            $(this).closest('.item_list').remove();
        }
    });
    $('.rating_wrapper').on('click', '.rating_clone', function() {
        var $clone = $('.rating_list_wrapper .rating_list').first().clone();
        $clone.find('input').val('');
        $('.rating_list_wrapper').append($clone);
    });
    $('.rating_wrapper').on('click', '.rating_list_remove', function() {
        if ($('.rating_list_wrapper .rating_list').length > 1) {
            $(this).closest('.rating_list').remove();
        }
    });
});
</script>
@endpush
