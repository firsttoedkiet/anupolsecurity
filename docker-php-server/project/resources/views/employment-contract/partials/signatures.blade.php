@php
    $c = $contract;
    $pdfMode = $pdfMode ?? false;
    $sigSrc = function (?string $path) use ($pdfMode) {
        if ($path === null || $path === '') {
            return null;
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }
        if ($pdfMode) {
            return 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($path));
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    };
@endphp
<div class="mt-5 mb-5" style="page-break-inside: avoid;">
    <div class="mb-5 c-para">
        {{ __('สัญญานี้ทำขึ้นเป็นสองฉบับมีข้อความถูกต้องตรงกันทุกประการ คู่สัญญาทั้งสองฝ่ายได้อ่านและเข้าใจข้อความในสัญญานี้โดยตลอดแล้วจึงได้ลงลายมือชื่อไว้เป็นหลักฐานต่อหน้าพยานพร้อมประทับตราบริษัทฯ และต่างฝ่ายได้ยึดถือไว้ฝ่ายละฉบับ') }}
    </div>

    <p class="mb-3 text-center"><strong>{{ __('พยาน (ฝ่ายละหนึ่งคน)') }}</strong></p>
    <div class="row text-center mw-100 mt-2 pt-3">
        <div class="col-6 mb-5 pb-3">
            @if ($src = $sigSrc($c->employer_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @endif
            <div>{{ __('ลงชื่อ') }}....................................................{{ __('ผู้ว่าจ้าง') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->employer_rep_name }} )</div>
            <div class="mt-1">{{ $c->employer_name_with_site }}</div>
        </div>
        <div class="col-6 mb-5 pb-3">
            @if ($src = $sigSrc($c->contractor_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @endif
            <div>{{ __('ลงชื่อ') }}....................................................{{ __('ผู้รับจ้าง') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->contractor_rep_name }} )</div>
            <div class="mt-1">{{ $c->contractor_company_name }}</div>
        </div>
        <div class="col-6 mb-4">
            @if ($src = $sigSrc($c->employer_witness_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @endif
            <div>{{ __('ลงชื่อ') }}.....................................................{{ __('พยาน (ฝ่ายผู้ว่าจ้าง)') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->employer_witness_name ?: '                                        ' }} )</div>
            <div class="mt-1">{{ $c->employer_name_with_site }}</div>
        </div>
        <div class="col-6 mb-4">
            @if ($src = $sigSrc($c->contractor_witness_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @endif
            <div>{{ __('ลงชื่อ') }}.....................................................{{ __('พยาน (ฝ่ายผู้รับจ้าง)') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->contractor_witness_name ?: '                                        ' }} )</div>
            <div class="mt-1">{{ $c->contractor_company_name }}</div>
        </div>
    </div>
</div>
