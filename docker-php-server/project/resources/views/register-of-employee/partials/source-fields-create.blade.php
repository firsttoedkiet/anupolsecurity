@php
    use App\Models\PermanentEmployeeRegister;
@endphp
<div class="mb-3 p-3 rounded border">
    <h6 class="mb-3">{{ __('permanent employee register source section') }}</h6>
    <p class="text-muted small mb-3">{{ __('permanent employee register source hint') }}</p>

    <div class="mb-3">
        <label class="form-label d-block">{{ __('permanent employee register field source') }} <span class="text-danger">*</span></label>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="source_type" id="src_all" value="{{ PermanentEmployeeRegister::SOURCE_ALL }}"
                {{ old('source_type', PermanentEmployeeRegister::SOURCE_ALL) === PermanentEmployeeRegister::SOURCE_ALL ? 'checked' : '' }} required>
            <label class="form-check-label" for="src_all">{{ __('permanent employee register source all') }}</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="source_type" id="src_zone" value="{{ PermanentEmployeeRegister::SOURCE_ZONE }}"
                {{ old('source_type') === PermanentEmployeeRegister::SOURCE_ZONE ? 'checked' : '' }}>
            <label class="form-check-label" for="src_zone">{{ __('permanent employee register source zone') }}</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="source_type" id="src_client" value="{{ PermanentEmployeeRegister::SOURCE_CLIENT }}"
                {{ old('source_type') === PermanentEmployeeRegister::SOURCE_CLIENT ? 'checked' : '' }}>
            <label class="form-check-label" for="src_client">{{ __('permanent employee register source client') }}</label>
        </div>
        @error('source_type')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6" id="wrap_zone" style="display: none;">
            <label class="form-label">{{ __('permanent employee register select zone') }}</label>
            <select name="parameter_zone_id" id="parameter_zone_id" class="form-control @error('parameter_zone_id') is-invalid @enderror">
                <option value="">{{ __('Select') }}</option>
                @foreach ($zones as $z)
                    <option value="{{ $z->id }}" {{ (string) old('parameter_zone_id') === (string) $z->id ? 'selected' : '' }}>
                        {{ $z->name }}
                    </option>
                @endforeach
            </select>
            @error('parameter_zone_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
        <div class="col-md-6" id="wrap_client" style="display: none;">
            <label class="form-label">{{ __('permanent employee register select client') }}</label>
            <select name="client_user_id" id="client_user_id" class="form-control @error('client_user_id') is-invalid @enderror">
                <option value="">{{ __('Select') }}</option>
                @foreach ($clients as $c)
                    <option value="{{ $c->id }}" {{ (string) old('client_user_id') === (string) $c->id ? 'selected' : '' }}>
                        {{ $c->name }}
                    </option>
                @endforeach
            </select>
            @error('client_user_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="mb-3">
        <span class="form-label d-block mb-1">{{ __('permanent employee register heading preview label') }}</span>
        <p id="heading-preview" class="mb-0 fw-semibold text-body">{{ __('permanent employee register print heading all') }}</p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-prefill">
            <i class="ti ti-download"></i> {{ __('permanent employee register load from system') }}
        </button>
        <span id="prefill-status" class="small text-muted"></span>
    </div>
</div>
