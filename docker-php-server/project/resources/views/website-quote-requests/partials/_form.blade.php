@php
    /** @var \App\Models\WebsiteQuoteRequest|null $quoteRequest */
    $q = $quoteRequest ?? null;
@endphp
<div class="row">
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('หัวข้อ') }} <span class="text-danger">*</span></label>
        {{ Form::text('subject', old('subject', $q?->subject), ['class' => 'form-control' . ($errors->has('subject') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 255]) }}
        @error('subject')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ชื่อ-นามสกุล') }} <span class="text-danger">*</span></label>
        {{ Form::text('name', old('name', $q?->name), ['class' => 'form-control' . ($errors->has('name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 200]) }}
        @error('name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ชื่อหน่วยงาน') }} <span class="text-danger">*</span></label>
        {{ Form::text('company_name', old('company_name', $q?->company_name), ['class' => 'form-control' . ($errors->has('company_name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 200]) }}
        @error('company_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('เบอร์โทรศัพท์') }} <span class="text-danger">*</span></label>
        {{ Form::text('phone', old('phone', $q?->phone), ['class' => 'form-control' . ($errors->has('phone') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 50]) }}
        @error('phone')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ประเภทสถานที่') }} <span class="text-danger">*</span></label>
        {{ Form::text('place_type', old('place_type', $q?->place_type), ['class' => 'form-control' . ($errors->has('place_type') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 120]) }}
        @error('place_type')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('IP (ถ้ามี)') }}</label>
        {{ Form::text('ip_address', old('ip_address', $q?->ip_address), ['class' => 'form-control' . ($errors->has('ip_address') ? ' is-invalid' : ''), 'maxlength' => 45]) }}
        @error('ip_address')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('รายละเอียดเพิ่มเติม') }}</label>
        {{ Form::textarea('message', old('message', $q?->message), ['class' => 'form-control' . ($errors->has('message') ? ' is-invalid' : ''), 'rows' => 5]) }}
        @error('message')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
