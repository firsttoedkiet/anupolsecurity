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
                                <label for="stock_item_ids" class="form-label">{{ __('สินค้าที่จะนับ') }}</label>
                                <select name="stock_item_ids[]" id="stock_item_ids" class="form-select" multiple size="8">
                                    @foreach ($stockItems as $si)
                                        <option value="{{ $si->id }}" data-warehouse="{{ $si->warehouse_id }}" @selected(in_array($si->id, (array) old('stock_item_ids', [])))>{{ $si->equipment_code }} {{ $si->name }}@if ($si->size) ({{ $si->size }})@endif</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">{{ __('ไม่เลือก = นับทุกรายการในคลัง') }}</small>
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
        var $warehouse = $('#warehouse_id'), $items = $('#stock_item_ids'), $all = $items.find('option').clone();
        function showItems(keepSelected) {
            var chosen = keepSelected ? ($items.val() || []) : [];
            $items.empty().append($all.filter(function () {
                return String($(this).data('warehouse')) === String($warehouse.val());
            }).clone());
            $items.val(chosen);
        }
        $warehouse.on('change', function () { showItems(false); });
        showItems(true);
    });
</script>
@endpush
