{{ Form::model($Contract, ['route' => ['contract.update', encrypt($Contract->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}
{{ Form::hidden('party', $party) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{ Form::label('User', __('User'), ['class' => 'form-label']) }}
            {!! Form::select('user_id', $users, null, ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('contract', __('Contract'), ['class' => 'form-label']) }}
            {{ Form::textarea('contract', null, ['class' => 'form-control  mb-2', 'placeholder' => __('Enter contract'), 'id' => 'contract_sec']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('attachments', __('Attachment'), ['class' => 'form-label']) }}
            {{ Form::file('attachments[]', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'multiple' => true]) }}
            @if ($Contract->attachmentList() !== [])
                <div class="mt-2 small">
                    <strong>{{ __('ไฟล์แนบปัจจุบัน') }}</strong>
                    <ul class="mb-0 ps-3">
                        @foreach ($Contract->attachmentList() as $fn)
                            <li>
                                <a href="{{ Storage::url('upload/contract/' . $fn) }}" target="_blank" class="text-primary">
                                    <i data-feather="file"></i> {{ $fn }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <small class="text-muted">{{ __('PDF, JPG, PNG — ไฟล์ละไม่เกิน :size MB — เลือกเพิ่มได้หลายไฟล์ (รวมแล้วไม่เกิน :max ไฟล์)', ['size' => number_format((int) config('contract.attachments_max_kb') / 1024, 1, '.', ''), 'max' => \App\Services\ContractService::MAX_CONTRACT_ATTACHMENTS]) }}</small>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">{{__('Close')}}</button>
    {{Form::submit(__('Update'),array('class'=>'btn btn-secondary btn-rounded'))}}
</div>
{{ Form::close() }}




<script>
    ckediter('#contract_sec');
</script>
