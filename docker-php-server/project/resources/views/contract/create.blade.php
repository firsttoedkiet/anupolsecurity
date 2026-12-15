{{ Form::open(['route' => 'contract.store', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
{{ Form::hidden('party', $party) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{ Form::label('User', __('User'), ['class' => 'form-label']) }}
            {!! Form::select('user', $users, null, ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('contract', __('Contract'), ['class' => 'form-label']) }}
            {{ Form::textarea('contract', $contract, ['class' => 'form-control  mb-2', 'placeholder' => __('Enter contract'), 'id' => 'contract_sec']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('attachments', __('Attachment'), ['class' => 'form-label']) }}
            {{ Form::file('attachments[]', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'multiple' => true]) }}
            <small class="text-muted">{{ __('PDF, JPG, PNG — ไฟล์ละไม่เกิน :size MB — เลือกได้หลายไฟล์ (สูงสุด :max ไฟล์)', ['size' => number_format((int) config('contract.attachments_max_kb') / 1024, 1, '.', ''), 'max' => \App\Services\ContractService::MAX_CONTRACT_ATTACHMENTS]) }}</small>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">{{ __('Close') }}</button>
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}



<script>
    ckediter('#contract_sec');
</script>
