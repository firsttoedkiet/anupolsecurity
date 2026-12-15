@extends('layouts.app')
@section('page-title')
    {{ __('Create Performance Assessment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('performance-assessment.index') }}">{{ __('Performance Assessment') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'performance-assessment.store', 'method' => 'POST']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create Performance Assessment') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="form-group col-md-6">
                            {{ Form::label('assessment_form_id', __('Assessment Form'), ['class' => 'form-label']) }}
                            {!! Form::select('assessment_form_id', $forms->pluck('name', 'id'), old('assessment_form_id', $forms->first()?->id), [
                                'class' => 'form-control form-select',
                                'id' => 'assessment_form_id',
                                'required' => 'required',
                            ]) !!}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('assessment_date', __('Date'), ['class' => 'form-label']) }}
                            {{ Form::date('assessment_date', old('assessment_date', date('Y-m-d')), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('appraisee_id', __('Appraisee'), ['class' => 'form-label']) }}
                            {!! Form::select('appraisee_id', $guards, old('appraisee_id'), [
                                'class' => 'form-control form-select',
                                'required' => 'required',
                            ]) !!}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('appraiser_id', __('Appraiser'), ['class' => 'form-label']) }}
                            {!! Form::select('appraiser_id', $appraisers, old('appraiser_id', auth()->id()), [
                                'class' => 'form-control form-select',
                                'required' => 'required',
                            ]) !!}
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('position', __('Position'), ['class' => 'form-label']) }}
                            {{ Form::text('position', old('position'), ['class' => 'form-control', 'placeholder' => __('Position')]) }}
                        </div>
                    </div>

                    @foreach ($forms as $form)
                        <div class="form-items-wrapper" id="form-items-{{ $form->id }}" style="display: {{ old('assessment_form_id', $forms->first()?->id) == $form->id ? 'block' : 'none' }};">
                            <h6 class="mb-3">{{ $form->name }}</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">{{ __('No.') }}</th>
                                            <th>{{ __('Title Evaluation') }}</th>
                                            @foreach ($form->ratingLevels as $level)
                                                <th class="text-center" style="min-width: 80px;">{{ $level->name }}</th>
                                            @endforeach
                                            <th style="min-width: 120px;">{{ __('Remarks') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($form->items as $idx => $item)
                                            <tr>
                                                <td class="text-center">{{ $idx + 1 }}</td>
                                                <td>{{ $item->title }}</td>
                                                @foreach ($form->ratingLevels as $level)
                                                    <td class="text-center">
                                                        <input type="radio" name="rating_level_id[{{ $form->id }}][{{ $item->id }}]" value="{{ $level->id }}" class="form-check-input">
                                                    </td>
                                                @endforeach
                                                <td>
                                                    <input type="hidden" name="item_id[{{ $form->id }}][]" value="{{ $item->id }}">
                                                    <input type="text" name="remarks[{{ $form->id }}][{{ $item->id }}]" class="form-control form-control-sm" placeholder="{{ __('Remarks') }}">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach

                    <h6 class="mt-4 mb-2">{{ __('Potential Analysis') }}</h6>
                    <div class="form-group col-md-12 mb-2">
                        {{ Form::label('strengths', __('Strengths or outstanding achievements'), ['class' => 'form-label']) }}
                        {{ Form::textarea('strengths', old('strengths'), ['class' => 'form-control', 'rows' => 2]) }}
                    </div>
                    <div class="form-group col-md-12 mb-2">
                        {{ Form::label('weaknesses', __('Weaknesses that need improvement'), ['class' => 'form-label']) }}
                        {{ Form::textarea('weaknesses', old('weaknesses'), ['class' => 'form-control', 'rows' => 2]) }}
                    </div>
                    <div class="form-group col-md-12 mb-3">
                        {{ Form::label('areas_for_development', __('Areas for further development'), ['class' => 'form-label']) }}
                        {{ Form::textarea('areas_for_development', old('areas_for_development'), ['class' => 'form-control', 'rows' => 2]) }}
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('performance-assessment.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
@push('script-page')
<script>
$(function() {
    function toggleFormSections() {
        var fid = $('#assessment_form_id').val();
        $('.form-items-wrapper').each(function() {
            var $wrap = $(this);
            var isActive = $wrap.attr('id') === 'form-items-' + fid;
            $wrap.toggle(isActive);
            $wrap.find('input, select, textarea').prop('disabled', !isActive);
        });
    }
    $('#assessment_form_id').on('change', toggleFormSections);
    toggleFormSections();
});
</script>
@endpush
