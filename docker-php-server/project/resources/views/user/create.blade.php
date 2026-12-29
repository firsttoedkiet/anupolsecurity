{{ Form::open(['url' => 'users', 'method' => 'post']) }}
<div class="modal-body">
    <div class="row">
        @if (\Auth::user()->type != 'super admin')
            <div class="form-group col-md-6">
                {{ Form::label('role', __('Assign Role'), ['class' => 'form-label']) }}
                {!! Form::select('role', $userRoles, null, ['class' => 'form-control hidesearch', 'required' => 'required', 'placeholder' => __('Select Role')]) !!}
            </div>
        @endif
        <div class="form-group col-md-6">
            {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter Name'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('email', __('Email'), ['class' => 'form-label']) }}
            {{ Form::text('email', null, ['class' => 'form-control', 'placeholder' => __('Enter email'), 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('password', __('Password'), ['class' => 'form-label']) }}
            {{ Form::password('password', ['class' => 'form-control', 'placeholder' => __('Enter password'), 'required' => 'required', 'minlength' => '8']) }}

        </div>
        <div class="form-group col-md-6">
            {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}
            {{ Form::text('phone_number', null, ['class' => 'form-control', 'placeholder' => __('Enter phone number')]) }}
            <small class="form-text text-muted">{{ __('Please enter the number with country code. e.g., +91XXXXXXXXXX') }}</small>
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('bank_account_number', __('Bank Account Number'), ['class' => 'form-label']) }}
            {{ Form::text('bank_account_number', null, ['class' => 'form-control', 'placeholder' => __('Bank Account Number'), 'maxlength' => 32]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('bank_account_holder', __('Bank Holder Name'), ['class' => 'form-label']) }}
            {{ Form::text('bank_account_holder', null, ['class' => 'form-control', 'placeholder' => __('Enter bank holder name'), 'maxlength' => 191]) }}
        </div>
        <div class="form-group col-12">
            <h6 class="text-muted mb-2">{{ __('Deductions') }}</h6>
        </div>
        <div class="form-group col-md-6">
            <div class="form-check form-switch">
                {{ Form::checkbox('deduct_social_security', 1, old('deduct_social_security', false), ['class' => 'form-check-input', 'id' => 'deduct_social_security']) }}
                {{ Form::label('deduct_social_security', __('Deduct Social Security'), ['class' => 'form-check-label']) }}
            </div>
        </div>
        <div class="form-group col-md-6">
            <div class="form-check form-switch">
                {{ Form::checkbox('deduct_withholding_tax', 1, old('deduct_withholding_tax', false), ['class' => 'form-check-input', 'id' => 'deduct_withholding_tax']) }}
                {{ Form::label('deduct_withholding_tax', __('Deduct Withholding Tax'), ['class' => 'form-check-label']) }}
            </div>
        </div>
        <div class="form-group col-md-12">
            <div class="form-check form-switch">
                {{ Form::checkbox('is_active', 1, old('is_active', true), ['class' => 'form-check-input', 'id' => 'is_active']) }}
                {{ Form::label('is_active', __('Active'), ['class' => 'form-check-label']) }}
            </div>
            <small class="form-text text-muted">{{ __('Inactive users cannot log in to the system') }}</small>
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary ml-10']) }}
</div>
{{ Form::close() }}
