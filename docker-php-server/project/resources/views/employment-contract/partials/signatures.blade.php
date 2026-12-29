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
    // ผู้อนุมัติที่ไม่ได้ตั้งลายเซ็น ใช้ชื่อแทนในช่องลงนาม
    $nameFor = fn (string $role) => \App\Services\Marketing\ApproverSignatureService::contractNameInPlaceOfSignature($c, $role);
    $contractorName = $nameFor('contractor');
    $witnessName = $nameFor('contractor_witness');
@endphp
<div class="mt-5 mb-5" style="page-break-inside: avoid;">
    <div class="mb-5 c-para">
        {{ __('สัญญานี้ทำขึ้นเป็นสองฉบับมีข้อความถูกต้องตรงกันทุกประการ คู่สัญญาทั้งสองฝ่ายได้อ่านและเข้าใจข้อความในสัญญานี้โดยตลอดแล้วจึงได้ลงลายมือชื่อไว้เป็นหลักฐานต่อหน้าพยานพร้อมประทับตราบริษัทฯ และต่างฝ่ายได้ยึดถือไว้ฝ่ายละฉบับ', [], 'thai') }}
    </div>

    <p class="mb-3 text-center"><strong>{{ __('พยาน (ฝ่ายละหนึ่งคน)', [], 'thai') }}</strong></p>
    @if ($pdfMode)
        @php
            $signatories = [
                [
                    [$c->employer_signature, __('ผู้ว่าจ้าง', [], 'thai'), $c->employer_rep_name, $c->employer_name_with_site, null],
                    [$c->contractor_signature, __('ผู้รับจ้าง', [], 'thai'), $c->contractor_rep_name, $c->contractor_company_name, $contractorName],
                ],
                [
                    [$c->employer_witness_signature, __('พยาน (ฝ่ายผู้ว่าจ้าง)', [], 'thai'), $c->employer_witness_name, $c->employer_name_with_site, null],
                    [$c->contractor_witness_signature, __('พยาน (ฝ่ายผู้รับจ้าง)', [], 'thai'), $c->contractor_witness_name, $c->contractor_company_name, $witnessName],
                ],
            ];
        @endphp
        <table class="ec-sig-table">
            @foreach ($signatories as $pair)
                <tr>
                    @foreach ($pair as [$path, $role, $name, $company, $signedName])
                        <td>
                            @if ($src = $sigSrc($path))
                                <div><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
                            @elseif ($signedName)
                                <div>{{ $signedName }}</div>
                            @endif
                            <div>{{ __('ลงชื่อ', [], 'thai') }}........................................{{ $role }}</div>
                            <div>( {{ $name ?: '........................................' }} )</div>
                            <div>{{ $company }}</div>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    @else
    <div class="row text-center mw-100 mt-2 pt-3">
        <div class="col-6 mb-5 pb-3">
            @if ($src = $sigSrc($c->employer_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @endif
            <div>{{ __('ลงชื่อ', [], 'thai') }}....................................................{{ __('ผู้ว่าจ้าง', [], 'thai') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->employer_rep_name }} )</div>
            <div class="mt-1">{{ $c->employer_name_with_site }}</div>
        </div>
        <div class="col-6 mb-5 pb-3">
            @if ($src = $sigSrc($c->contractor_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @elseif ($contractorName)
                <div class="mb-2">{{ $contractorName }}</div>
            @endif
            <div>{{ __('ลงชื่อ', [], 'thai') }}....................................................{{ __('ผู้รับจ้าง', [], 'thai') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->contractor_rep_name }} )</div>
            <div class="mt-1">{{ $c->contractor_company_name }}</div>
        </div>
        <div class="col-6 mb-4">
            @if ($src = $sigSrc($c->employer_witness_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @endif
            <div>{{ __('ลงชื่อ', [], 'thai') }}.....................................................{{ __('พยาน (ฝ่ายผู้ว่าจ้าง)', [], 'thai') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->employer_witness_name ?: '                                        ' }} )</div>
            <div class="mt-1">{{ $c->employer_name_with_site }}</div>
        </div>
        <div class="col-6 mb-4">
            @if ($src = $sigSrc($c->contractor_witness_signature))
                <div class="mb-2"><img src="{{ $src }}" alt="" class="ec-sig-img"/></div>
            @elseif ($witnessName)
                <div class="mb-2">{{ $witnessName }}</div>
            @endif
            <div>{{ __('ลงชื่อ', [], 'thai') }}.....................................................{{ __('พยาน (ฝ่ายผู้รับจ้าง)', [], 'thai') }}</div>
            <div class="mt-2 text-center" style="display:inline-block; min-width: 250px;">( {{ $c->contractor_witness_name ?: '                                        ' }} )</div>
            <div class="mt-1">{{ $c->contractor_company_name }}</div>
        </div>
    </div>
    @endif
</div>
