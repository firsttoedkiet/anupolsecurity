@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@php
    $isEdit = isset($entry) && $entry;
@endphp

@section('page-title')
    {{ __('day off title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('day-off.index') }}">{{ __('day off title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('day-off.user.show', array_merge(['user' => $assignee->id], request()->only(['page', 'doff_type', 'doff_from', 'doff_to']))) }}">{{ $assignee->name }}</a></li>
        <li class="breadcrumb-item active">{{ $isEdit ? __('Edit') : __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ $isEdit ? __('day off edit entry headline') : __('day off create entry headline') }}</h5>
                        <a href="{{ route('day-off.user.show', array_merge(['user' => $assignee->id], request()->only(['page', 'doff_type', 'doff_from', 'doff_to']))) }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>
                    </div>
                    <small class="text-muted">{{ __('day off assignee label') }}: <strong>{{ $assignee->name }}</strong></small>
                </div>
                <div class="card-body">
                    @if ($isEdit)
                        {!! Form::model($entry, ['route' => ['day-off.entry.update', 'user' => $assignee->id, 'entry' => $entry->id], 'method' => 'PUT']) !!}
                    @else
                        {!! Form::open(['route' => ['day-off.entry.store', 'user' => $assignee->id], 'method' => 'post']) !!}
                    @endif
                    @foreach (['page', 'doff_type', 'doff_from', 'doff_to'] as $_q)
                        @if (request()->filled($_q))
                            <input type="hidden" name="{{ $_q }}" value="{{ request($_q) }}">
                        @endif
                    @endforeach

                    <div class="mb-4">
                        <label class="form-label d-block">{{ __('day off column entry type') }}</label>
                        @php
                            $etype = old(
                                'entry_type',
                                $isEdit ? $entry->entry_type : \App\Models\UserDayOffEntry::ENTRY_SINGLE,
                            );
                        @endphp
                        <div class="form-check form-check-inline">
                            <input type="radio" name="entry_type" id="entry_type_single"
                                value="{{ \App\Models\UserDayOffEntry::ENTRY_SINGLE }}" class="form-check-input js-day-off-type"
                                {{ $etype === \App\Models\UserDayOffEntry::ENTRY_SINGLE ? 'checked' : '' }}>
                            <label class="form-check-label" for="entry_type_single">{{ __('day off type single') }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" name="entry_type" id="entry_type_range"
                                value="{{ \App\Models\UserDayOffEntry::ENTRY_RANGE }}" class="form-check-input js-day-off-type"
                                {{ $etype === \App\Models\UserDayOffEntry::ENTRY_RANGE ? 'checked' : '' }}>
                            <label class="form-check-label" for="entry_type_range">{{ __('day off type range') }}</label>
                        </div>
                        @error('entry_type')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row js-day-off-single mb-3" style="{{ $etype === \App\Models\UserDayOffEntry::ENTRY_RANGE ? 'display:none' : '' }}">
                        <div class="col-md-6">
                            {{ Form::label('off_date', __('day off field off date'), ['class' => 'form-label']) }}
                            {{ Form::date(
                                'off_date',
                                old('off_date', $isEdit && $entry->off_date ? $entry->off_date->format('Y-m-d') : ''),
                                ['class' => 'form-control' . ($errors->has('off_date') ? ' is-invalid' : '')],
                            ) }}
                            @error('off_date')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row js-day-off-range mb-3"
                        style="{{ $etype !== \App\Models\UserDayOffEntry::ENTRY_RANGE ? 'display:none' : '' }}">
                        <div class="col-md-6 mb-3">
                            {{ Form::label('range_start', __('day off field range start'), ['class' => 'form-label']) }}
                            {{ Form::date(
                                'range_start',
                                old(
                                    'range_start',
                                    $isEdit && $entry->range_start ? $entry->range_start->format('Y-m-d') : '',
                                ),
                                ['class' => 'form-control' . ($errors->has('range_start') ? ' is-invalid' : '')],
                            ) }}
                            @error('range_start')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            {{ Form::label('range_end', __('day off field range end'), ['class' => 'form-label']) }}
                            {{ Form::date(
                                'range_end',
                                old('range_end', $isEdit && $entry->range_end ? $entry->range_end->format('Y-m-d') : ''),
                                ['class' => 'form-control' . ($errors->has('range_end') ? ' is-invalid' : '')],
                            ) }}
                            @error('range_end')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        {{ Form::label('note', __('day off column note'), ['class' => 'form-label']) }}
                        {{ Form::textarea('note', old('note', $isEdit ? $entry->note : ''), ['class' => 'form-control', 'rows' => 3]) }}
                        @error('note')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    <a href="{{ route('day-off.user.show', array_merge(['user' => $assignee->id], request()->only(['page', 'doff_type', 'doff_from', 'doff_to']))) }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>

                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const singles = document.querySelectorAll('.js-day-off-type');
    const rowSingle = document.querySelector('.js-day-off-single');
    const rowRange = document.querySelector('.js-day-off-range');

    const entryRange = @json(\App\Models\UserDayOffEntry::ENTRY_RANGE);

    function sync() {
        const sel = document.querySelector('.js-day-off-type:checked');
        const v = sel ? sel.value : 'single';
        if (rowSingle) rowSingle.style.display = v === entryRange ? 'none' : '';
        if (rowRange) rowRange.style.display = v === entryRange ? '' : 'none';
    }

    singles.forEach(function (r) {
        r.addEventListener('change', sync);
    });
    sync();

    document.querySelectorAll('[data-feather]').forEach(function (el) {
        if (window.feather) feather.replace({ target: el });
    });
});
</script>
@endpush

