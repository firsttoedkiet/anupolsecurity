{{-- Feedback #25: อุปกรณ์ตามสัญญา แยกของหน่วยงาน (จำนวนรวม) กับของติดตัว รปภ. (จำนวนต่อคน) --}}
@php
    $equipmentRows = collect(old('equipment_items', $contract->exists
        ? $contract->equipmentItems->map(fn ($row) => $row->only(['id', 'equipment_scope', 'stock_item_id', 'item_group_code', 'item_name', 'quantity', 'unit', 'is_chargeable_to_guard']))->all()
        : []))->filter(fn ($row) => is_array($row))->values();
    $equipmentStockOptions = $equipmentStockItems->map(fn ($item) => [
        'id' => $item->id,
        'name' => $item->name,
        'label' => $item->equipment_code . ' - ' . $item->documentName(),
        'scope' => $item->effectiveEquipmentScope(),
    ])->values();
    $equipmentText = ['none' => __('ไม่ผูกสินค้า'), 'remove' => __('ลบ'), 'unit' => __('ชิ้น')];
    $equipmentTabs = [
        'site' => [__('อุปกรณ์หน้างาน'), __('จำนวนรวมทั้งหน่วยงาน')],
        'personal' => [__('อุปกรณ์ประจำตัว'), __('จำนวนต่อ รปภ. 1 คน')],
    ];
@endphp
<div class="card mb-3" id="contract-equipment">
    <div class="card-header">
        <h5 class="mb-1"><i class="ti ti-package me-1"></i> {{ __('อุปกรณ์ตามสัญญา') }}</h5>
        <small class="text-muted">{{ __('ใช้คุมจำนวนที่เบิกได้ ถ้าไม่ระบุอุปกรณ์ประจำตัว รปภ. จะเห็นรายการมาตรฐานของบริษัท') }}</small>
    </div>
    <div class="card-body">
        <input type="hidden" name="equipment_items_present" value="1">
        <ul class="nav nav-tabs mb-3" role="tablist">
            @foreach ($equipmentTabs as $scope => [$label, $hint])
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#equipment-{{ $scope }}" role="tab">{{ $label }}</button>
                </li>
            @endforeach
        </ul>
        <div class="tab-content">
            @foreach ($equipmentTabs as $scope => [$label, $hint])
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="equipment-{{ $scope }}" role="tabpanel" data-equipment-scope="{{ $scope }}">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2">
                            <thead>
                                <tr>
                                    <th style="min-width:220px">{{ __('สินค้าในคลัง') }}</th>
                                    <th style="min-width:200px">{{ __('ชื่อที่ระบุในสัญญา') }}</th>
                                    <th style="width:130px">{{ $hint }}</th>
                                    <th style="width:90px">{{ __('หน่วย') }}</th>
                                    @if ($scope === 'personal')
                                        <th class="text-center" style="width:90px">{{ __('คิดเงิน รปภ.') }}</th>
                                    @endif
                                    <th style="width:44px"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-equipment-add>+ {{ __('เพิ่มรายการ') }}</button>
                </div>
            @endforeach
        </div>
    </div>
</div>
@push('script-page')
<script>
    (function () {
        var stock = @json($equipmentStockOptions);
        var rows = @json($equipmentRows);
        var next = 0;
        var text = @json($equipmentText);

        function field(row, name, type, attributes) {
            var input = document.createElement('input');
            input.type = type;
            input.name = 'equipment_items[' + row + '][' + name + ']';
            Object.keys(attributes || {}).forEach(function (key) { input.setAttribute(key, attributes[key]); });
            return input;
        }
        function add(scope, data) {
            data = data || {};
            var pane = document.querySelector('[data-equipment-scope="' + scope + '"]');
            var tr = document.createElement('tr'), index = next++;
            function cell(nodes, className) {
                var td = document.createElement('td');
                if (className) { td.className = className; }
                nodes.forEach(function (node) { td.appendChild(node); });
                tr.appendChild(td);
            }
            var select = document.createElement('select');
            select.name = 'equipment_items[' + index + '][stock_item_id]';
            select.className = 'form-control form-select form-select-sm';
            select.add(new Option(text.none, ''));
            stock.forEach(function (item) {
                if (item.scope === scope || item.scope === 'both' || String(item.id) === String(data.stock_item_id)) {
                    select.add(new Option(item.label, item.id, false, String(item.id) === String(data.stock_item_id)));
                }
            });
            var name = field(index, 'item_name', 'text', { 'class': 'form-control form-control-sm', maxlength: 255 });
            name.value = data.item_name || '';
            select.addEventListener('change', function () {
                var item = stock.find(function (row) { return String(row.id) === select.value; });
                if (item) { name.value = item.name; }
                group.value = '';
            });
            var id = field(index, 'id', 'hidden'), scopeInput = field(index, 'equipment_scope', 'hidden'), group = field(index, 'item_group_code', 'hidden');
            id.value = data.id || '';
            scopeInput.value = scope;
            group.value = data.item_group_code || '';
            cell([id, scopeInput, group, select]);
            cell([name]);
            var quantity = field(index, 'quantity', 'number', { 'class': 'form-control form-control-sm text-end', min: 1, required: '' });
            quantity.value = data.quantity || 1;
            cell([quantity]);
            var unit = field(index, 'unit', 'text', { 'class': 'form-control form-control-sm', maxlength: 50 });
            unit.value = data.unit || text.unit;
            cell([unit]);
            if (scope === 'personal') {
                var off = field(index, 'is_chargeable_to_guard', 'hidden'), on = field(index, 'is_chargeable_to_guard', 'checkbox', { 'class': 'form-check-input' });
                off.value = 0;
                on.value = 1;
                on.checked = data.is_chargeable_to_guard === undefined || ![false, 0, '0'].includes(data.is_chargeable_to_guard);
                cell([off, on], 'text-center');
            }
            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-link text-danger p-0';
            remove.setAttribute('aria-label', text.remove);
            remove.innerHTML = '<i class="ti ti-trash"></i>';
            remove.addEventListener('click', function () { tr.remove(); });
            cell([remove]);
            pane.querySelector('tbody').appendChild(tr);
        }
        rows.forEach(function (row) { add(row.equipment_scope === 'personal' ? 'personal' : 'site', row); });
        document.querySelectorAll('[data-equipment-add]').forEach(function (button) {
            button.addEventListener('click', function () { add(button.closest('[data-equipment-scope]').dataset.equipmentScope); });
        });
    })();
</script>
@endpush
