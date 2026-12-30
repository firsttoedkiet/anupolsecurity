@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบตรวจนับสต็อก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-count.index') }}">{{ __('ตรวจนับสินค้า') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้างใหม่') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-7 col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('สร้างใบตรวจนับสต็อก (Snapshot ยอดระบบ)') }}</h5>
                </div>
                <form method="POST" action="{{ route('stock-count.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="warehouse_id" class="form-label">{{ __('คลังสินค้า') }} <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select basic-select" required>
                                    <option value="">{{ __('-- เลือกคลัง --') }}</option>
                                    <option value="all" @selected(old('warehouse_id') === 'all')>{{ __('ทุกคลังสินค้า (สร้างใบตรวจนับครบทุกคลัง)') }}</option>
                                    @foreach ($warehouses as $wId => $wName)
                                        <option value="{{ $wId }}" @selected((string) old('warehouse_id') === (string) $wId)>{{ $wName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="count_date" class="form-label">{{ __('วันที่ตรวจนับ') }} <span class="text-danger">*</span></label>
                                <input type="date" id="count_date" name="count_date" class="form-control" value="{{ old('count_date', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-12">
                                <label for="count_time" class="form-label">{{ __('เวลาตัดยอด') }} <span class="text-danger">*</span></label>
                                <input type="time" id="count_time" name="count_time" class="form-control" value="{{ old('count_time', now()->format('H:i')) }}" required>
                                <small class="text-muted">{{ __('ระบบใช้ยอดคงเหลือ ณ เวลานี้เทียบกับผลนับ และเริ่มระงับรับ–จ่ายตั้งแต่เวลานี้') }}</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('ผู้ดูแลคลัง (ห้ามเป็นผู้ตรวจนับเอง)') }}</label>
                                @include('partials.employee-select', [
                                    'name' => 'warehouse_keeper_id',
                                    'id' => 'warehouse_keeper_id',
                                    'users' => $users,
                                    'selected' => old('warehouse_keeper_id'),
                                    'required' => false,
                                ])
                            </div>
                            <div class="col-12">
                                @include('stock-count._co-counters', ['users' => $users])
                            </div>
                            <div class="col-md-6">
                                <label for="cycle_type" class="form-label">{{ __('รอบการตรวจนับ') }}</label>
                                <select name="cycle_type" id="cycle_type" class="form-select">
                                    @foreach (\App\Models\StockCount::$cycleTypes as $cycleKey => $cycleName)
                                        <option value="{{ $cycleKey }}" @selected(old('cycle_type', 'monthly') === $cycleKey)>{{ __($cycleName) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="cycle_label" class="form-label">{{ __('ชื่อรอบ') }}</label>
                                <input type="text" id="cycle_label" name="cycle_label" class="form-control" maxlength="100" value="{{ old('cycle_label') }}">
                                <small class="text-muted">{{ __('เว้นว่างเพื่อใช้ชื่อที่ระบบตั้งให้') }}</small>
                            </div>
                            <div class="col-12">
                                <span class="form-label d-block">{{ __('สินค้าที่จะนับ') }}</span>
                                @php $countScope = old('count_scope', old('stock_item_ids') ? 'selected' : 'all'); @endphp
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="count_scope" id="count_scope_all" value="all" @checked($countScope === 'all')>
                                    <label class="form-check-label" for="count_scope_all">{{ __('นับทุกรายการในคลัง (ทั้งหมด)') }}</label>
                                </div>
                                <div class="form-check" id="count_scope_selected_wrap">
                                    <input class="form-check-input" type="radio" name="count_scope" id="count_scope_selected" value="selected" @checked($countScope === 'selected')>
                                    <label class="form-check-label" for="count_scope_selected">{{ __('เลือกเฉพาะบางรายการ') }}</label>
                                </div>
                                <div class="border rounded p-3 mt-2" id="stock_item_picker" style="display: none;">
                                    <div id="stock_item_tools">
                                        <input type="search" id="stock_item_search" class="form-control mb-2" placeholder="{{ __('ค้นหารหัสสินค้า ชื่อ หรือขนาด...') }}" aria-label="{{ __('ค้นหารหัสสินค้า ชื่อ หรือขนาด...') }}">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                            <button type="button" class="btn btn-outline-primary btn-sm" id="stock_item_select_all">{{ __('เลือกทั้งหมด') }}</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="stock_item_clear">{{ __('ล้างที่เลือก') }}</button>
                                            <span class="small text-muted" id="stock_item_summary" aria-live="polite"></span>
                                        </div>
                                    </div>
                                    <div id="stock_item_message" class="text-muted small"></div>
                                    <div id="stock_item_list" style="max-height: 260px; overflow-y: auto;">
                                        @foreach ($stockItems as $si)
                                            <label class="d-flex align-items-center gap-2 py-2 border-bottom" data-item data-warehouse="{{ $si->warehouse_id }}" data-search="{{ mb_strtolower($si->equipment_code . ' ' . $si->name . ' ' . $si->size) }}">
                                                <input type="checkbox" class="form-check-input mt-0 flex-shrink-0" name="stock_item_ids[]" value="{{ $si->id }}" @checked(in_array($si->id, (array) old('stock_item_ids', [])))>
                                                <span class="flex-grow-1">{{ $si->equipment_code }} {{ $si->name }}@if ($si->size) ({{ $si->size }})@endif</span>
                                                <span class="small text-muted text-nowrap">{{ __('คงเหลือ') }} <span class="wh-num">{{ number_format((float) $si->quantity) }}</span></span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-info mb-0">{{ __('เมื่อถึงเวลาตัดยอด ระบบจะระงับการรับ–จ่ายของคลังนี้จนกว่าจะปิดหรือยกเลิกใบ เพื่อให้ผลนับตรงกับยอด ณ เวลาตัดยอด') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('stock-count.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <button type="submit" class="btn btn-secondary">{{ __('สร้างใบตรวจนับ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script-page')
<script>
    $(function () {
        var $warehouse = $('#warehouse_id'), $picker = $('#stock_item_picker'), $rows = $('#stock_item_list [data-item]');
        var summary = @json(__('เลือกแล้ว :selected / :total รายการ'));
        var messages = {
            noWarehouse: @json(__('กรุณาเลือกคลังสินค้าด้านบนก่อน เพื่อแสดงรายการสินค้าในคลัง')),
            noItem: @json(__('ไม่พบรายการสินค้าในคลังที่เลือก')),
            noMatch: @json(__('ไม่พบสินค้าที่ค้นหา'))
        };

        function inWarehouse() {
            return $rows.filter(function () { return this.dataset.warehouse === String($warehouse.val()); });
        }
        function refresh() {
            var warehouse = $warehouse.val(), all = warehouse === 'all';
            if (all) $('#count_scope_all').prop('checked', true);
            $('#count_scope_selected').prop('disabled', all);
            var picking = $('#count_scope_selected').is(':checked');
            var $mine = inWarehouse(), term = $('#stock_item_search').val().trim().toLowerCase();
            var $shown = $mine.filter(function () { return this.dataset.search.indexOf(term) !== -1; });

            $picker.toggle(picking);
            $rows.addClass('d-none').removeClass('d-flex').find('input').prop('disabled', true);
            $shown.addClass('d-flex').removeClass('d-none');
            // สินค้าที่เลือกไว้แล้วแต่ไม่ตรงคำค้น ยังต้องส่งไปกับฟอร์ม
            if (picking) $mine.find('input').prop('disabled', false);
            $('#stock_item_tools').toggle($mine.length > 0);
            $('#stock_item_message').text(!warehouse ? messages.noWarehouse : (!$mine.length ? messages.noItem : (!$shown.length ? messages.noMatch : '')));
            $('#stock_item_summary').text(summary.replace(':selected', $mine.find('input:checked').length).replace(':total', $mine.length));
        }

        // แสดงชื่อรอบที่ระบบจะตั้งให้ ให้ตรงกับ StockCount::defaultCycleLabel()
        function suggestCycle() {
            var parts = String($('#count_date').val()).split('-'), year = Number(parts[0]) + 543;
            if (parts.length !== 3) return;
            var day = parts[2] + '/' + parts[1] + '/' + year;
            $('#cycle_label').attr('placeholder', {
                monthly: 'ประจำเดือน ' + parts[1] + '/' + year,
                quarterly: 'ไตรมาส ' + Math.ceil(Number(parts[1]) / 3) + '/' + year,
                annual: 'ประจำปี ' + year,
                spot_check: 'สุ่มตรวจ ' + day,
                ad_hoc: 'ตรวจนับพิเศษ ' + day
            }[$('#cycle_type').val()]);
        }
        $('#cycle_type, #count_date').on('change', suggestCycle);
        suggestCycle();

        $warehouse.on('change', function () {
            $rows.find('input').prop('checked', false);
            $('#stock_item_search').val('');
            refresh();
        });
        $('input[name="count_scope"], #stock_item_list input').on('change', refresh);
        $('#stock_item_search').on('input', refresh);
        // เลือกทั้งหมด = เฉพาะรายการที่เห็นอยู่ตามคำค้น
        $('#stock_item_select_all').on('click', function () { $rows.filter('.d-flex').find('input').prop('checked', true); refresh(); });
        $('#stock_item_clear').on('click', function () { inWarehouse().find('input').prop('checked', false); refresh(); });
        refresh();
    });
</script>
@endpush
