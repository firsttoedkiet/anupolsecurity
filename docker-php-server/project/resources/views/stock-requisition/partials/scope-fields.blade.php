{{-- Feedback #24/#25: ประเภทใบเบิกและสัญญาที่อ้างอิง --}}
@php
    $scopeValue = old('requisition_scope', $req?->requisition_scope ?? 'personal');
    $canSiteHere = $canCreateSite || $scopeValue === 'site';
@endphp
<div class="form-group col-md-12">
    <label class="form-label">{{ __('ประเภทใบเบิก') }}</label>
    <div class="d-flex gap-3 flex-wrap">
        @foreach (\App\Models\StockRequisition::$requisitionScopes as $key => $label)
            @if ($key === 'personal' || $canSiteHere)
                <div class="form-check">
                    <input type="radio" class="form-check-input" name="requisition_scope" id="scope_{{ $key }}" value="{{ $key }}" @checked($scopeValue === $key)>
                    <label class="form-check-label" for="scope_{{ $key }}">{{ __($label) }}</label>
                </div>
            @endif
        @endforeach
    </div>
</div>
@if ($canSiteHere)
    <div class="col-12" id="site-reference" @if ($scopeValue !== 'site') style="display:none" @endif>
        <div class="row">
            <div class="form-group col-md-6">
                <label class="form-label" for="site-contract">{{ __('สัญญาจ้าง') }} <span class="text-danger">*</span></label>
                <select name="security_employment_contract_id" id="site-contract" class="form-control form-select">
                    <option value="">{{ __('Select') }}</option>
                    @foreach ($siteContracts as $contract)
                        <option value="{{ $contract->id }}" @selected((string) old('security_employment_contract_id', $req?->security_employment_contract_id) === (string) $contract->id)>{{ $contract->contract_no }} - {{ $contract->employer_company_name }}</option>
                    @endforeach
                </select>
                @error('security_employment_contract_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="form-group col-md-6">
                <label class="form-label" for="site-quotation">{{ __('หรือใบเสนอราคา (กรณียังไม่มีสัญญา)') }}</label>
                <select name="quotation_id" id="site-quotation" class="form-control form-select">
                    <option value="">{{ __('Select') }}</option>
                    @foreach ($siteQuotations as $quotation)
                        <option value="{{ $quotation->id }}" @selected((string) old('quotation_id', $req?->quotation_id) === (string) $quotation->id)>{{ $quotation->quotation_prefix_id ?: '#' . $quotation->id }} - {{ $quotation->customer_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12" id="site-quota" hidden>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('อุปกรณ์ตามสัญญา') }}</th>
                                <th class="text-end">{{ __('ตามสัญญา') }}</th>
                                <th class="text-end">{{ __('เบิกแล้ว') }}</th>
                                <th class="text-end">{{ __('คงเหลือ') }}</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="form-group col-12" id="over-reason-group" @unless ($errors->has('over_contract_reason') || old('over_contract_reason', $req?->over_contract_reason)) hidden @endunless>
                <label class="form-label" for="over-reason">{{ __('เหตุผลที่เบิกเกินสัญญา (ถ้าเกิน)') }}</label>
                <textarea name="over_contract_reason" id="over-reason" rows="2" maxlength="1000" class="form-control @error('over_contract_reason') is-invalid @enderror">{{ old('over_contract_reason', $req?->over_contract_reason) }}</textarea>
                @error('over_contract_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">{{ __('ขอเกินจำนวนหรือนอกรายการสัญญาได้เมื่อระบุเหตุผล และต้องผ่านผู้บริหารอนุมัติก่อนจ่ายของ') }}</div>
            </div>
        </div>
    </div>
@endif
