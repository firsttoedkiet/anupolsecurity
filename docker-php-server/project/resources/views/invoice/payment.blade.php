{{Form::open(array('route'=>array('invoice.payment.store',$invoice_id),'method'=>'post'))}}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{Form::label('payment_date',__('Payment Date'),array('class'=>'form-label'))}}
            {{Form::date('payment_date',date('Y-m-d'),array('class'=>'form-control'))}}
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('amount',__('Amount'),array('class'=>'form-label'))}}
            {{Form::number('amount',$InvoicePaymentData['due_amount1'],array('class'=>'form-control','step'=>'any'))}}
        </div>
        <div class="form-group">
            {{ Form::label('payment_type', __('Payment Method'), array('class' => 'form-label')) }}
            {!! Form::select('payment_type', $paymentMethod, null, array('class' => 'form-control  basic-select hidesearch', 'required' => 'required')) !!}
        </div>
        <div class="form-group ">
            {{Form::label('notes',__('Notes'),array('class'=>'form-label'))}}
            {{Form::textarea('notes',null,array('class'=>'form-control','rows'=>3,'placeholder'=>__('Enter Payment Notes')))}}
        </div>
    </div>
</div>
<div class="modal-footer">

    {{Form::submit(__('Add'),array('class'=>'btn btn-secondary btn-rounded'))}}
</div>
{{ Form::close() }}


