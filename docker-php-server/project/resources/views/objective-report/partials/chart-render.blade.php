@php
    $chartDomId = $chartDomId ?? 'obj-report-chart';
    $chartRow = $report->chartPerformanceRow();
    $chartVals = $chartRow ? $chartRow->monthValues() : array_fill(0, 12, null);
    $chartSeries = array_map(static fn ($v) => $v !== null ? round((float) $v, 2) : 0.0, $chartVals);
    $chartLabels = [];
    for ($m = 1; $m <= 12; $m++) {
        $chartLabels[] = __('obj_report month_short_'.$m);
    }
    $maxVal = $chartSeries === [] ? 0.0 : max($chartSeries);
    $yMax = max(100, (int) ceil($maxVal * 1.1));
@endphp
<script>
    (function () {
        var el = document.querySelector('#{{ $chartDomId }}');
        if (!el || typeof ApexCharts === 'undefined') {
            return;
        }
        var opts = {
            chart: {
                type: 'bar',
                height: 320,
                toolbar: { show: false },
                fontFamily: 'inherit',
                zoom: { enabled: false },
            },
            plotOptions: {
                bar: { columnWidth: '55%', borderRadius: 2 },
            },
            series: [{
                name: @json(__('obj_report row_item')),
                data: @json($chartSeries),
            }],
            xaxis: {
                categories: @json($chartLabels),
                labels: { rotate: -45, rotateAlways: true },
            },
            yaxis: {
                min: 0,
                max: {{ $yMax }},
                decimalsInFloat: 0,
            },
            dataLabels: { enabled: false },
            grid: { strokeDashArray: 4 },
            colors: ['#4f46e5'],
        };
        new ApexCharts(el, opts).render();
    })();
</script>
