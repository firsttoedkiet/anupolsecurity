@php
    /** @var \App\Models\CustomerInformation|null $record */
    use App\Services\CustomerInformationService as Cis;
    $r = $record ?? null;
    $mp = old('manpower');
    if (! is_array($mp)) {
        $mp = $r ? ($r->manpower_payload ?? []) : [];
    }
    $sp = old('special_positions');
    if (! is_array($sp)) {
        $sp = $r ? ($r->special_positions_payload ?? []) : [];
    }
    $eq = old('equipment');
    if (! is_array($eq)) {
        $eq = $r ? ($r->equipment_payload ?? []) : [];
    }
    $extras = isset($eq['extras']) && is_array($eq['extras']) ? array_values($eq['extras']) : [['label' => '', 'included' => false, 'quantity' => ''], ['label' => '', 'included' => false, 'quantity' => ''], ['label' => '', 'included' => false, 'quantity' => '']];
    while (count($extras) < 3) {
        $extras[] = ['label' => '', 'included' => false, 'quantity' => ''];
    }
    $extras = array_slice($extras, 0, 3);
    $presets = isset($eq['presets']) && is_array($eq['presets']) ? $eq['presets'] : [];
    $surveyDate = old('surveyed_date', $r?->surveyed_date?->format('Y-m-d') ?? '');
@endphp

<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label">{{ __('basic customer information agency name') }}</label>
        {{ Form::text('agency_name', old('agency_name', $r?->agency_name ?? ''), ['class' => 'form-control' . ($errors->has('agency_name') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('agency_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <label class="form-label d-block">{{ __('basic customer information type label') }}</label>
        <div class="d-flex flex-wrap gap-3 mt-1">
            <div class="form-check">{{ Form::checkbox('site_type_village', '1', old('site_type_village', (bool) ($r?->site_type_village ?? false)), ['class' => 'form-check-input', 'id' => 'bci_v']) }} {{ Form::label('bci_v', __('basic customer information type village'), ['class' => 'form-check-label']) }}</div>
            <div class="form-check">{{ Form::checkbox('site_type_highrise', '1', old('site_type_highrise', (bool) ($r?->site_type_highrise ?? false)), ['class' => 'form-check-input', 'id' => 'bci_h']) }} {{ Form::label('bci_h', __('basic customer information type highrise'), ['class' => 'form-check-label']) }}</div>
            <div class="form-check">{{ Form::checkbox('site_type_factory', '1', old('site_type_factory', (bool) ($r?->site_type_factory ?? false)), ['class' => 'form-check-input', 'id' => 'bci_f']) }} {{ Form::label('bci_f', __('basic customer information type factory'), ['class' => 'form-check-label']) }}</div>
            <div class="form-check">{{ Form::checkbox('site_type_condo', '1', old('site_type_condo', (bool) ($r?->site_type_condo ?? false)), ['class' => 'form-check-input', 'id' => 'bci_c']) }} {{ Form::label('bci_c', __('basic customer information type condo'), ['class' => 'form-check-label']) }}</div>
            <div class="form-check">{{ Form::checkbox('site_type_other', '1', old('site_type_other', (bool) ($r?->site_type_other ?? false)), ['class' => 'form-check-input', 'id' => 'bci_o']) }} {{ Form::label('bci_o', __('basic customer information type other'), ['class' => 'form-check-label']) }}</div>
        </div>
        <div class="mt-2 col-md-8">
            <label class="form-label small">{{ __('basic customer information type other') }}</label>
            {{ Form::text('site_type_other_text', old('site_type_other_text', $r?->site_type_other_text ?? ''), ['class' => 'form-control form-control-sm']) }}
        </div>
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('basic customer information address') }}</label>
        {{ Form::textarea('address', old('address', $r?->address ?? ''), ['class' => 'form-control' . ($errors->has('address') ? ' is-invalid' : ''), 'rows' => 3]) }}
        @error('address')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('basic customer information representative') }}</label>
        {{ Form::text('employer_representative_name', old('employer_representative_name', $r?->employer_representative_name ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ __('basic customer information contact') }}</label>
        {{ Form::text('contact_number', old('contact_number', $r?->contact_number ?? ''), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="mb-3 border-bottom pb-2">{{ __('basic customer information manpower heading') }}</h6>
<div class="table-responsive mb-4">
    <table id="bci-manpower-table" class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th rowspan="2" style="min-width:7rem">{{ __('basic customer information position') }}</th>
                <th colspan="2">{{ __('basic customer information day shift') }}</th>
                <th colspan="2">{{ __('basic customer information night shift') }}</th>
                <th rowspan="2">{{ __('basic customer information manpower total col') }}</th>
                <th rowspan="2">{{ __('basic customer information current price') }}</th>
                <th rowspan="2" style="min-width:14rem">{{ __('basic customer information current security company') }}</th>
            </tr>
            <tr>
                <th class="small">{{ __('basic customer information time placeholder') }}</th>
                <th class="small">{{ __('basic customer information qty placeholder') }}</th>
                <th class="small">{{ __('basic customer information time placeholder') }}</th>
                <th class="small">{{ __('basic customer information qty placeholder') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach (['supervisor' => __('basic customer information manpower supervisor'), 'guard' => __('basic customer information manpower guard')] as $role => $lbl)
                @php
                    $rw = isset($mp[$role]) && is_array($mp[$role]) ? $mp[$role] : [];
                @endphp
                <tr>
                    <td>
                        <div class="form-check mb-1">{{ Form::checkbox("manpower[{$role}][included]", '1', old("manpower.{$role}.included", $rw['included'] ?? false), ['class' => 'form-check-input', 'id' => 'mp_inc_' . $role]) }}</div>
                        {{ $lbl }}
                    </td>
                    <td>{{ Form::text("manpower[{$role}][day_time]", old("manpower.{$role}.day_time", $rw['day_time'] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                    <td>{{ Form::text("manpower[{$role}][day_quantity]", old("manpower.{$role}.day_quantity", $rw['day_quantity'] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                    <td>{{ Form::text("manpower[{$role}][night_time]", old("manpower.{$role}.night_time", $rw['night_time'] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                    <td>{{ Form::text("manpower[{$role}][night_quantity]", old("manpower.{$role}.night_quantity", $rw['night_quantity'] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                    <td>{{ Form::text("manpower[{$role}][line_total]", old("manpower.{$role}.line_total", $rw['line_total'] ?? ''), ['class' => 'form-control form-control-sm bg-light', 'readonly' => true, 'tabindex' => '-1', 'autocomplete' => 'off', 'aria-readonly' => 'true']) }}</td>
                    <td>{{ Form::text("manpower[{$role}][current_price]", old("manpower.{$role}.current_price", $rw['current_price'] ?? ''), ['class' => 'form-control form-control-sm']) }}</td>
                    @if ($loop->first)
                        @php $rowspanCompany = 2; @endphp
                        <td rowspan="{{ $rowspanCompany }}">{{ Form::textarea('manpower[current_security_company]', old('manpower.current_security_company', $mp['current_security_company'] ?? ''), ['class' => 'form-control form-control-sm', 'rows' => 6]) }}</td>
                    @endif
                </tr>
            @endforeach
            @php
                $tot = isset($mp['grand_total']) && is_array($mp['grand_total']) ? $mp['grand_total'] : [];
            @endphp
            <tr>
                <td class="fw-semibold">{{ __('basic customer information manpower grand total') }}</td>
                <td></td>
                <td>{{ Form::text('manpower[grand_total][day_quantity]', old('manpower.grand_total.day_quantity', $tot['day_quantity'] ?? ''), ['class' => 'form-control form-control-sm bg-light', 'readonly' => true, 'tabindex' => '-1', 'autocomplete' => 'off', 'aria-readonly' => 'true']) }}</td>
                <td></td>
                <td>{{ Form::text('manpower[grand_total][night_quantity]', old('manpower.grand_total.night_quantity', $tot['night_quantity'] ?? ''), ['class' => 'form-control form-control-sm bg-light', 'readonly' => true, 'tabindex' => '-1', 'autocomplete' => 'off', 'aria-readonly' => 'true']) }}</td>
                <td>{{ Form::text('manpower[grand_total][line_total]', old('manpower.grand_total.line_total', $tot['line_total'] ?? ''), ['class' => 'form-control form-control-sm bg-light', 'readonly' => true, 'tabindex' => '-1', 'autocomplete' => 'off', 'aria-readonly' => 'true']) }}</td>
                <td>
                    {{ Form::text('manpower[grand_total][current_price]', old('manpower.grand_total.current_price', $tot['current_price'] ?? ''), ['class' => 'form-control form-control-sm bg-light', 'readonly' => true, 'tabindex' => '-1', 'autocomplete' => 'off', 'aria-readonly' => 'true']) }}
                </td>
                <td></td>
            </tr>
        </tbody>
    </table>
</div>

<h6 class="mb-3 border-bottom pb-2">{{ __('basic customer information special heading') }}</h6>
@php
    $spCols = ['unit_manager', 'pr', 'coreman', 'traffic', 'card_booth'];
@endphp
<div class="table-responsive mb-4">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col" class="small text-center table-light fw-semibold" style="width:6rem">{{ __('basic customer information special special_point') }}</th>
                @foreach ($spCols as $k)
                    <th scope="col" class="small text-center">{{ __('basic customer information special ' . $k) }}</th>
                @endforeach
                <th scope="col" class="small text-start">
                    <div class="fw-semibold">{{ __('basic customer information special_other_header') }}</div>
                    {{ Form::text('special_positions[other_label]', old('special_positions.other_label', $sp['other_label'] ?? ''), ['class' => 'form-control form-control-sm mt-1', 'autocomplete' => 'off']) }}
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th scope="row" class="small text-center table-light fw-semibold">{{ __('basic customer information special quantity row label') }}</th>
                @foreach ($spCols as $k)
                    <td>{{ Form::text("special_positions[{$k}]", old("special_positions.{$k}", $sp[$k] ?? ''), ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                @endforeach
                <td>{{ Form::text('special_positions[other_quantity]', old('special_positions.other_quantity', $sp['other_quantity'] ?? ''), ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
            </tr>
        </tbody>
    </table>
</div>

<h6 class="mb-3 border-bottom pb-2">{{ __('basic customer information equipment heading') }}</h6>
<div class="row g-2 mb-4">
    @foreach (Cis::EQUIPMENT_SLUGS as $slug)
        @php
            $row = isset($presets[$slug]) && is_array($presets[$slug]) ? $presets[$slug] : [];
        @endphp
        <div class="col-md-6">
            <div class="border rounded p-2 d-flex align-items-center gap-2 flex-wrap">
                {{ Form::checkbox("equipment[presets][{$slug}][included]", '1', old("equipment.presets.{$slug}.included", $row['included'] ?? false), ['class' => 'form-check-input mt-0', 'id' => 'eq_' . $slug]) }}
                {{ Form::label('eq_' . $slug, __('basic customer information equipment_' . $slug), ['class' => 'form-check-label flex-grow-1 mb-0']) }}
                <div class="d-flex align-items-center gap-1">
                    <span class="small text-muted">{{ __('basic customer information equipment qty') }}</span>
                    {{ Form::text("equipment[presets][{$slug}][quantity]", old("equipment.presets.{$slug}.quantity", $row['quantity'] ?? ''), ['class' => 'form-control form-control-sm', 'style' => 'max-width:5rem']) }}
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="row g-2 mb-4">
    @foreach ($extras as $i => $ex)
        <div class="col-md-4">
            <div class="border rounded p-2">
                {{ Form::checkbox("equipment[extras][{$i}][included]", '1', old("equipment.extras.$i.included", $ex['included'] ?? false), ['class' => 'form-check-input', 'id' => 'eq_ex' . $i]) }}
                {{ Form::label('eq_ex' . $i, __('basic customer information equipment extra'), ['class' => 'form-label small']) }}
                {{ Form::text("equipment[extras][{$i}][label]", old("equipment.extras.$i.label", $ex['label'] ?? ''), ['class' => 'form-control form-control-sm mb-1']) }}
                {{ Form::text("equipment[extras][{$i}][quantity]", old("equipment.extras.$i.quantity", $ex['quantity'] ?? ''), ['class' => 'form-control form-control-sm', 'placeholder' => __('basic customer information qty placeholder')]) }}
            </div>
        </div>
    @endforeach
</div>

<h6 class="mb-2">{{ __('basic customer information map heading') }}</h6>
<div class="mb-4">
    @if (($r ?? null)?->agency_map_filename)
        <div class="mb-2 border rounded p-2 d-inline-block">
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Cis::STORAGE_DIR . '/' . $r->agency_map_filename) }}" alt="{{ __('basic customer information map heading') }}" class="img-fluid" style="max-height:200px;">
        </div>
        <div class="form-check mb-3">
            {{ Form::checkbox('remove_agency_map', '1', false, ['class' => 'form-check-input', 'id' => 'remove_agency_map']) }}
            {{ Form::label('remove_agency_map', __('basic customer information map remove'), ['class' => 'form-check-label text-danger']) }}
        </div>
    @endif
    <label class="form-label">{{ __('basic customer information map upload') }}</label>
    <input type="file" name="agency_map" accept="image/*" class="form-control @error('agency_map') is-invalid @enderror">
    @error('agency_map')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-8">
        <label class="form-label">{{ __('basic customer information surveyed by') }}</label>
        {{ Form::text('surveyed_by', old('surveyed_by', $r?->surveyed_by ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('basic customer information surveyed date') }}</label>
        {{ Form::date('surveyed_date', $surveyDate, ['class' => 'form-control']) }}
    </div>
</div>

@push('script-page')
    <script>
        (function () {
            var table = document.getElementById('bci-manpower-table');
            if (!table) {
                return;
            }

            function isBlank(el) {
                return !el || String(el.value).trim() === '';
            }

            function parseQtyDigits(el) {
                if (!el || isBlank(el)) {
                    return 0;
                }
                var d = String(el.value).replace(/\D/g, '');
                return d === '' ? 0 : parseInt(d, 10);
            }

            /** @returns {string} */
            function formatSum(n, allSourcesBlank) {
                if (allSourcesBlank && n === 0) {
                    return '';
                }
                return String(n);
            }

            function parseMoneyLoose(el) {
                if (!el || isBlank(el)) {
                    return 0;
                }
                var s = String(el.value).replace(/,/g, '').replace(/\s/g, '');
                s = s.replace(/[^\d.-]/g, '');
                if (s === '' || s === '-' || s === '.') {
                    return 0;
                }
                var n = parseFloat(s);
                return isNaN(n) ? 0 : n;
            }

            function formatMoneyTotal(n, allSourcesBlank) {
                if (allSourcesBlank && n === 0) {
                    return '';
                }
                var r = Math.round(n * 100) / 100;
                if (Math.abs(r - Math.round(r)) < 1e-9) {
                    return String(Math.round(r));
                }
                var t = r.toFixed(2);
                if (t.indexOf('.') !== -1) {
                    t = t.replace(/0+$/, '').replace(/\.$/, '');
                }
                return t;
            }

            function recalc() {
                var sd = table.querySelector('input[name="manpower[supervisor][day_quantity]"]');
                var sn = table.querySelector('input[name="manpower[supervisor][night_quantity]"]');
                var gd = table.querySelector('input[name="manpower[guard][day_quantity]"]');
                var gn = table.querySelector('input[name="manpower[guard][night_quantity]"]');

                var sdn = parseQtyDigits(sd),
                    snn = parseQtyDigits(sn),
                    gdn = parseQtyDigits(gd),
                    gnn = parseQtyDigits(gn);

                var sl = table.querySelector('input[name="manpower[supervisor][line_total]"]');
                var gl = table.querySelector('input[name="manpower[guard][line_total]"]');
                var gdTot = table.querySelector('input[name="manpower[grand_total][day_quantity]"]');
                var gnTot = table.querySelector('input[name="manpower[grand_total][night_quantity]"]');
                var gLine = table.querySelector('input[name="manpower[grand_total][line_total]"]');

                if (sl) {
                    sl.value = formatSum(sdn + snn, isBlank(sd) && isBlank(sn));
                }
                if (gl) {
                    gl.value = formatSum(gdn + gnn, isBlank(gd) && isBlank(gn));
                }
                if (gdTot) {
                    gdTot.value = formatSum(sdn + gdn, isBlank(sd) && isBlank(gd));
                }
                if (gnTot) {
                    gnTot.value = formatSum(snn + gnn, isBlank(sn) && isBlank(gn));
                }
                if (gLine) {
                    gLine.value = formatSum(
                        sdn + snn + gdn + gnn,
                        isBlank(sd) && isBlank(sn) && isBlank(gd) && isBlank(gn)
                    );
                }

                var sp = table.querySelector('input[name="manpower[supervisor][current_price]"]');
                var gp = table.querySelector('input[name="manpower[guard][current_price]"]');
                var gPrice = table.querySelector('input[name="manpower[grand_total][current_price]"]');
                if (gPrice) {
                    var spn = parseMoneyLoose(sp);
                    var gpn = parseMoneyLoose(gp);
                    gPrice.value = formatMoneyTotal(
                        spn + gpn,
                        isBlank(sp) && isBlank(gp)
                    );
                }
            }

            table.addEventListener('input', function (e) {
                var t = e.target;
                if (!t || t.tagName !== 'INPUT') {
                    return;
                }
                var name = t.getAttribute('name') || '';
                if (
                    name.indexOf('[day_quantity]') !== -1 ||
                    name.indexOf('[night_quantity]') !== -1 ||
                    (name.indexOf('[current_price]') !== -1 && name.indexOf('grand_total') === -1)
                ) {
                    recalc();
                }
            });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', recalc);
            } else {
                recalc();
            }
        })();
    </script>
@endpush
