@php
    $c = $contract;
@endphp
<div class="c-title" style="margin-bottom: 2rem;">
    {{ __('สัญญาว่าจ้างรักษาความปลอดภัย', [], 'thai') }}
</div>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4 ec-preamble-meta">
    <div class="flex-shrink-0">
        {{ __('สัญญาเลขที่', [], 'thai') }} {{ $c->contract_no }}
    </div>
    <div class="text-end ec-preamble-meta-right">
        <div class="mb-1">{{ __('ทำที่', [], 'thai') }} {{ $c->contractor_company_name }}</div>
        <div>{{ __('วันที่', [], 'thai') }} {{ \App\Models\SecurityEmploymentContract::thaiDate($c->contract_date) }}</div>
    </div>
</div>
<div class="c-para">
    {{ __('สัญญาฉบับนี้ทำขึ้นระหว่าง', [], 'thai') }} {{ $c->contractor_company_name }}
    {{ __('ตั้งอยู่เลขที่', [], 'thai') }} {{ $c->contractor_address }}
    {{ __('โดย', [], 'thai') }} {{ $c->contractor_rep_name }}
    @if($c->contractor_rep_title) {{ $c->contractor_rep_title }} @endif
    {{ __('ซึ่งต่อไปในสัญญานี้เรียกว่า', [], 'thai') }} “{{ __('ผู้รับจ้าง', [], 'thai') }}” {{ __('ฝ่ายหนึ่ง', [], 'thai') }}
</div>
<div class="c-para">
    {{ __('กับ', [], 'thai') }} {{ $c->employer_name_with_site }}
    {{ __('สำนักงานใหญ่ตั้งอยู่เลขที่', [], 'thai') }} {{ $c->employer_address }}
    {{ __('โดย', [], 'thai') }} {{ $c->employer_rep_name }}
    @if($c->employer_rep_title) {{ $c->employer_rep_title }} @endif
    {{ __('ซึ่งต่อไปในสัญญานี้เรียกว่า', [], 'thai') }} “{{ __('ผู้ว่าจ้าง', [], 'thai') }}”
    {{ __('ฝ่ายหนึ่ง', [], 'thai') }}
</div>
<div class="c-para">
    {{ __('คู่สัญญาทั้งสองฝ่ายได้ตกลงทำสัญญาไว้ต่อกันมีข้อความดังต่อไปนี้', [], 'thai') }}
</div>
