{{-- การ์ดอุปกรณ์ในฟอร์มใบเสนอราคา ใช้ร่วมกันทั้งหน้าสร้างและหน้าแก้ไข: $rows, $stockItems, $showPriceOnPdf --}}
@php
    if (is_array(old('equipment_item'))) {
        $rows = collect(old('equipment_item'))->map(fn ($name, $i) => [
            'item' => $name,
            'stock_item_id' => old('equipment_stock_item_id.' . $i),
            'type' => old('equipment_type.' . $i, 'site'),
            'quantity' => old('equipment_qty_num.' . $i),
            'unit' => old('equipment_unit.' . $i),
            'unit_price' => old('equipment_unit_price.' . $i),
            'remarks' => old('equipment_remarks.' . $i),
        ])->values()->all();
    }
    $rows = $rows ?: [[]];
    // คลังมีของชื่อซ้ำกันได้ ต้องต่อรหัสให้แต่ละตัวเลือกไม่ซ้ำ
    $nameCounts = $stockItems->countBy('name');
    $stockOptions = $stockItems->map(fn ($item) => [
        'id' => $item->id,
        'name' => $item->name,
        'label' => $nameCounts[$item->name] > 1 ? $item->name . ' [#' . $item->id . ']' : $item->name,
        'price' => (float) $item->selling_price,
    ])->values();
@endphp
<div class="card" id="quotation-equipment-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">{{ __('รายการอุปกรณ์ในใบเสนอราคา') }}</h5>
        <button type="button" class="btn btn-sm btn-secondary equipment_clone"><i class="ti ti-plus"></i> {{ __('เพิ่มรายการ') }}</button>
    </div>
    <div class="card-body">
        <p class="text-muted small">{{ __('พิมพ์ค้นชื่อแล้วเลือกจากคลัง ระบบจะเติมราคาขายให้ หากจำนวนยังไม่แน่นอน ให้เว้นจำนวนว่างและพิมพ์ข้อความในช่องหน่วย เช่น ตาม TOR กำหนด') }}</p>
        <div class="table-responsive">
            <table class="table table-bordered" style="min-width: 1080px;">
                <thead>
                    <tr>
                        <th style="width: 55px;">{{ __('ลำดับ') }}</th>
                        <th style="min-width: 240px;">{{ __('รายการอุปกรณ์') }}</th>
                        <th style="width: 150px;">{{ __('ประเภท') }}</th>
                        <th style="width: 90px;">{{ __('จำนวน') }}</th>
                        <th style="width: 140px;">{{ __('หน่วย') }}</th>
                        <th style="width: 130px;">{{ __('ราคาต่อหน่วย (บาท)') }}</th>
                        <th style="width: 130px;" class="text-end">{{ __('ราคารวม (บาท)') }}</th>
                        <th style="width: 170px;">{{ __('หมายเหตุ') }}</th>
                        <th style="width: 45px;"></th>
                    </tr>
                </thead>
                <tbody class="equipment-items">
                    @foreach ($rows as $i => $row)
                        @include('quotation.partials.equipment-row', ['no' => $i + 1, 'row' => $row])
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-end fw-bold">{{ __('รวมมูลค่าอุปกรณ์ทั้งหมด') }}</td>
                        <td class="text-end fw-bold" id="equipment-grand-total">0.00</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <datalist id="quotation-stock-items">
            @foreach ($stockOptions as $option)
                <option value="{{ $option['label'] }}">
            @endforeach
        </datalist>
        <div class="form-check mt-2">
            <input type="hidden" name="show_equipment_price_on_pdf" value="0">
            <input type="checkbox" class="form-check-input" id="show_equipment_price_on_pdf" name="show_equipment_price_on_pdf" value="1" @checked((bool) old('show_equipment_price_on_pdf', $showPriceOnPdf ?? true))>
            <label class="form-check-label" for="show_equipment_price_on_pdf">{{ __('แสดงราคาอุปกรณ์ในเอกสาร PDF') }}</label>
        </div>
        <small class="text-muted">{{ __('มูลค่าอุปกรณ์แสดงแยกตาราง ไม่รวมในยอดค่าบริการรายเดือน') }}</small>
    </div>
</div>

@push('script-page')
<script>
    (function ($) {
        var stock = {};
        @json($stockOptions).forEach(function (item) { stock[item.label] = item; });
        var emptyUnit = @json('ชิ้น');

        function field(row, name) { return row.find('[name="equipment_' + name + '[]"]'); }

        function recalc() {
            var sum = 0;
            $('.equipment-row').each(function (i) {
                var row = $(this);
                var total = Math.round((parseInt(field(row, 'qty_num').val(), 10) || 0) * (parseFloat(field(row, 'unit_price').val()) || 0) * 100) / 100;
                sum += total;
                row.find('.equipment-no').text(i + 1);
                row.find('.equipment-total').text(window.AnupolMoney.format(total));
            });
            $('#equipment-grand-total').text(window.AnupolMoney.format(sum));
        }

        function linkStock(row, item) {
            field(row, 'stock_item_id').val(item ? item.id : '');
            row.find('.equipment-linked').toggleClass('d-none', !item);
        }

        $(document).on('input', '.equipment-row [name="equipment_item[]"]', function () {
            var row = $(this).closest('.equipment-row');
            var item = Object.prototype.hasOwnProperty.call(stock, this.value) ? stock[this.value] : null;
            linkStock(row, item);
            if (!item) return;
            this.value = item.name;
            field(row, 'unit_price').val(item.price);
            if (!(parseInt(field(row, 'qty_num').val(), 10) > 0)) {
                field(row, 'qty_num').val(1);
                field(row, 'unit').val(emptyUnit);
            }
            recalc();
        });
        $(document).on('input change', '.equipment-row [name="equipment_qty_num[]"], .equipment-row [name="equipment_unit_price[]"]', recalc);
        $(document).on('click', '.equipment_remove', function (e) {
            e.preventDefault();
            var row = $(this).closest('.equipment-row');
            if ($('.equipment-row').length > 1) {
                row.remove();
            } else {
                resetRow(row);
            }
            recalc();
        });
        $(document).on('click', '.equipment_clone', function () {
            var row = $('.equipment-row').first().clone();
            row.appendTo('.equipment-items');
            // ช่องเงินของแถวใหม่ต้องผูกตัวจัดรูปแบบก่อน จึงค่อยล้างค่า
            window.AnupolMoney.attach(field(row, 'unit_price')[0]);
            resetRow(row);
            recalc();
            field(row, 'item').trigger('focus');
        });

        function resetRow(row) {
            row.find('input').val('');
            field(row, 'type').val('site');
            field(row, 'unit').val(emptyUnit);
            field(row, 'unit_price').val('0');
            linkStock(row, null);
        }

        $(recalc);
    })(jQuery);
</script>
@endpush
