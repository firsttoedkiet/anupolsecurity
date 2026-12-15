@php
    $quotationModel = $quotation ?? null;
    $resolvedNotes = quotationFooterNotes($quotationModel);
@endphp
<div class="mb-4">
    <label class="form-label fw-bold">{{ __('หมายเหตุท้ายใบเสนอราคา') }} ({{ __('ข้อ') }} 1–4)</label>
    <p class="text-muted small mb-3">{{ __('แก้ไขข้อความที่แสดงท้ายเอกสารใบเสนอราคา — ค่าเริ่มต้นตั้งได้ที่ ตั้งค่าระบบ > ตั้งค่าบริษัท') }}</p>
    @for ($i = 1; $i <= 4; $i++)
        <div class="mb-3">
            <label class="form-label">{{ __('ข้อ') }} {{ $i }}</label>
            {!! Form::textarea(
                'footer_note_' . $i,
                old('footer_note_' . $i, $quotationModel ? ($quotationModel->{'footer_note_' . $i} ?? $resolvedNotes[$i]) : $resolvedNotes[$i]),
                ['class' => 'form-control', 'rows' => 2]
            ) !!}
        </div>
    @endfor
</div>
