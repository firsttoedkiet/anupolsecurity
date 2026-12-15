@php
    use App\Services\SafectStockReportService;
    $service = app(SafectStockReportService::class);
    $requisitionDefaults = $requisitionDefaults ?? null;
    $rowByKey = isset($report) && $report
        ? $report->rows->keyBy('item_key')
        : collect();

    if (old('report_date')) {
        $defaultReportDateYmd = old('report_date');
    } elseif (isset($report) && $report) {
        $yAdIssue = $service->gregorianYearFromBe((int) $report->year_be);
        $defaultReportDateYmd = sprintf(
            '%04d-%02d-%02d',
            $yAdIssue,
            max(1, min(12, (int) $report->month)),
            max(1, min(31, (int) $report->report_day))
        );
        if (! checkdate((int) $report->month, (int) $report->report_day, $yAdIssue)) {
            $defaultReportDateYmd = sprintf('%04d-%02d-01', $yAdIssue, max(1, min(12, (int) $report->month)));
        }
    } else {
        $defaultReportDateYmd = ($requisitionDefaults['report_date'] ?? null) ?: now()->format('Y-m-d');
    }

    $issueCarbon = \Carbon\Carbon::parse($defaultReportDateYmd);
    $defaultPeriodMonth = (int) old(
        'period_month',
        isset($report) && $report
            ? $report->period_month
            : (($requisitionDefaults['period_month'] ?? null) ?: $issueCarbon->month)
    );
    $defaultPeriodYearBe = (int) old(
        'period_year_be',
        isset($report) && $report
            ? $report->period_year_be
            : (($requisitionDefaults['period_year_be'] ?? null) ?: ($issueCarbon->year + 543))
    );

    $periodYearAd = $service->gregorianYearFromBe($defaultPeriodYearBe);
    $defaultPeriodCalendarYmd = sprintf('%04d-%02d-01', $periodYearAd, max(1, min(12, $defaultPeriodMonth)));
    if (! checkdate($defaultPeriodMonth, 1, $periodYearAd)) {
        $defaultPeriodCalendarYmd = sprintf('%04d-01-01', $periodYearAd);
    }
    $defaultClient = old('client_id', isset($report) && $report ? $report->client_id : ($requisitionDefaults['client_id'] ?? ''));
    $effectivePreview = $service->effectiveDayCount($defaultPeriodMonth, $defaultPeriodYearBe);
@endphp

@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/style.css">
@endpush
@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/index.js"></script>
@endpush

@if (! empty($requisitionDefaults['source_requisition_no'] ?? null))
    <div class="alert alert-info py-2 mb-3">
        {{ __('safect stock prefilled from requisition hint', ['no' => $requisitionDefaults['source_requisition_no']]) }}
    </div>
@endif

<div class="row g-3 mb-2">
    <div class="col-md-4">
        <label class="form-label" for="safect_report_date">{{ __('safect stock issue date label') }} <span class="text-danger">*</span></label>
        <input type="date" name="report_date" id="safect_report_date" class="form-control" value="{{ $defaultReportDateYmd }}" required autocomplete="off">
    </div>
    <div class="col-md-8">
        <label class="form-label" for="safect_period_calendar">{{ __('safect stock period calendar label') }} <span class="text-danger">*</span></label>
        <input type="text" id="safect_period_calendar" class="form-control" value="{{ $defaultPeriodCalendarYmd }}" required autocomplete="off" data-fp-skip="1">
        <input type="hidden" name="period_month" id="safect_period_month" value="{{ $defaultPeriodMonth }}">
        <input type="hidden" name="period_year_be" id="safect_period_year_be" value="{{ $defaultPeriodYearBe }}">
    </div>
</div>
<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label" for="safect_client_id">{{ __('หน่วยงาน') }} <span class="text-danger">*</span></label>
        {{ Form::select('client_id', ['' => __('Select')] + $clientOptions->toArray(), $defaultClient, [
            'class' => 'form-select',
            'id' => 'safect_client_id',
            'required' => true,
        ]) }}
    </div>
</div>
<p class="small text-muted mb-2">{{ __('safect stock stock prefill help') }}</p>
<p id="safect-prefill-req-status" class="small text-muted mb-2 d-none" role="status"></p>
<p class="small text-muted mb-2">{{ __('safect stock period form help') }}</p>
<p class="small text-muted mb-2">{{ __('safect stock day note', ['days' => $effectivePreview]) }}</p>
@if (count($itemDefinitions) === 0)
    <div class="alert alert-warning mb-3">
        {{ __('safect stock no stock items hint') }}
        @if (Gate::check('manage stock'))
            <a href="{{ route('stock.index') }}" class="alert-link">{{ __('ข้อมูลอุปกรณ์') }}</a>
        @endif
    </div>
@endif

<div class="table-responsive" style="max-height: 70vh;">
    <table class="table table-bordered table-sm align-middle mb-0 safect-grid">
        <thead class="table-light sticky-top">
            <tr>
                <th style="min-width: 180px;">{{ __('รายการ') }}</th>
                <th style="min-width: 72px;">{{ __('ราคา') }}</th>
                <th style="min-width: 72px;">{{ __('สต็อก') }}</th>
                @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                    <th class="text-center small safect-day-head" style="min-width: 32px;" data-day="{{ $d }}">{{ $d }}</th>
                @endfor
                <th style="min-width: 64px;">{{ __('รวม') }}</th>
                <th style="min-width: 72px;">{{ __('เบิก/จ่าย') }}</th>
                <th style="min-width: 72px;">{{ __('คงเหลือ') }}</th>
                <th style="min-width: 120px;">{{ __('หมายเหตุ') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($itemDefinitions as $def)
                @php
                    $key = $def['key'];
                    $rowModel = $rowByKey->get($key);
                    $daily = old('rows.'.$key.'.daily', $rowModel?->daily_quantities ?? []);
                @endphp
                <tr data-item-key="{{ $key }}">
                    <td class="small">{{ $def['label'] }}</td>
                    <td>
                        <input type="number" step="0.01" min="0" name="rows[{{ $key }}][unit_price]"
                            class="form-control form-control-sm safect-price"
                            value="{{ old('rows.'.$key.'.unit_price', $rowModel?->unit_price ?? '0') }}">
                    </td>
                    <td>
                        <input type="number" min="0" name="rows[{{ $key }}][opening_stock]"
                            class="form-control form-control-sm safect-open"
                            value="{{ old('rows.'.$key.'.opening_stock', $rowModel?->opening_stock ?? '0') }}">
                    </td>
                    @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                        @php
                            $disabled = $d > $effectivePreview;
                            $val = $daily[$d] ?? $daily[(string) $d] ?? 0;
                        @endphp
                        <td class="p-0">
                            <input type="number" min="0" name="rows[{{ $key }}][daily][{{ $d }}]"
                                class="form-control form-control-sm border-0 rounded-0 text-center safect-day"
                                value="{{ old('rows.'.$key.'.daily.'.$d, $val) }}"
                                @if ($disabled) disabled @endif>
                        </td>
                    @endfor
                    <td>
                        <input type="text" class="form-control form-control-sm safect-sum" readonly tabindex="-1"
                            value="{{ old('rows.'.$key.'.total_display', $rowModel?->total_daily ?? 0) }}">
                    </td>
                    <td>
                        <input type="number" min="0" name="rows[{{ $key }}][withdraw_amount]"
                            class="form-control form-control-sm safect-withdraw"
                            value="{{ old('rows.'.$key.'.withdraw_amount', $rowModel?->withdraw_amount ?? '0') }}">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm safect-balance" readonly tabindex="-1"
                            value="{{ old('rows.'.$key.'.balance_display', $rowModel?->closing_balance ?? 0) }}">
                    </td>
                    <td>
                        <input type="text" name="rows[{{ $key }}][remarks]" class="form-control form-control-sm"
                            value="{{ old('rows.'.$key.'.remarks', $rowModel?->remarks ?? '') }}">
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@push('script-page')
<script>
(function () {
    var maxDays = {{ (int) SafectStockReportService::MAX_DAY_COLUMNS }};
    var isSafectEditMode = @json(isset($report) && $report);
    var prefillUrl = @json(route('safect-stock.prefill-rows'));
    var prefillStockLevelsUrl = @json(route('safect-stock.prefill-stock-levels'));
    var prefillReqSummaryTpl = @json(__('safect stock prefill requisitions summary'));
    var appLocale = @json(app()->getLocale());
    var autoPrefillTimer = null;

    function recalcRow($tr) {
        var open = parseInt($tr.find('.safect-open').val(), 10) || 0;
        var withdraw = parseInt($tr.find('.safect-withdraw').val(), 10) || 0;
        var sum = 0;
        $tr.find('.safect-day:not(:disabled)').each(function () {
            sum += parseInt($(this).val(), 10) || 0;
        });
        var bal = open - sum - withdraw;
        $tr.find('.safect-sum').val(sum);
        $tr.find('.safect-balance').val(bal);
    }

    function syncPeriodFromCalendar() {
        var el = document.getElementById('safect_period_calendar');
        var v = '';
        if (el && el._flatpickr && el._flatpickr.selectedDates.length) {
            v = el._flatpickr.formatDate(el._flatpickr.selectedDates[0], 'Y-m-d');
        } else if (el) {
            v = el.value || '';
        }
        if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) {
            return;
        }
        var p = v.split('-');
        var yAd = parseInt(p[0], 10);
        var m = parseInt(p[1], 10);
        if (!yAd || !m || m < 1 || m > 12) {
            return;
        }
        $('#safect_period_month').val(m);
        $('#safect_period_year_be').val(yAd + 543);
        refreshDisabledDays();
    }

    function formatSafectPeriodAltInput(fp, d) {
        if (!fp || !fp.altInput || !d) {
            return;
        }
        var m = d.getMonth() + 1;
        var mm = ('0' + m).slice(-2);
        if (appLocale === 'thai') {
            fp.altInput.value = mm + '/' + (d.getFullYear() + 543);
        } else {
            fp.altInput.value = mm + '/' + d.getFullYear();
        }
    }

    function initSafectPeriodMonthPicker() {
        var el = document.getElementById('safect_period_calendar');
        if (!el || el._flatpickr || typeof flatpickr === 'undefined' || typeof monthSelectPlugin === 'undefined') {
            return false;
        }
        var initial = (el.value && /^\d{4}-\d{2}-\d{2}$/.test(el.value)) ? el.value : null;
        flatpickr(el, {
            locale: 'th',
            allowInput: false,
            altInput: true,
            altInputClass: 'form-control',
            clickOpens: true,
            dateFormat: 'Y-m-d',
            defaultDate: initial || undefined,
            minDate: '1957-01-01',
            maxDate: '2157-12-01',
            plugins: [
                monthSelectPlugin({
                    shorthand: true,
                    dateFormat: 'Y-m-d',
                }),
            ],
            onChange: function (selectedDates, dateStr, instance) {
                if (selectedDates.length) {
                    formatSafectPeriodAltInput(instance, selectedDates[0]);
                }
                syncPeriodFromCalendar();
                scheduleAutoPrefill();
            },
            onReady: function (selectedDates, dateStr, instance) {
                if (instance.selectedDates.length) {
                    formatSafectPeriodAltInput(instance, instance.selectedDates[0]);
                }
                syncPeriodFromCalendar();
            },
            onValueUpdate: function (selectedDates, dateStr, instance) {
                var d = selectedDates[0];
                if (d) {
                    setTimeout(function () {
                        formatSafectPeriodAltInput(instance, d);
                    }, 0);
                }
            },
        });
        return true;
    }

    function periodParts() {
        var pm = parseInt($('#safect_period_month').val(), 10);
        var be = parseInt($('#safect_period_year_be').val(), 10);
        if (!pm || !be) return null;
        return { ad: be - 543, m: pm };
    }

    function paintDayHeaders() {
        var p = periodParts();
        if (!p) return;
        $('.safect-day-head').each(function () {
            var d = parseInt($(this).data('day'), 10);
            var dt = new Date(p.ad, p.m - 1, d);
            if (dt.getFullYear() !== p.ad || dt.getMonth() !== p.m - 1 || dt.getDate() !== d) {
                $(this).removeClass('text-danger');
                return;
            }
            var w = dt.getDay();
            $(this).toggleClass('text-danger', w === 0 || w === 6);
        });
    }

    function refreshDisabledDays() {
        var p = periodParts();
        if (!p) return;
        var daysInMonth = new Date(p.ad, p.m, 0).getDate();
        var effective = Math.min(maxDays, daysInMonth);
        $('.safect-grid tbody tr').each(function () {
            var $tr = $(this);
            $tr.find('.safect-day').each(function () {
                var d = parseInt(this.name.match(/\[daily\]\[(\d+)\]/)[1], 10);
                $(this).prop('disabled', d > effective);
                if (d > effective) $(this).val('0');
            });
            recalcRow($tr);
        });
        paintDayHeaders();
    }

    $(document).on('input', '.safect-open, .safect-withdraw, .safect-day', function () {
        recalcRow($(this).closest('tr'));
    });
    $('#safect-stock-form').on('submit', function () {
        syncPeriodFromCalendar();
    });

    function applyStockLevelsPayload(data) {
        var rows = (data && data.rows) ? data.rows : {};
        Object.keys(rows).forEach(function (key) {
            var $tr = $('.safect-grid tbody tr[data-item-key="' + key + '"]');
            if (!$tr.length) {
                return;
            }
            var o = rows[key];
            if (o.opening_stock !== undefined) {
                $tr.find('.safect-open').val(o.opening_stock);
            }
            if (o.unit_price !== undefined) {
                $tr.find('.safect-price').val(o.unit_price);
            }
            recalcRow($tr);
        });
    }

    function applyRequisitionRowsPayload(data) {
        var rows = (data && data.rows) ? data.rows : {};
        Object.keys(rows).forEach(function (key) {
            var daily = rows[key].daily || {};
            var $tr = $('.safect-grid tbody tr[data-item-key="' + key + '"]');
            Object.keys(daily).forEach(function (d) {
                var $inp = $tr.find('input[name="rows[' + key + '][daily][' + d + ']"]');
                if ($inp.length && !$inp.prop('disabled')) {
                    $inp.val(daily[d]);
                }
            });
            recalcRow($tr);
        });
        var $hint = $('#safect-prefill-req-status');
        var n = parseInt(data.requisition_count, 10) || 0;
        if ($hint.length && n > 0) {
            var list = (data.requisitions || []).map(function (r) { return r.requisition_no; }).slice(0, 15).join(', ');
            var more = n > 15 ? ' …' : '';
            $hint.removeClass('d-none').text(
                prefillReqSummaryTpl.replace(':count', String(n)).replace(':list', list + more)
            );
        } else if ($hint.length) {
            $hint.addClass('d-none').text('');
        }
    }

    function runAutoPrefill() {
        var cid = $('#safect_client_id').val();
        var pm = $('#safect_period_month').val();
        var py = $('#safect_period_year_be').val();
        if (!cid || !pm || !py) {
            $('#safect-prefill-req-status').addClass('d-none').text('');
            return;
        }
        $.getJSON(prefillStockLevelsUrl, {})
            .done(applyStockLevelsPayload)
            .fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : '{{ __('Error') }}';
                alert(msg);
            });
        $.getJSON(prefillUrl, { client_id: cid, period_month: pm, period_year_be: py })
            .done(applyRequisitionRowsPayload)
            .fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : '{{ __('Error') }}';
                alert(msg);
            });
    }

    function scheduleAutoPrefill() {
        clearTimeout(autoPrefillTimer);
        autoPrefillTimer = setTimeout(runAutoPrefill, 350);
    }

    function initSafectClientSelect2() {
        var $client = $('#safect_client_id');
        if (!$client.length || !$.fn.select2) {
            return false;
        }
        if ($client.hasClass('select2-hidden-accessible')) {
            $client.select2('destroy');
        }
        $client.select2({
            width: '100%',
            placeholder: @json(__('Select')),
            allowClear: true,
            dropdownParent: $client.closest('form'),
        });
        $client.off('change.safectAutoPrefill').on('change.safectAutoPrefill', function () {
            scheduleAutoPrefill();
        });
        return true;
    }

    $(function () {
        initSafectClientSelect2();
        var tries = 0;
        function bootPeriodPicker() {
            if (initSafectPeriodMonthPicker()) {
                syncPeriodFromCalendar();
                refreshDisabledDays();
                return;
            }
            tries += 1;
            if (tries < 30) {
                setTimeout(bootPeriodPicker, 50);
            } else {
                syncPeriodFromCalendar();
                refreshDisabledDays();
            }
        }
        bootPeriodPicker();
        setTimeout(function () {
            if ($.fn.select2 && $('#safect_client_id').length && !$('#safect_client_id').hasClass('select2-hidden-accessible')) {
                initSafectClientSelect2();
            }
            if (!document.getElementById('safect_period_calendar')._flatpickr) {
                bootPeriodPicker();
            }
            syncPeriodFromCalendar();
            refreshDisabledDays();
            if (!isSafectEditMode) {
                scheduleAutoPrefill();
            }
        }, 400);
    });
})();
</script>
@endpush
