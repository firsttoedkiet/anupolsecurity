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
            if (data.name) $('input[name="establishment_name"]').val(data.name);
            if (data.address) $('textarea[name="location"]').val(data.address);
            if (data.contact_person) $('input[name="contact_person"]').val(data.contact_person);
            if (data.contact_phone) $('input[name="contact_phone"]').val(data.contact_phone);
            if (data.authorized_signatory_name) $('input[name="employer_representative"]').val(data.authorized_signatory_name);
            if (data.phone_number && !$('input[name="representative_phone"]').val()) {
                $('input[name="representative_phone"]').val(data.phone_number);
            }
        });
    });
</script>
@endpush

@section('content')
    {{ Form::open(['route' => 'site-survey-info.store', 'method' => 'POST', 'files' => true]) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Create') }} — {{ __('site survey info title') }}</h5>
                </div>
                <div class="card-body">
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
                <div class="card-footer">
                    <a href="{{ route('site-survey-info.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
