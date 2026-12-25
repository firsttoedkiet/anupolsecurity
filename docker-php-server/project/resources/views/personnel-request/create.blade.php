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
    <div class="mkt-page">
    {{ Form::open(['route' => 'personnel-request.store', 'method' => 'POST']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card mkt-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);">
                        <i class="ti ti-user-plus me-1 text-primary"></i> {{ __('Create') }} — {{ __('personnel request menu') }}
                    </h5>
                    @if (!empty($linkedContract))
                        <span class="mkt-pill mkt-pill-primary">{{ $linkedContract->contract_no }}</span>
                    @endif
                </div>
                <div class="card-body">
                    @if (!empty($linkedContract))
                        <div class="mkt-section-box-muted mb-3 small d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <i class="ti ti-link me-1 text-primary"></i>
                                <strong>{{ __('อ้างอิงสัญญาจ้าง') }} {{ $linkedContract->contract_no }}</strong>
                                — {{ $linkedContract->employer_company_name ?: '-' }}
                                @if (!empty($linkedSurvey?->shift_info))
                                    | {{ __('กะ') }}: {{ $linkedSurvey->shift_info }}
                                @endif
                            </div>
                            <a href="{{ route('marketing.v24.contract.show', $linkedContract->id) }}" class="btn btn-xs btn-outline-primary bg-white">
                                {{ __('กลับหน้าสัญญา') }}
                            </a>
                        </div>
                        <input type="hidden" name="security_employment_contract_id" value="{{ $linkedContract->id }}">
                        @if (!empty($linkedSurvey))
                            <input type="hidden" name="site_survey_info_id" value="{{ $linkedSurvey->id }}">
                            <input type="hidden" name="shift_info" value="{{ $linkedSurvey->shift_info }}">
                        @endif
                    @endif
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('เลือกลูกค้าในระบบ (ดึงข้อมูลอัตโนมัติ)') }}</label>
                            @php $selectedClientId = old('client_id', $linkedContract->client_id ?? ''); @endphp
                            <select name="client_id" id="pr_client_autofill_id" class="form-control basic-select" data-placeholder="{{ __('เลือกลูกค้า') }}">
                                <option value="">-- {{ __('ไม่ระบุ / กรอกเอง') }} --</option>
                                @foreach($prClients as $c)
                                    <option value="{{ $c->id }}" @selected((string) $selectedClientId === (string) $c->id)>
                                        {{ $c->users?->name ?? ('Client #' . $c->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('ไซต์งานของลูกค้า') }}</label>
                            <select name="client_location_id" id="pr_client_location_id" class="form-control basic-select" data-placeholder="{{ __('เลือกไซต์งาน') }}">
                                <option value="">-- {{ __('ไม่ระบุไซต์') }} --</option>
                            </select>
                        </div>
                    </div>
                    @include('personnel-request.partials.form-fields', ['personnelRequest' => $prefill ?? null])
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="{{ !empty($linkedContract) ? route('marketing.v24.contract.show', $linkedContract->id) : route('personnel-request.index') }}" class="btn btn-light border">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-send me-1"></i> {{ __('Save') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
    </div>
@endsection
