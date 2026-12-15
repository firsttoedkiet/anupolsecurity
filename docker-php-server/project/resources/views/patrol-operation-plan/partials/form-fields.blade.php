@php
    use App\Services\SafectStockReportService;
    $calendarSvc = app(SafectStockReportService::class);
    $planModel = $plan ?? null;
    $defaultRowCount = max(5, (int) ($defaultRowCount ?? 15));

    $periodMonth = (int) old('period_month', $planModel ? $planModel->period_month : ($periodMonth ?? now()->month));
    $periodYearBe = (int) old('period_year_be', $planModel ? $planModel->period_year_be : ($periodYearBe ?? (now()->year + 543)));

    $periodYearAd = $calendarSvc->gregorianYearFromBe($periodYearBe);
    $defaultPeriodCalendarYmd = sprintf('%04d-%02d-01', $periodYearAd, max(1, min(12, $periodMonth)));
    if (! checkdate($periodMonth, 1, $periodYearAd)) {
        $defaultPeriodCalendarYmd = sprintf('%04d-01-01', $periodYearAd);
    }

    $preparedBy = old('prepared_by_name', $planModel?->prepared_by_name);
    $preparedAt = old('prepared_at', $planModel?->prepared_at?->format('Y-m-d'));
    $approvedBy = old('approved_by_name', $planModel?->approved_by_name);
    $approvedAt = old('approved_at', $planModel?->approved_at?->format('Y-m-d'));

    $rowsOld = old('rows');
    $displayRows = [];
    if (is_array($rowsOld)) {
        foreach ($rowsOld as $idx => $r) {
            if (! is_array($r)) {
                continue;
            }
            $displayRows[] = [
                'unit_name' => (string) ($r['unit_name'] ?? ''),
                'day' => is_array($r['day'] ?? null) ? $r['day'] : [],
            ];
        }
    } elseif ($planModel && $planModel->rows->isNotEmpty()) {
        foreach ($planModel->rows as $row) {
            $day = [];
            $cells = $row->day_cells ?? [];
            for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++) {
                $day[$d] = $cells[$d] ?? $cells[(string) $d] ?? '';
            }
            $displayRows[] = [
                'unit_name' => trim((string) $row->displayUnitName()),
                'day' => $day,
            ];
        }
    }
    while (count($displayRows) < $defaultRowCount) {
        $displayRows[] = ['unit_name' => '', 'day' => array_fill(1, SafectStockReportService::MAX_DAY_COLUMNS, '')];
    }
@endphp

@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/style.css">
    <style>
        /* Checkbox มองเห็นได้ชัด (กลางช่อง) — create/edit ใช้คลาส patrol-form-grid--checkboxes */
        .patrol-form-grid--checkboxes tbody td.patrol-day-col {
            position: static;
            min-width: 2.25rem;
            width: 2.25rem;
            padding: 0.35rem 0.2rem !important;
            vertical-align: middle !important;
            text-align: center;
            background-color: var(--bs-body-bg, #fff) !important;
        }
        .patrol-form-grid--checkboxes tbody td.patrol-day-col:has(.patrol-day-checkbox:checked) {
            background-color: rgba(13, 110, 253, 0.14) !important;
        }
        .patrol-form-grid--checkboxes .patrol-day-checkbox {
            position: static;
            width: 1.2rem;
            height: 1.2rem;
            margin: 0 auto;
            display: block;
            opacity: 1;
            cursor: pointer;
            float: none;
            flex-shrink: 0;
            border-radius: 0.25rem;
            accent-color: var(--bs-primary, #0d6efd);
        }
        .patrol-form-grid--checkboxes .patrol-day-checkbox:disabled {
            cursor: not-allowed;
            opacity: 0.45;
        }
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .patrol-form-grid--checkboxes tbody td.patrol-day-col:has(.patrol-day-checkbox:checked) {
                background: #000 !important;
            }
            .patrol-form-grid--checkboxes .patrol-day-checkbox {
                display: none !important;
            }
        }
    </style>
@endpush
@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/index.js"></script>
@endpush

<div class="row g-3 mb-3">
    <div class="col-md-8">
        <label class="form-label" for="patrol_period_calendar">{{ __('patrol operation plan period calendar label') }} <span class="text-danger">*</span></label>
        <input type="text" id="patrol_period_calendar" class="form-control" value="{{ $defaultPeriodCalendarYmd }}" required autocomplete="off" data-fp-skip="1">
        <input type="hidden" name="period_month" id="patrol_period_month" value="{{ $periodMonth }}">
        <input type="hidden" name="period_year_be" id="patrol_period_year_be" value="{{ $periodYearBe }}">
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label" for="patrol_prepared_by">{{ __('patrol operation plan prepared by name') }}</label>
        <input type="text" name="prepared_by_name" id="patrol_prepared_by" class="form-control" value="{{ $preparedBy }}" maxlength="255" autocomplete="name">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="patrol_prepared_at">{{ __('patrol operation plan prepared at') }}</label>
        <input type="date" name="prepared_at" id="patrol_prepared_at" class="form-control" value="{{ $preparedAt }}">
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('patrol operation plan signature') }} — {{ __('patrol operation plan preparer role') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'prepared', 'existingPath' => $planModel?->prepared_signature])
    </div>
    <div class="col-md-6">
        <label class="form-label" for="patrol_approved_by">{{ __('patrol operation plan approved by name') }}</label>
        <input type="text" name="approved_by_name" id="patrol_approved_by" class="form-control" value="{{ $approvedBy }}" maxlength="255" autocomplete="name">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="patrol_approved_at">{{ __('patrol operation plan approved at') }}</label>
        <input type="date" name="approved_at" id="patrol_approved_at" class="form-control" value="{{ $approvedAt }}">
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('patrol operation plan signature') }} — {{ __('patrol operation plan approver role') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'approved', 'existingPath' => $planModel?->approved_signature])
    </div>
</div>

<p class="small text-muted mb-2">{{ __('patrol operation plan grid help') }}</p>

<div class="table-responsive mb-2 patrol-form-grid patrol-form-grid--checkboxes" style="max-height: 70vh;">
    <table class="table table-bordered table-sm align-middle mb-0">
        <thead class="table-light sticky-top">
            <tr>
                <th style="min-width: 220px; vertical-align: middle;">{{ __('หน่วยงาน') }}</th>
                @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                    <th class="text-center patrol-day-col patrol-day-head-num" data-patrol-day="{{ $d }}" style="min-width: 36px;">{{ $d }}</th>
                @endfor
            </tr>
        </thead>
        <tbody id="patrol-rows-body">
            @foreach ($displayRows as $ri => $row)
                <tr class="patrol-row">
                    <td style="min-width: 220px;">
                        <input type="text"
                            name="rows[{{ $ri }}][unit_name]"
                            class="form-control form-control-sm"
                            value="{{ old('rows.'.$ri.'.unit_name', $row['unit_name'] ?? '') }}"
                            maxlength="255"
                            autocomplete="organization">
                    </td>
                    @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                        @php $dv = $row['day'][$d] ?? $row['day'][(string) $d] ?? ''; @endphp
                        <td class="p-0 patrol-day-col text-center align-middle" data-patrol-day="{{ $d }}">
                            <input type="checkbox"
                                name="rows[{{ $ri }}][day][{{ $d }}]"
                                value="1"
                                data-patrol-day="{{ $d }}"
                                data-day-name="rows[{{ $ri }}][day][{{ $d }}]"
                                class="form-check-input patrol-day-input patrol-day-checkbox"
                                @if (trim((string) $dv) !== '') checked @endif>
                        </td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="patrol-add-row">{{ __('patrol operation plan add row') }}</button>

@push('script-page')
<script>
(function () {
    var maxDays = {{ SafectStockReportService::MAX_DAY_COLUMNS }};
    var appLocale = @json(app()->getLocale());
    function patrolPeriodPartsFromHidden() {
        var pm = parseInt(document.getElementById('patrol_period_month').value, 10);
        var be = parseInt(document.getElementById('patrol_period_year_be').value, 10);
        if (!pm || pm < 1 || pm > 12 || !be) {
            return null;
        }
        return { ad: be - 543, m: pm };
    }

    function refreshPatrolDayColumns() {
        var p = patrolPeriodPartsFromHidden();
        if (!p) {
            return;
        }
        var dim = new Date(p.ad, p.m, 0).getDate();
        var d;
        for (d = 1; d <= maxDays; d++) {
            var out = d > dim;
            document.querySelectorAll('.patrol-day-col[data-patrol-day="' + d + '"]').forEach(function (el) {
                el.classList.toggle('d-none', out);
            });
            var isWeekend = false;
            if (!out) {
                var dt = new Date(p.ad, p.m - 1, d);
                if (dt.getFullYear() === p.ad && dt.getMonth() === p.m - 1 && dt.getDate() === d) {
                    var w = dt.getDay();
                    isWeekend = (w === 0 || w === 6);
                }
            }
            document.querySelectorAll('.patrol-day-head-num[data-patrol-day="' + d + '"]').forEach(function (th) {
                th.classList.toggle('text-danger', !out && isWeekend);
            });
            document.querySelectorAll('input.patrol-day-checkbox[data-patrol-day="' + d + '"]').forEach(function (inp) {
                var n = inp.getAttribute('data-day-name');
                if (out) {
                    inp.disabled = true;
                    inp.checked = false;
                    inp.removeAttribute('name');
                } else {
                    inp.disabled = false;
                    if (n) {
                        inp.setAttribute('name', n);
                    }
                }
            });
        }
    }

    function syncPatrolPeriodFromCalendar() {
        var el = document.getElementById('patrol_period_calendar');
        if (!el || !el._flatpickr || !el._flatpickr.selectedDates.length) {
            return;
        }
        var d = el._flatpickr.selectedDates[0];
        var m = d.getMonth() + 1;
        var yAd = d.getFullYear();
        var pm = document.getElementById('patrol_period_month');
        var pbe = document.getElementById('patrol_period_year_be');
        if (pm) pm.value = String(m);
        if (pbe) pbe.value = String(yAd + 543);
    }

    function formatPatrolPeriodAltInput(fp, d) {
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

    function initPatrolPeriodMonthPicker() {
        var el = document.getElementById('patrol_period_calendar');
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
                    formatPatrolPeriodAltInput(instance, selectedDates[0]);
                }
                syncPatrolPeriodFromCalendar();
                refreshPatrolDayColumns();
            },
            onReady: function (selectedDates, dateStr, instance) {
                if (instance.selectedDates.length) {
                    formatPatrolPeriodAltInput(instance, instance.selectedDates[0]);
                }
                syncPatrolPeriodFromCalendar();
                refreshPatrolDayColumns();
            },
            onValueUpdate: function (selectedDates, dateStr, instance) {
                var d = selectedDates[0];
                if (d) {
                    setTimeout(function () {
                        formatPatrolPeriodAltInput(instance, d);
                        syncPatrolPeriodFromCalendar();
                        refreshPatrolDayColumns();
                    }, 0);
                }
            },
        });
        return true;
    }

    function bindPatrolFormSync() {
        var el = document.getElementById('patrol_period_calendar');
        if (!el) return;
        var form = el.closest('form');
        if (!form || form.getAttribute('data-patrol-period-sync') === '1') return;
        form.setAttribute('data-patrol-period-sync', '1');
        form.addEventListener('submit', function () {
            syncPatrolPeriodFromCalendar();
        });
    }

    function appendPatrolUnitNameCell(tr, rowIndex) {
        var td = document.createElement('td');
        td.style.minWidth = '220px';
        var inp = document.createElement('input');
        inp.type = 'text';
        inp.name = 'rows[' + rowIndex + '][unit_name]';
        inp.className = 'form-control form-control-sm';
        inp.maxLength = 255;
        inp.setAttribute('autocomplete', 'organization');
        td.appendChild(inp);
        tr.appendChild(td);
    }

    var body = document.getElementById('patrol-rows-body');
    var addBtn = document.getElementById('patrol-add-row');
    if (addBtn && body) {
        addBtn.addEventListener('click', function () {
            var idx = body.querySelectorAll('tr.patrol-row').length;
            var tr = document.createElement('tr');
            tr.className = 'patrol-row';
            appendPatrolUnitNameCell(tr, idx);
            for (var d = 1; d <= maxDays; d++) {
                var td = document.createElement('td');
                td.className = 'p-0 patrol-day-col text-center align-middle';
                td.setAttribute('data-patrol-day', String(d));
                var inp = document.createElement('input');
                inp.type = 'checkbox';
                inp.value = '1';
                var fieldName = 'rows[' + idx + '][day][' + d + ']';
                inp.setAttribute('name', fieldName);
                inp.setAttribute('data-day-name', fieldName);
                inp.setAttribute('data-patrol-day', String(d));
                inp.className = 'form-check-input patrol-day-input patrol-day-checkbox';
                td.appendChild(inp);
                tr.appendChild(td);
            }
            body.appendChild(tr);
            refreshPatrolDayColumns();
        });
    }

    function bootPatrolPeriodPicker() {
        bindPatrolFormSync();
        var tries = 0;
        function attempt() {
            if (initPatrolPeriodMonthPicker()) {
                syncPatrolPeriodFromCalendar();
                refreshPatrolDayColumns();
                return;
            }
            tries += 1;
            if (tries < 30) {
                setTimeout(attempt, 50);
            } else {
                syncPatrolPeriodFromCalendar();
                refreshPatrolDayColumns();
            }
        }
        if (window.jQuery) {
            jQuery(attempt);
        } else if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', attempt);
        } else {
            attempt();
        }
        setTimeout(refreshPatrolDayColumns, 460);
    }
    bootPatrolPeriodPicker();
})();
</script>
@endpush
