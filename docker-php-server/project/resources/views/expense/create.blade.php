@php
    $expenseTitleSuggestions = \App\Repositories\ExpenseRepository::suggestedManualExpenseTitles();
@endphp
{{ Form::open(['route' => 'expense.store', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{ Form::label('title', __('title'), ['class' => 'form-label']) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('Enter title'), 'list' => 'expense-title-suggestions-create']) }}
            <datalist id="expense-title-suggestions-create">
                @foreach ($expenseTitleSuggestions as $suggestedTitle)
                    <option value="{{ $suggestedTitle }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="form-group col">
            {{ Form::label('date', __('date'), ['class' => 'form-label']) }}
            {{ Form::date('date', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('amount', __('amount'), ['class' => 'form-label']) }}
            {{ Form::number('amount', null, ['class' => 'form-control', 'placeholder' => __('Enter amount')]) }}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('attachment', __('attachment'), ['class' => 'form-label']) }}
            {{ Form::file('attachment', ['class' => 'form-control']) }}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
            {{ Form::text('notes', null, ['class' => 'form-control', 'placeholder' => __('Enter notes')]) }}
        </div>

    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>

{{ Form::close() }}
