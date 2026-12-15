@php
    use App\Services\SafectStockReportService;
    $calendarSvc = app(SafectStockReportService::class);
    $recordModel = $record ?? null;
    $defaultRowCount = max(5, (int) ($defaultRowCount ?? 15));

    $periodMonth = (int) old('period_month', $recordModel ? $recordModel->period_month : ($periodMonth ?? now()->month));
    $periodYearBe = (int) old('period_year_be', $recordModel ? $recordModel->period_year_be : ($periodYearBe ?? (now()->year + 543)));

    $periodYearAd = $calendarSvc->gregorianYearFromBe($periodYearBe);
    $defaultPeriodCalendarYmd = sprintf('%04d-%02d-01', $periodYearAd, max(1, min(12, $periodMonth)));
    if (! checkdate($periodMonth, 1, $periodYearAd)) {
        $defaultPeriodCalendarYmd = sprintf('%04d-01-01', $periodYearAd);
    }

    $patrolStaffUsers = $patrolStaffUsers ?? collect();
    $patrolRoleName = $patrolRoleName ?? '';
    $preparedUserId = old('prepared_user_id', $recordModel?->prepared_user_id ?? '');
    $preparedBy = old('prepared_by_name', $recordModel?->prepared_by_name);
    $preparedAt = old('prepared_at', $recordModel?->prepared_at?->format('Y-m-d'));
    $approvedBy = old('approved_by_name', $recordModel?->approved_by_name);
    $approvedAt = old('approved_at', $recordModel?->approved_at?->format('Y-m-d'));

    $rowsOld = old('rows');
    $displayRows = [];
    if (is_array($rowsOld)) {
        foreach ($rowsOld as $idx => $r) {
            if (! is_array($r)) {
                continue;
            }
            $day = is_array($r['day'] ?? null) ? $r['day'] : [];
            $displayRows[] = [
                'client_location_id' => $r['client_location_id'] ?? '',
                'unit_name' => (string) ($r['unit_name'] ?? ''),
                'day' => $day,
            ];
        }
    } elseif ($recordModel && $recordModel->rows->isNotEmpty()) {
        foreach ($recordModel->rows as $row) {
            $day = [];
            $cells = $row->day_cells ?? [];
            for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++) {
                $day[$d] = $cells[$d] ?? $cells[(string) $d] ?? '';
            }
            $displayRows[] = [
                'client_location_id' => $row->client_location_id,
                'unit_name' => trim((string) $row->displayUnitName()),
                'day' => $day,
            ];
        }
    } elseif (! empty($prefillRows) && is_array($prefillRows)) {
        foreach ($prefillRows as $row) {
            $displayRows[] = [
                'client_location_id' => $row['client_location_id'] ?? '',
                'unit_name' => (string) ($row['unit_name'] ?? ''),
                'day' => is_array($row['day'] ?? null) ? $row['day'] : [],
            ];
        }
    }
    while (count($displayRows) < $defaultRowCount) {
        $displayRows[] = [
            'client_location_id' => '',
            'unit_name' => '',
            'day' => array_fill(1, SafectStockReportService::MAX_DAY_COLUMNS, ''),
        ];
    }
@endphp

@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/style.css">
    <style>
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
        <label class="form-label" for="patrol_record_period_calendar">{{ __('patrol operation record period calendar label') }} <span class="text-danger">*</span></label>
        <input type="text" id="patrol_record_period_calendar" class="form-control" value="{{ $defaultPeriodCalendarYmd }}" required autocomplete="off" data-fp-skip="1">
        <input type="hidden" name="period_month" id="patrol_record_period_month" value="{{ $periodMonth }}">
        <input type="hidden" name="period_year_be" id="patrol_record_period_year_be" value="{{ $periodYearBe }}">
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label" for="patrol_record_prepared_user_id">{{ __('patrol operation record prepared by name') }} <span class="text-danger">*</span></label>
        @if ($patrolStaffUsers->isEmpty())
            <div class="alert alert-warning mb-2 py-2 small">
                {{ __('patrol operation record no patrol staff', ['role' => $patrolRoleName]) }}
            </div>
        @endif
        <select name="prepared_user_id" id="patrol_record_prepared_user_id" class="form-control basic-select hidesearch @error('prepared_user_id') is-invalid @enderror" required>
            <option value="">{{ __('Select') }}</option>
            @foreach ($patrolStaffUsers as $staff)
                <option value="{{ $staff->id }}" data-name="{{ $staff->name }}" @selected((string) $preparedUserId === (string) $staff->id)>{{ $staff->name }}</option>
            @endforeach
        </select>
        <input type="hidden" name="prepared_by_name" id="patrol_record_prepared_by" value="{{ $preparedBy }}">
        @error('prepared_user_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="patrol_record_prepared_at">{{ __('patrol operation record prepared at') }}</label>
        <input type="date" name="prepared_at" id="patrol_record_prepared_at" class="form-control" value="{{ $preparedAt }}">
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('patrol operation record signature') }} — {{ __('patrol operation record preparer role') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'prepared', 'existingPath' => $recordModel?->prepared_signature])
    </div>
    <div class="col-md-6">
        <label class="form-label" for="patrol_record_approved_by">{{ __('patrol operation record approved by name') }}</label>
        <input type="text" name="approved_by_name" id="patrol_record_approved_by" class="form-control" value="{{ $approvedBy }}" maxlength="255" autocomplete="name">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="patrol_record_approved_at">{{ __('patrol operation record approved at') }}</label>
        <input type="date" name="approved_at" id="patrol_record_approved_at" class="form-control" value="{{ $approvedAt }}">
    </div>
    <div class="col-12">
        <label class="form-label">{{ __('patrol operation record signature') }} — {{ __('patrol operation record approver role') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'approved', 'existingPath' => $recordModel?->approved_signature])
    </div>
</div>

<p class="small text-muted mb-2">{{ __('patrol operation record grid help') }}</p>
<p class="small text-muted mb-2">{{ __('patrol operation record grid help preparer') }}</p>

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
        <tbody id="patrol-record-rows-body">
            @foreach ($displayRows as $ri => $row)
                <tr class="patrol-record-row">
                    <td style="min-width: 220px;">
                        <input type="hidden" name="rows[{{ $ri }}][client_location_id]" value="{{ old('rows.'.$ri.'.client_location_id', $row['client_location_id'] ?? '') }}" class="patrol-location-id-input">
                        <input type="text"
                            name="rows[{{ $ri }}][unit_name]"
                            class="form-control form-control-sm patrol-unit-name-input"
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
<div class="d-flex flex-wrap gap-2 mb-3">
    <button type="button" class="btn btn-sm btn-outline-primary" id="patrol-record-sync-visits">{{ __('patrol operation record sync visits') }}</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="patrol-record-add-row">{{ __('patrol operation record add row') }}</button>
</div>

@push('script-page')
<script>
(function () {
    var maxDays = {{ SafectStockReportService::MAX_DAY_COLUMNS }};
    var appLocale = @json(app()->getLocale());
    var prefillUrl = @json(route('patrol-operation-record.prefill-grid'));
    var msgSelectPreparerFirst = @json(__('patrol operation record select preparer first'));

    function patrolRecordPeriodPartsFromHidden() {
        var pm = parseInt(document.getElementById('patrol_record_period_month').value, 10);
        var be = parseInt(document.getElementById('patrol_record_period_year_be').value, 10);
        if (!pm || pm < 1 || pm > 12 || !be) {
            return null;
        }
        return { ad: be - 543, m: pm };
    }

    function refreshPatrolRecordDayColumns() {
        var p = patrolRecordPeriodPartsFromHidden();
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

    function syncPatrolRecordPeriodFromCalendar() {
        var el = document.getElementById('patrol_record_period_calendar');
        if (!el || !el._flatpickr || !el._flatpickr.selectedDates.length) {
            return;
        }
        var d = el._flatpickr.selectedDates[0];
        var m = d.getMonth() + 1;
        var yAd = d.getFullYear();
        var pm = document.getElementById('patrol_record_period_month');
        var pbe = document.getElementById('patrol_record_period_year_be');
        if (pm) pm.value = String(m);
        if (pbe) pbe.value = String(yAd + 543);
    }

    function formatPatrolRecordPeriodAltInput(fp, d) {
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

    function appendPatrolRecordUnitCell(tr, rowIndex, unitName, locationId) {
        var td = document.createElement('td');
        td.style.minWidth = '220px';
        var hid = document.createElement('input');
        hid.type = 'hidden';
        hid.name = 'rows[' + rowIndex + '][client_location_id]';
        hid.value = locationId ? String(locationId) : '';
        hid.className = 'patrol-location-id-input';
        td.appendChild(hid);
        var inp = document.createElement('input');
        inp.type = 'text';
        inp.name = 'rows[' + rowIndex + '][unit_name]';
        inp.className = 'form-control form-control-sm patrol-unit-name-input';
        inp.maxLength = 255;
        inp.value = unitName || '';
        inp.setAttribute('autocomplete', 'organization');
        td.appendChild(inp);
        tr.appendChild(td);
    }

    function appendPatrolRecordDayCells(tr, rowIndex, dayMap) {
        for (var d = 1; d <= maxDays; d++) {
            var td = document.createElement('td');
            td.className = 'p-0 patrol-day-col text-center align-middle';
            td.setAttribute('data-patrol-day', String(d));
            var inp = document.createElement('input');
            inp.type = 'checkbox';
            inp.value = '1';
            var fieldName = 'rows[' + rowIndex + '][day][' + d + ']';
            inp.setAttribute('name', fieldName);
            inp.setAttribute('data-day-name', fieldName);
            inp.setAttribute('data-patrol-day', String(d));
            inp.className = 'form-check-input patrol-day-input patrol-day-checkbox';
            var checked = dayMap && (dayMap[d] === '1' || dayMap[d] === 1 || dayMap[String(d)] === '1');
            if (checked) {
                inp.checked = true;
            }
            td.appendChild(inp);
            tr.appendChild(td);
        }
    }

    function applyPrefillRows(rows) {
        var body = document.getElementById('patrol-record-rows-body');
        if (!body) {
            return;
        }
        body.innerHTML = '';
        var list = Array.isArray(rows) ? rows : [];
        if (list.length === 0) {
            list.push({ client_location_id: '', unit_name: '', day: {} });
        }
        list.forEach(function (row, idx) {
            var tr = document.createElement('tr');
            tr.className = 'patrol-record-row';
            appendPatrolRecordUnitCell(tr, idx, row.unit_name || '', row.client_location_id || '');
            appendPatrolRecordDayCells(tr, idx, row.day || {});
            body.appendChild(tr);
        });
        refreshPatrolRecordDayColumns();
    }

    function getPreparedUserId() {
        var sel = document.getElementById('patrol_record_prepared_user_id');
        if (!sel || !sel.value) {
            return 0;
        }
        var id = parseInt(sel.value, 10);
        return isNaN(id) ? 0 : id;
    }

    function syncPreparedByNameFromSelect() {
        var sel = document.getElementById('patrol_record_prepared_user_id');
        var hid = document.getElementById('patrol_record_prepared_by');
        if (!sel || !hid) {
            return;
        }
        var opt = sel.options[sel.selectedIndex];
        if (opt && opt.value) {
            hid.value = opt.getAttribute('data-name') || opt.textContent.trim();
        } else {
            hid.value = '';
        }
    }

    function fetchPrefillFromVisits() {
        var userId = getPreparedUserId();
        if (!userId) {
            if (window.toastr) {
                toastr.warning(msgSelectPreparerFirst);
            }
            return;
        }
        syncPreparedByNameFromSelect();
        var pm = document.getElementById('patrol_record_period_month');
        var pbe = document.getElementById('patrol_record_period_year_be');
        if (!pm || !pbe) {
            return;
        }
        var url = prefillUrl
            + '?period_month=' + encodeURIComponent(pm.value)
            + '&period_year_be=' + encodeURIComponent(pbe.value)
            + '&prepared_user_id=' + encodeURIComponent(String(userId));
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('prefill failed');
                }
                return res.json();
            })
            .then(function (data) {
                applyPrefillRows(data.rows || []);
            })
            .catch(function () {
                if (window.toastr) {
                    toastr.error(@json(__('patrol operation record prefill failed')));
                }
            });
    }

    function initPatrolRecordPeriodMonthPicker() {
        var el = document.getElementById('patrol_record_period_calendar');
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
                    formatPatrolRecordPeriodAltInput(instance, selectedDates[0]);
                }
                syncPatrolRecordPeriodFromCalendar();
                refreshPatrolRecordDayColumns();
                if (getPreparedUserId()) {
                    fetchPrefillFromVisits();
                }
            },
            onReady: function (selectedDates, dateStr, instance) {
                if (instance.selectedDates.length) {
                    formatPatrolRecordPeriodAltInput(instance, instance.selectedDates[0]);
                }
                syncPatrolRecordPeriodFromCalendar();
                refreshPatrolRecordDayColumns();
            },
            onValueUpdate: function (selectedDates, dateStr, instance) {
                var d = selectedDates[0];
                if (d) {
                    setTimeout(function () {
                        formatPatrolRecordPeriodAltInput(instance, d);
                        syncPatrolRecordPeriodFromCalendar();
                        refreshPatrolRecordDayColumns();
                        if (getPreparedUserId()) {
                            fetchPrefillFromVisits();
                        }
                    }, 0);
                }
            },
        });
        return true;
    }

    function bindPatrolRecordFormSync() {
        var el = document.getElementById('patrol_record_period_calendar');
        if (!el) return;
        var form = el.closest('form');
        if (!form || form.getAttribute('data-patrol-record-period-sync') === '1') return;
        form.setAttribute('data-patrol-record-period-sync', '1');
        form.addEventListener('submit', function () {
            syncPatrolRecordPeriodFromCalendar();
        });
    }

    var body = document.getElementById('patrol-record-rows-body');
    var addBtn = document.getElementById('patrol-record-add-row');
    var syncBtn = document.getElementById('patrol-record-sync-visits');
    if (addBtn && body) {
        addBtn.addEventListener('click', function () {
            var idx = body.querySelectorAll('tr.patrol-record-row').length;
            var tr = document.createElement('tr');
            tr.className = 'patrol-record-row';
            appendPatrolRecordUnitCell(tr, idx, '', '');
            appendPatrolRecordDayCells(tr, idx, {});
            body.appendChild(tr);
            refreshPatrolRecordDayColumns();
        });
    }
    if (syncBtn) {
        syncBtn.addEventListener('click', fetchPrefillFromVisits);
    }
    var preparerSel = document.getElementById('patrol_record_prepared_user_id');
    if (preparerSel) {
        preparerSel.addEventListener('change', function () {
            syncPreparedByNameFromSelect();
            if (getPreparedUserId()) {
                fetchPrefillFromVisits();
            }
        });
        syncPreparedByNameFromSelect();
    }

    function bootPatrolRecordPeriodPicker() {
        bindPatrolRecordFormSync();
        var tries = 0;
        function attempt() {
            if (initPatrolRecordPeriodMonthPicker()) {
                syncPatrolRecordPeriodFromCalendar();
                refreshPatrolRecordDayColumns();
                return;
            }
            tries += 1;
            if (tries < 30) {
                setTimeout(attempt, 50);
            } else {
                syncPatrolRecordPeriodFromCalendar();
                refreshPatrolRecordDayColumns();
            }
        }
        if (window.jQuery) {
            jQuery(attempt);
        } else if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', attempt);
        } else {
            attempt();
        }
        setTimeout(refreshPatrolRecordDayColumns, 460);
    }
    bootPatrolRecordPeriodPicker();
})();
</script>
@endpush
