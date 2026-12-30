@php
    $expenseTitleSuggestions = \App\Repositories\ExpenseRepository::suggestedManualExpenseTitles();
    $accountTypeOptions = \App\Support\AccountTypeCatalog::withCurrent($expense->account_type);
@endphp
{{ Form::model($expense, ['route' => ['expense.update', encrypt($expense->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}

<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{ Form::label('title', __('title'), ['class' => 'form-label']) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('Enter title'), 'list' => 'expense-title-suggestions-edit']) }}
            <datalist id="expense-title-suggestions-edit">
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
            {{ Form::label('account_type', __('ประเภทบัญชี'), ['class' => 'form-label']) }}
            {!! Form::select('account_type', ['' => __('— ไม่ระบุ —')] + $accountTypeOptions, null, ['class' => 'form-control form-select']) !!}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('amount', __('amount'), ['class' => 'form-label']) }}
            {{ Form::number('amount', null, ['data-money-input' => '', 'class' => 'form-control', 'placeholder' => __('Enter amount')]) }}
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
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>

{{ Form::close() }}
