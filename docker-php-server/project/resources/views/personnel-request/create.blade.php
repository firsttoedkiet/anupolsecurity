@extends('layouts.app')

@section('page-title')
    {{ __('Create') }} — {{ __('personnel request menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-request.index') }}">{{ __('personnel request menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@php
    $prClients = $clients ?? \App\Models\Client::with('users')
        ->where('parent_id', parentId())
        ->orderByDesc('id')
        ->get();
@endphp

@push('script-page')
<script>
    $(document).on('change', '#pr_client_autofill_id', function () {
        var clientId = $(this).val();
        var $siteSelect = $('#pr_client_location_id');
        $siteSelect.html('<option value="">-- ไม่ระบุไซต์ --</option>');
        if (!clientId) {
            if ($siteSelect.hasClass('select2-hidden-accessible')) $siteSelect.trigger('change.select2');
            return;
        }
        $.getJSON('{{ url('marketing/clients') }}/' + clientId + '/summary-json', function (data) {
            if (data.name && !$('input[name="requester_department"]').val()) {
                $('input[name="requester_department"]').val(data.name);
            }
            if (Array.isArray(data.locations)) {
                data.locations.forEach(function (loc) {
                    var label = loc.site_name || ('ไซต์ #' + loc.id);
                    $siteSelect.append($('<option>', { value: loc.id, text: label }));
                });
            }
            if ($siteSelect.hasClass('select2-hidden-accessible')) $siteSelect.trigger('change.select2');
        });
    });
</script>
@endpush

@section('content')
    {{ Form::open(['route' => 'personnel-request.store', 'method' => 'POST']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Create') }} — {{ __('personnel request menu') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">เลือกลูกค้าในระบบ (ดึงข้อมูลอัตโนมัติ)</label>
                            <select name="client_id" id="pr_client_autofill_id" class="form-control basic-select" data-placeholder="เลือกลูกค้า">
                                <option value="">-- ไม่ระบุ / กรอกเอง --</option>
                                @foreach($prClients as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('client_id') === (string) $c->id)>
                                        {{ $c->users?->name ?? ('Client #' . $c->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ไซต์งานของลูกค้า</label>
                            <select name="client_location_id" id="pr_client_location_id" class="form-control basic-select" data-placeholder="เลือกไซต์งาน">
                                <option value="">-- ไม่ระบุไซต์ --</option>
                            </select>
                        </div>
                    </div>
                    @include('personnel-request.partials.form-fields', ['personnelRequest' => null])
                </div>
                <div class="card-footer">
                    <a href="{{ route('personnel-request.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
