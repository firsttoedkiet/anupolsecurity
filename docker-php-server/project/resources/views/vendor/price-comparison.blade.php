@extends('layouts.app')
@section('page-title')
    {{ __('เปรียบเทียบราคาผู้ขาย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('เปรียบเทียบราคาผู้ขาย') }}</li>
    </ul>
@endsection

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('เปรียบเทียบราคาผู้ขาย') }}</h5>
            @if ($canManagePrices)
                <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#vendorItemPriceModal">
                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('บันทึกราคาผู้ขาย') }}
                </button>
            @endif
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('vendor.price-comparison') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="category_id" class="form-label">{{ __('หมวดหมู่') }}</label>
                    <select name="category_id" id="category_id" class="form-select">
                        <option value="">{{ __('ทั้งหมด') }}</option>
                        @foreach ($categories as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="stock_item_id" class="form-label">{{ __('สินค้า') }}</label>
                    <select name="stock_item_id" id="stock_item_id" class="form-control form-select basic-select">
                        <option value="">{{ __('Select') }}</option>
                        @foreach ($stockItems as $id => $name)
                            <option value="{{ $id }}" @selected($stockItem?->id === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="range" class="form-label">{{ __('ช่วงเวลา') }}</label>
                    <select name="range" id="range" class="form-select">
                        @foreach (\App\Services\Warehouse\VendorPriceComparisonService::RANGES as $key => $name)
                            <option value="{{ $key }}" @selected($range === $key)>{{ __($name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary">{{ __('เปรียบเทียบ') }}</button>
                </div>
            </form>
        </div>
    </div>

    @if (!$stockItem)
        <div class="card"><div class="card-body text-center text-muted py-5">{{ __('เลือกสินค้าเพื่อดูราคาของผู้ขายแต่ละราย') }}</div></div>
    @elseif ($summary['vendors'] === [])
        <div class="card"><div class="card-body text-center text-muted py-5">{{ __('ยังไม่มีราคาของสินค้านี้ในช่วงเวลาที่เลือก ลองเลือกช่วงเวลาทั้งหมด หรือบันทึกราคาจากใบเสนอราคา') }}</div></div>
    @else
        <div class="card">
            <div class="card-body">
                <div class="wh-kv-grid">
                    <div class="wh-kv-item">
                        <div class="wh-kv-label">{{ __('ราคาล่าสุดที่ต่ำสุด (บาท)') }}</div>
                        <div class="wh-kv-value wh-num">{{ $summary['lowest_price'] === null ? '-' : number_format($summary['lowest_price'], 2) }}</div>
                        <div class="small text-muted">{{ $summary['best_vendor'] }}</div>
                    </div>
                    <div class="wh-kv-item">
                        <div class="wh-kv-label">{{ __('เฉลี่ยราคาล่าสุดทุกผู้ขาย (บาท)') }}</div>
                        <div class="wh-kv-value wh-num">{{ number_format($summary['avg_price'], 2) }}</div>
                    </div>
                    <div class="wh-kv-item">
                        <div class="wh-kv-label">{{ __('จำนวนผู้ขายที่มีราคา') }}</div>
                        <div class="wh-kv-value wh-num">{{ $summary['vendor_count'] }}</div>
                    </div>
                    <div class="wh-kv-item">
                        <div class="wh-kv-label">{{ __('ต้นทุนในคลัง (บาท)') }}</div>
                        <div class="wh-kv-value wh-num">{{ number_format((float) $stockItem->unit_price, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ $stockItem->documentName() }}</h5>
                <small class="text-muted">{{ __('ราคาต่อหน่วยก่อน VAT') }}</small>
            </div>
            <div class="card-body pt-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('ผู้ขาย') }}</th>
                                <th>{{ __('เครดิตเทอม') }}</th>
                                <th class="text-end">{{ __('ราคาล่าสุด') }}</th>
                                <th class="text-end">{{ __('เทียบครั้งก่อน') }}</th>
                                <th class="text-end">{{ __('ต่ำสุด') }}</th>
                                <th class="text-end">{{ __('สูงสุด') }}</th>
                                <th class="text-end">{{ __('เฉลี่ย') }}</th>
                                <th>{{ __('วันที่ราคาล่าสุด') }}</th>
                                <th class="text-end">{{ __('สั่งซื้อ (ครั้ง)') }}</th>
                                <th>{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($summary['vendors'] as $row)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $row['vendor_name'] }}</div>
                                        <small class="text-muted">{{ $row['vendor_code'] }}</small>
                                        @if (!$row['is_active'])
                                            <span class="badge bg-secondary">{{ __('ปิดใช้งาน') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['credit_terms'] ?: '-' }}</td>
                                    <td class="text-end wh-num text-nowrap">
                                        @if ($row['is_best'])
                                            <span class="badge bg-success">{{ __('ถูกที่สุด') }}</span>
                                        @endif
                                        <strong>{{ number_format($row['latest_price'], 2) }}</strong>
                                    </td>
                                    <td class="text-end wh-num text-nowrap">
                                        @if ($row['change_pct'] === null)
                                            -
                                        @elseif ($row['change_pct'] == 0)
                                            {{ __('คงที่') }}
                                        @else
                                            <span class="{{ $row['change_pct'] > 0 ? 'text-danger' : 'text-success' }}">{{ sprintf('%+.1f%%', $row['change_pct']) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end wh-num">{{ number_format($row['lowest_price'], 2) }}</td>
                                    <td class="text-end wh-num">{{ number_format($row['highest_price'], 2) }}</td>
                                    <td class="text-end wh-num">{{ number_format($row['avg_price'], 2) }}</td>
                                    <td class="wh-num">{{ btDate($row['latest_price_date']) }}</td>
                                    <td class="text-end wh-num">{{ $row['order_count'] }}</td>
                                    <td class="text-nowrap">
                                        @if ($row['vendor_id'] && $canViewVendors)
                                            <a href="{{ route('vendor.show', $row['vendor_id']) }}" class="btn btn-sm btn-outline-secondary">{{ __('ดูผู้ขาย') }}</a>
                                        @endif
                                        @if ($row['vendor_id'] && $row['is_active'] && Gate::check('create purchase order'))
                                            <a href="{{ route('purchase-order.create-from-pr', ['vendor_id' => $row['vendor_id']]) }}" class="btn btn-sm btn-outline-secondary">{{ __('สร้าง PO') }}</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ __('แนวโน้มราคาต่อหน่วย (บาท)') }}</h5>
                @if ($summary['vendor_count'] > count($series))
                    <small class="text-muted">{{ __('แสดง :count รายที่ราคาล่าสุดต่ำสุด รายอื่นดูในตาราง', ['count' => count($series)]) }}</small>
                @endif
            </div>
            <div class="card-body"><div id="vendorPriceTrendChart"></div></div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="mb-0">{{ __('ที่มาของราคา') }}</h5></div>
            <div class="card-body pt-0">
                <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('วันที่') }}</th>
                                <th>{{ __('ผู้ขาย') }}</th>
                                <th class="text-end">{{ __('ราคาต่อหน่วย') }}</th>
                                <th>{{ __('ที่มา') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($observations->reverse() as $row)
                                <tr>
                                    <td class="wh-num">{{ btDate($row['date']) }}</td>
                                    <td>{{ $row['vendor_name'] }}</td>
                                    <td class="text-end wh-num">{{ number_format($row['price'], 2) }}</td>
                                    <td>{{ $row['source'] }}</td>
                                    <td class="text-end">
                                        @if ($canManagePrices && $row['id'] && !$row['purchase_order_id'])
                                            <form method="POST" action="{{ route('vendor.item-price.destroy', $row['id']) }}" onsubmit="return confirm(@js(__('ลบราคานี้?')));">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if ($canManagePrices)
        @include('vendor._item-price-form', ['priceItemId' => $stockItem?->id])
    @endif
@endsection

@push('script-page')
    <script>
        $('#category_id').on('change', function () {
            $('#stock_item_id').val('');
            this.form.submit();
        });
    </script>
    @if ($stockItem && $series !== [])
        <script>
            (function () {
                var series = @json($series), money = function (value) { return AnupolMoney.format(value); };
                function escapeText(value) { return $('<i>').text(value == null ? '' : value).html(); }
                function thaiDate(value) {
                    var d = new Date(value), pad = function (n) { return String(n).padStart(2, '0'); };
                    return pad(d.getUTCDate()) + '/' + pad(d.getUTCMonth() + 1) + '/' + (d.getUTCFullYear() + 543);
                }
                new ApexCharts(document.querySelector('#vendorPriceTrendChart'), {
                    chart: { type: 'line', height: 340, fontFamily: 'inherit', toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: false } },
                    series: series.map(function (s) {
                        return { name: s.name, data: s.data.map(function (p) { return { x: Date.parse(p.x), y: p.y }; }) };
                    }),
                    colors: ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'],
                    stroke: { width: 2, curve: 'straight', lineCap: 'round' },
                    markers: { size: 4, strokeColors: '#fff', strokeWidth: 2, hover: { size: 6 } },
                    grid: { borderColor: '#e9ecef', strokeDashArray: 0 },
                    legend: { show: series.length > 1, position: 'top', horizontalAlign: 'left', formatter: escapeText },
                    xaxis: { type: 'datetime', labels: { formatter: function (value, timestamp) { return thaiDate(timestamp || Number(value)); }, hideOverlappingLabels: true }, tooltip: { enabled: false } },
                    yaxis: { labels: { formatter: money } },
                    tooltip: {
                        shared: false,
                        intersect: true,
                        custom: function (ctx) {
                            var line = series[ctx.seriesIndex], point = line.data[ctx.dataPointIndex];
                            return '<div class="p-2"><strong>' + money(point.y) + '</strong><div>' + escapeText(line.name) + '</div><div class="text-muted small">' + thaiDate(Date.parse(point.x)) + ' · ' + escapeText(point.meta) + '</div></div>';
                        }
                    }
                }).render();
            })();
        </script>
    @endif
@endpush
