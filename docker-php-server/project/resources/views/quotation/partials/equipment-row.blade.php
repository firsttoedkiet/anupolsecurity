@php
    $row = $row ?? [];
    $rowTotal = round((float) ($row['quantity'] ?? 0) * (float) ($row['unit_price'] ?? 0), 2);
@endphp
<tr class="equipment-row">
    <td class="equipment-no text-center">{{ $no ?? 1 }}</td>
    <td>
        <input type="hidden" name="equipment_stock_item_id[]" value="{{ $row['stock_item_id'] ?? '' }}">
        <input type="text" name="equipment_item[]" value="{{ $row['item'] ?? '' }}" list="quotation-stock-items" maxlength="255"
               class="form-control form-control-sm" placeholder="{{ __('เลือกจากคลังหรือพิมพ์ชื่อ') }}" aria-label="{{ __('รายการอุปกรณ์') }}" autocomplete="off">
        <span class="equipment-linked badge bg-light-success text-success mt-1 {{ empty($row['stock_item_id']) ? 'd-none' : '' }}">{{ __('จากคลัง') }}</span>
    </td>
    <td>
        <select name="equipment_type[]" class="form-control form-control-sm" aria-label="{{ __('ประเภท') }}">
            @foreach (\App\Models\QuotationEquipmentItem::typeLabels() as $key => $label)
                <option value="{{ $key }}" @selected(($row['type'] ?? 'site') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="number" name="equipment_qty_num[]" value="{{ ($row['quantity'] ?? 0) ?: '' }}" min="0" step="1" class="form-control form-control-sm text-end" aria-label="{{ __('จำนวน') }}"></td>
    <td><input type="text" name="equipment_unit[]" value="{{ $row['unit'] ?? 'ชิ้น' }}" maxlength="50" class="form-control form-control-sm" aria-label="{{ __('หน่วย') }}"></td>
    <td><input type="number" name="equipment_unit_price[]" value="{{ $row['unit_price'] ?? 0 }}" data-money-input min="0" step="0.01" class="form-control form-control-sm text-end" aria-label="{{ __('ราคาต่อหน่วย') }}"></td>
    <td class="equipment-total text-end align-middle">{{ number_format($rowTotal, 2) }}</td>
    <td><input type="text" name="equipment_remarks[]" value="{{ $row['remarks'] ?? '' }}" maxlength="500" class="form-control form-control-sm" aria-label="{{ __('หมายเหตุ') }}"></td>
    <td class="text-center"><a href="#!" class="text-danger equipment_remove" aria-label="{{ __('ลบรายการ') }}"><i class="ti ti-trash"></i></a></td>
</tr>
