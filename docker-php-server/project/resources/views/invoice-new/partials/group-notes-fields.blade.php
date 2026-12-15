<div class="row g-2 mb-2">
    <div class="col-md-6">
        <label class="form-label">{{ __('Notes') }}</label>
        @if (!empty($namePrefix))
            {{ Form::text($namePrefix . '[notes]', $notesValue ?? null, array_merge([
                'class' => 'form-control',
                'data-group-field' => 'notes',
                'placeholder' => 'เช่น ปฏิบัติงาน วันที่ 1-28 ก.พ.69',
            ], $inputAttrs ?? [])) }}
        @else
            <input type="text" class="form-control" data-group-field="notes"
                placeholder="เช่น ปฏิบัติงาน วันที่ 1-28 ก.พ.69"
                @foreach ($inputAttrs ?? [] as $attrKey => $attrVal) {{ $attrKey }}="{{ $attrVal }}" @endforeach
                @if (!empty($disabled)) disabled @endif>
        @endif
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('บันทึกเพิ่มเติม') }}</label>
        @if (!empty($namePrefix))
            {{ Form::text($namePrefix . '[notes_extra]', $notesExtraValue ?? null, array_merge([
                'class' => 'form-control',
                'data-group-field' => 'notes_extra',
                'placeholder' => 'เช่น หมายเหตุเพิ่มเติม / รายละเอียดอื่น',
            ], $inputAttrs ?? [])) }}
        @else
            <input type="text" class="form-control" data-group-field="notes_extra"
                placeholder="เช่น หมายเหตุเพิ่มเติม / รายละเอียดอื่น"
                @foreach ($inputAttrs ?? [] as $attrKey => $attrVal) {{ $attrKey }}="{{ $attrVal }}" @endforeach
                @if (!empty($disabled)) disabled @endif>
        @endif
    </div>
</div>
