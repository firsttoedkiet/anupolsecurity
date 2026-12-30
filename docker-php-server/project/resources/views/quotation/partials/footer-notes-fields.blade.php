@php
    $quotationModel = $quotation ?? null;
    $resolvedNotes = quotationFooterNotes($quotationModel);
    $defaultNotes = quotationFooterNotes(null);
@endphp
<div class="mb-4">
    <label class="form-label fw-bold">{{ __('หมายเหตุท้ายใบเสนอราคา') }} ({{ __('ข้อ') }} 1–4)</label>
    <p class="text-muted small mb-3">{{ __('แก้ไขข้อความที่แสดงท้ายเอกสารใบเสนอราคา — ค่าเริ่มต้นตั้งได้ที่ ตั้งค่าระบบ > ตั้งค่าบริษัท') }}</p>
    @for ($i = 1; $i <= 4; $i++)
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label" for="footer_note_{{ $i }}">{{ __('ข้อ') }} {{ $i }}</label>
                <span>
                    <button type="button" class="btn btn-link btn-sm p-0 me-2" data-note-target="footer_note_{{ $i }}" data-note-value="{{ $defaultNotes[$i] }}">{{ __('ใช้ค่าเริ่มต้น') }}</button>
                    <button type="button" class="btn btn-link btn-sm p-0 text-danger" data-note-target="footer_note_{{ $i }}" data-note-value="">{{ __('ล้าง') }}</button>
                </span>
            </div>
            {!! Form::textarea(
                'footer_note_' . $i,
                old('footer_note_' . $i, $quotationModel ? ($quotationModel->{'footer_note_' . $i} ?? $resolvedNotes[$i]) : $resolvedNotes[$i]),
                ['class' => 'form-control', 'rows' => 2, 'id' => 'footer_note_' . $i, 'maxlength' => 2000]
            ) !!}
        </div>
    @endfor
    <small class="text-muted">{{ __('ข้อที่เว้นว่างจะไม่แสดงในเอกสารใบนี้') }}</small>
</div>
@once
    @push('script-page')
    <script>
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-note-target]');
            if (button) document.getElementById(button.dataset.noteTarget).value = button.dataset.noteValue;
        });
    </script>
    @endpush
@endonce
