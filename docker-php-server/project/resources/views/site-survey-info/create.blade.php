@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('Create') }} — {{ __('site survey info title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('site-survey-info.index') }}">{{ __('site survey info title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@php
    $ssiClients = $clients ?? \App\Models\Client::with('users')
        ->where('parent_id', parentId())
        ->orderByDesc('id')
        ->get();
@endphp

@push('script-page')
<script>
    $(document).on('change', '#ssi_client_autofill_id', function () {
        var clientId = $(this).val();
        if (!clientId) return;
        $.getJSON('{{ url('marketing/clients') }}/' + clientId + '/summary-json', function (data) {
            if (data.name) $('input[name="establishment_name"]').val(data.name).removeClass('is-invalid');
            if (data.address) $('textarea[name="location"]').val(data.address).removeClass('is-invalid');
            if (data.contact_person) $('input[name="contact_person"]').val(data.contact_person);
            if (data.contact_phone) $('input[name="contact_phone"]').val(data.contact_phone);
            if (data.authorized_signatory_name) $('input[name="employer_representative"]').val(data.authorized_signatory_name);
            if (data.phone_number && !$('input[name="representative_phone"]').val()) {
                $('input[name="representative_phone"]').val(data.phone_number);
            }
        });
    });

    (function () {
        var form = document.getElementById('ssi_create_form');
        if (!form) return;

        var requiredFields = [
            { name: 'establishment_name', message: 'กรุณาระบุชื่อสถานประกอบการก่อนส่งให้ฝ่ายปฏิบัติการ (OP)' },
            { name: 'location', message: 'กรุณาระบุสถานที่ตั้ง/ที่อยู่ก่อนส่งให้ฝ่ายปฏิบัติการ (OP)' }
        ];

        requiredFields.forEach(function (cfg) {
            var input = form.querySelector('[name="' + cfg.name + '"]');
            if (!input) return;
            var group = input.closest('.mb-3');
            if (group) {
                var label = group.querySelector('label.form-label');
                if (label && !label.querySelector('.ssi-req-mark')) {
                    var mark = document.createElement('span');
                    mark.className = 'text-danger ms-1 ssi-req-mark';
                    mark.textContent = '*';
                    mark.title = 'จำเป็นเมื่อส่งให้ฝ่ายปฏิบัติการ (OP)';
                    label.appendChild(mark);
                }
            }
            input.addEventListener('input', function () {
                if (input.value.trim() !== '') {
                    input.classList.remove('is-invalid');
                    var fb = input.parentElement && input.parentElement.querySelector('.ssi-client-feedback');
                    if (fb) fb.remove();
                }
            });
        });

        var clickedAction = 'submit';
        form.querySelectorAll('button[name="submit_action"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                clickedAction = btn.value || 'submit';
            });
        });

        form.addEventListener('submit', function (e) {
            var action = (e.submitter && e.submitter.value) ? e.submitter.value : clickedAction;
            if (action === 'draft') {
                return;
            }

            var firstInvalid = null;
            requiredFields.forEach(function (cfg) {
                var input = form.querySelector('[name="' + cfg.name + '"]');
                if (!input) return;
                var parent = input.parentElement;
                var existing = parent ? parent.querySelector('.ssi-client-feedback') : null;
                if (existing) existing.remove();

                if (input.value.trim() === '') {
                    input.classList.add('is-invalid');
                    if (parent) {
                        var fb = document.createElement('div');
                        fb.className = 'invalid-feedback d-block ssi-client-feedback';
                        fb.textContent = cfg.message;
                        parent.appendChild(fb);
                    }
                    if (!firstInvalid) firstInvalid = input;
                } else {
                    input.classList.remove('is-invalid');
                }
            });

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
            }
        });
    })();
</script>
@endpush

@section('content')
    {{ Form::open(['route' => 'site-survey-info.store', 'method' => 'POST', 'files' => true, 'id' => 'ssi_create_form']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('Create') }} — {{ __('site survey info title') }}</h5>
                    <span class="small text-muted"><span class="text-danger">*</span> จำเป็นต้องกรอกเมื่อส่งให้ฝ่ายปฏิบัติการ (OP)</span>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <div class="fw-semibold mb-1">{{ __('กรุณาตรวจสอบข้อมูลให้ครบถ้วนก่อนส่งคำขอ') }}</div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">เลือกลูกค้าในระบบ (ดึงข้อมูลอัตโนมัติ)</label>
                        <select name="client_id" id="ssi_client_autofill_id" class="form-control basic-select" data-placeholder="เลือกลูกค้า">
                            <option value="">-- ไม่ระบุ / กรอกเอง --</option>
                            @foreach($ssiClients as $c)
                                <option value="{{ $c->id }}" @selected((string) old('client_id') === (string) $c->id)>
                                    {{ $c->users?->name ?? ('Client #' . $c->id) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @include('site-survey-info.partials.form-fields', ['record' => null])
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <a href="{{ route('site-survey-info.index') }}" class="btn btn-light border">{{ __('Cancel') }}</a>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" name="submit_action" value="draft" id="btn_ssi_save_draft" class="btn btn-outline-secondary btn-rounded" formnovalidate>
                            <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึกร่าง') }}
                        </button>
                        <button type="submit" name="submit_action" value="submit" id="btn_ssi_submit_op" class="btn btn-primary btn-rounded">
                            <i class="ti ti-send me-1"></i>{{ __('ส่งให้ฝ่ายปฏิบัติการ (OP)') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
