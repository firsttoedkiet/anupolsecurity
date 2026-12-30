{{-- ค่าว่างที่ส่งไปก่อน ทำให้เอาผู้ร่วมนับออกทั้งหมดได้ --}}
<label for="co_counter_ids" class="form-label">{{ __('ผู้ร่วมตรวจนับ') }}</label>
<input type="hidden" name="co_counter_ids" value="">
<select name="co_counter_ids[]" id="co_counter_ids" class="form-control form-select basic-select" multiple data-placeholder="{{ __('เลือกได้หลายคน') }}">
    @foreach ($users as $userId => $userName)
        <option value="{{ $userId }}" @selected(in_array((int) $userId, array_map('intval', (array) old('co_counter_ids', $selected ?? [])), true))>{{ $userName }}</option>
    @endforeach
</select>
<small class="text-muted">{{ __('แนะนำให้มีผู้ร่วมตรวจนับอย่างน้อย 1 คน ถ้านับคนเดียวเว้นว่างได้ ผู้ดูแลคลังและผู้ตรวจนับเลือกเป็นผู้ร่วมไม่ได้') }}</small>
